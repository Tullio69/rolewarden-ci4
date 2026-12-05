#!/usr/bin/env python3
"""ROUTES-M1 black-box collaudo: /rolewarden/routes and service('rwRoutes')->all().

Runs against the throwaway app prepared by verify-routes-m1.setup.sh, served with
`php spark serve --port $RW_PORT`. Only HTTP requests, `php spark` output and the app's own
config files (phases B and C edit app/Config/Filters.php and app/Config/Routing.php of the test
app and put them back). Users are created beforehand (see verify-routes-m1.sh).
"""
import html
import json
import os
import re
import shutil
import subprocess
import sys
import time

import requests

APP = os.environ.get('RW_APP', '/tmp/rw-app-m1')
PORT = os.environ.get('RW_PORT', '8098')
BASE = f'http://127.0.0.1:{PORT}'
PW = 'Collaudo-Pass-2026!'

results = []


def check(name, cond, detail=''):
    results.append((bool(cond), name, detail))
    print(('PASS  ' if cond else 'FAIL  ') + name + ('' if cond else f' -- {detail}'))
    return cond


def info(msg):
    print('INFO  ' + msg)


LEAK = re.compile(r'SQLSTATE|mysqli_sql_exception|DatabaseException|Stack trace|#0 /|\.php:\d+|Whoops|ErrorException|TypeError|Undefined (index|array key|variable)', re.I)


def noleak(name, body):
    m = LEAK.search(body)
    return check(f'{name}: no SQL error / stack trace on screen', m is None, m.group(0) if m else '')


_SESS = {}


def login(user):
    # one sign-in per user for the whole run
    if user in _SESS:
        return _SESS[user]
    s = requests.Session()
    r = s.get(BASE + '/login')
    tok = re.search(r'name="csrf_test_name" value="([^"]*)"', r.text).group(1)
    r = s.post(BASE + '/login', data={'csrf_test_name': tok, 'email': f'{user}@t.test', 'password': PW},
               allow_redirects=False)
    assert r.status_code in (302, 303) and '/login' not in r.headers.get('Location', ''), (user, r.status_code, r.headers.get('Location'))
    _SESS[user] = s
    return s


def get(s, path, **params):
    return s.get(BASE + path, params=params, allow_redirects=False)


# ---------------------------------------------------------------- parsing
def strip(x):
    return html.unescape(re.sub(r'<[^>]+>', ' ', x)).strip()


def parse_rows(body):
    tbody = re.search(r'<tbody>(.*?)</tbody>', body, re.S)
    if not tbody:
        return []
    rows = []
    for tr in re.findall(r'<tr>(.*?)</tr>', tbody.group(1), re.S):
        tds = re.findall(r'<td[^>]*>(.*?)</td>', tr, re.S)
        if len(tds) < 7:
            continue
        path_td = tds[2]
        path = html.unescape(re.search(r'<code[^>]*>(.*?)</code>', path_td, re.S).group(1))
        nm = re.search(r'Name: (.*?)</span>', path_td, re.S)
        status_td = tds[5]
        status = strip(re.search(r'<span[^>]*title[^>]*>(.*?)</span>', status_td, re.S).group(1))
        perms = [html.unescape(c) for c in re.findall(r'<code[^>]*>(.*?)</code>', status_td, re.S)]
        groups = [html.unescape(g)[6:] for g in re.findall(r'<span class="rw-note">(group .*?)</span>', status_td, re.S)]
        rows.append({
            'method': strip(tds[1]),
            'path': path,
            'name': html.unescape(nm.group(1)) if nm else None,
            'handler': strip(tds[3]),
            'filters': [html.unescape(c) for c in re.findall(r'<code[^>]*>(.*?)</code>', tds[4], re.S)],
            'status': status,
            'permissions': perms,
            'groups': groups,
            'origin': strip(tds[6]),
        })
    return rows


STATUS = {'Protected': 'protected', 'Sign-in only': 'login', 'Open': 'open'}


def spark(*args):
    return subprocess.run(['php', 'spark', *args], cwd=APP, capture_output=True, text=True).stdout


def spark_routes():
    out = []
    for line in spark('routes').splitlines():
        if not line.startswith('| ') or line.startswith('| Method'):
            continue
        c = [x.strip() for x in line.strip().strip('|').split('|')]
        if len(c) < 6:
            continue
        out.append({'method': c[0], 'path': c[1], 'name': None if c[2] in ('»', '') else c[2],
                    'handler': c[3].lstrip('\\'), 'before': c[4]})
    return out


def service_cli():
    o = spark('collaudo:rwroutes')
    return json.loads(o[o.index('['):])


def key(r):
    return (r['method'], r['path'])


def expected_guard(filters):
    perms, groups = [], []
    for f in filters:
        alias, _, args = f.partition(':')
        if alias in ('can', 'permission') and args:
            perms += args.split(',')
        if alias == 'group' and args:
            groups += args.split(',')
    return perms, groups


# ---------------------------------------------------------------- phase A
def phase_a():
    print('\n== Point 1: access ==')
    guest = requests.Session()
    r = get(guest, '/rolewarden/routes')
    check('guest is sent to sign in', r.status_code in (302, 303) and '/login' in r.headers.get('Location', ''),
          f'{r.status_code} {r.headers.get("Location")}')
    sess = {u: login(u) for u in ('plain', 'paneladmin', 'superadm', 'negadmin', 'posonly')}
    for u in ('plain', 'negadmin'):
        r = get(sess[u], '/rolewarden/routes')
        check(f'{u} (no routes.view) is refused', r.status_code != 200 and 'rw-t-routes' not in r.text,
              f'{r.status_code} {r.headers.get("Location")}')
        info(f'{u} -> {r.status_code} {r.headers.get("Location")}')
    for u in ('paneladmin', 'superadm', 'posonly'):
        r = get(sess[u], '/rolewarden/routes')
        check(f'{u} (routes.view) is let in', r.status_code == 200 and 'rw-t-routes' in r.text, r.status_code)
    for u, see in (('paneladmin', True), ('superadm', True), ('posonly', True), ('negadmin', False)):
        page = '/rolewarden/routes' if see else '/rolewarden/users'
        r = get(sess[u], page)
        nav = r.text.split('rw-page-head')[0]
        has = re.search(r'href="[^"]*/rolewarden/routes"', nav) is not None
        check(f'sidebar entry "Routes" {"shown" if see else "hidden"} for {u} (on {page})', has == see,
              f'{r.status_code} has={has}')

    admin = sess['paneladmin']
    r = get(admin, '/rolewarden/routes')
    body = r.text
    noleak('routes page', body)
    rows = parse_rows(body)

    print('\n== Point 2: every route, compared with php spark routes ==')
    sp = spark_routes()
    spk = {key(x): x for x in sp}
    rwk = {key(x): x for x in rows}
    info(f'spark routes: {len(sp)} rows, page: {len(rows)} rows')
    m = re.search(r'<dt>Routes</dt><dd[^>]*>(\d+)</dd>', body)
    check('header count equals listed rows', m and int(m.group(1)) == len(rows), m.group(1) if m else None)
    missing = sorted(set(spk) - set(rwk))
    extra = sorted(set(rwk) - set(spk))
    check('no route of spark routes is missing from the page', not missing, missing)
    info(f'rows on the page that spark routes does not list: {extra}')
    check('only __hot-reload (web-only, development) is extra', all(p == '__hot-reload' for _, p in extra), extra)
    bad_name, bad_handler, bad_filters = [], [], []
    for k, s in spk.items():
        w = rwk.get(k)
        if not w:
            continue
        if s['name'] != w['name']:
            bad_name.append((k, s['name'], w['name']))
        if s['handler'] != w['handler']:
            bad_handler.append((k, s['handler'], w['handler']))
        # spark joins the filters with spaces; compare as sets of the space-joined text
        if sorted(s['before'].split()) != sorted(' '.join(w['filters']).split()):
            bad_filters.append((k, s['before'], w['filters']))
    check('names equal spark routes', not bad_name, bad_name)
    check('handlers equal spark routes', not bad_handler, bad_handler)
    check('before filters equal spark routes', not bad_filters, bad_filters[:5])
    bad_guard = []
    for w in rows:
        p, g = expected_guard(w['filters'])
        if sorted(p) != sorted(w['permissions']) or sorted(g) != sorted(w['groups']):
            bad_guard.append((key(w), p, g, w['permissions'], w['groups']))
    check('permission/group column matches can:/permission:/group: filters', not bad_guard, bad_guard[:5])
    origins = {}
    for w in rows:
        h = w['handler']
        if h.startswith('App\\') or h.startswith('(Closure)') or h.startswith('(View)'):
            exp = 'Application'
        elif h.startswith('RoleWarden\\'):
            exp = 'RoleWarden'
        elif h.startswith('CodeIgniter\\Shield\\'):
            exp = 'CodeIgniter\\Shield'
        elif h.startswith('Acme\\Shop\\'):
            exp = 'Acme\\Shop'
        else:
            exp = '?'
        if w['origin'] != exp:
            origins[key(w)] = (w['origin'], exp)
    check('origin: Application / RoleWarden / CodeIgniter\\Shield / Acme\\Shop', not origins, origins)

    print('\n== Point 3: status of the fixture routes ==')
    exp_status = {
        'open/page': 'open', 'open/csrf': 'open', 'open/noop': 'open', 'closure/x': 'open', 'viewroute': 'open',
        'shop/catalog': 'open', 'esc2//x': 'open', 'needle/zzqq': 'open',
        'signin/session': 'login', 'signin/tokens': 'login', 'signin/chain': 'login',
        'signin/mysession': 'login', 'sess/x': 'login',
        'prot/can': 'protected', 'prot/canonly': 'protected', 'prot/canmulti': 'protected',
        'prot/perm': 'protected', 'prot/group': 'protected', 'grp/a': 'protected',
        'grp/b/([0-9]+)': 'protected', 'glob/x': 'protected', 'esc/([^/]+)': 'protected',
        'shop/admin': 'protected', 'rolewarden/routes': 'protected',
    }
    for p, st in exp_status.items():
        w = rwk.get(('GET', p))
        check(f'status of {p} = {st}', w and STATUS.get(w['status']) == st, w and w['status'])
    for (meth, p) in (('POST', 'post/echo'), ('PUT', 'put/echo'), ('DELETE', 'del/echo'), ('PATCH', 'patch/echo')):
        w = rwk.get((meth, p))
        check(f'{meth} {p} listed as Open', w and STATUS.get(w['status']) == 'open', w)
    w = rwk.get(('GET', 'prot/canmulti'))
    check('several permissions of one can: are all listed', w and sorted(w['permissions']) == ['invoices.view', 'reports.view'], w)
    w = rwk.get(('GET', 'prot/perm'))
    check("Shield's permission: listed as permission", w and w['permissions'] == ['users.view'], w)
    w = rwk.get(('GET', 'prot/group'))
    check('group: listed as groups', w and sorted(w['groups']) == ['admin', 'superadmin'], w)
    # every row: status consistent with filters (brief M1 rule)
    signin = {'session', 'tokens', 'chain', 'jwt', 'hmac', 'mysession'}
    incons = []
    for w in rows:
        aliases = [f.partition(':')[0] for f in w['filters']]
        if w['permissions'] or w['groups']:
            e = 'protected'
        elif any(a in signin for a in aliases):
            e = 'login'
        else:
            e = 'open'
        if STATUS.get(w['status']) != e:
            incons.append((key(w), w['filters'], w['status']))
    check('status of every row consistent with its filters', not incons, incons[:6])
    m = re.search(r'<dt>Open</dt><dd[^>]*>(\d+)</dd>', body)
    check('header "Open" count equals Open rows', m and int(m.group(1)) == sum(1 for w in rows if w['status'] == 'Open'),
          m.group(1) if m else None)
    # black-box cross-check: a guest really reaches Open routes and is stopped on the others
    gs = requests.Session()
    for p, st in exp_status.items():
        if '(' in p or p.startswith('esc2') or p.startswith('rolewarden'):
            continue
        r = get(gs, '/' + p)
        reached = r.status_code == 200
        check(f'guest GET /{p}: reached={reached} agrees with "{st}"', reached == (st == 'open'), r.status_code)

    print('\n== Point 4: filters ==')
    def rows_for(**params):
        r = get(admin, '/rolewarden/routes', **params)
        noleak(f'filter {params}', r.text)
        return r, parse_rows(r.text)
    for meth in ('GET', 'POST', 'PUT', 'DELETE', 'PATCH'):
        r, rr = rows_for(method=meth)
        n = sum(1 for w in rows if w['method'] == meth)
        check(f'method={meth}: {n} rows, all {meth}', r.status_code == 200 and len(rr) == n and all(w['method'] == meth for w in rr), len(rr))
    r, rr = rows_for(method='post')
    info(f'method=post (lowercase): {len(rr)} rows')
    for val, label in (('app', 'Application'), ('RoleWarden', 'RoleWarden'), ('CodeIgniter\\Shield', 'CodeIgniter\\Shield'), ('Acme\\Shop', 'Acme\\Shop')):
        r, rr = rows_for(origin=val)
        n = sum(1 for w in rows if w['origin'] == label)
        check(f'origin={val}: {n} rows', len(rr) == n and all(w['origin'] == label for w in rr) and n > 0, len(rr))
    tot = 0
    for val, label in (('protected', 'Protected'), ('login', 'Sign-in only'), ('open', 'Open')):
        r, rr = rows_for(status=val)
        n = sum(1 for w in rows if w['status'] == label)
        tot += len(rr)
        check(f'status={val}: {n} rows', len(rr) == n and all(w['status'] == label for w in rr), len(rr))
    check('the three statuses cover every route', tot == len(rows), (tot, len(rows)))
    for perm, exp in (('tickets.view', {('GET', 'prot/can'), ('GET', 'prot/canonly')}),
                      ('grp.view', {('GET', 'grp/a'), ('GET', 'grp/b/([0-9]+)')}),
                      ('users.view', None), ('routes.view', {('GET', 'rolewarden/routes')})):
        r, rr = rows_for(permission=perm)
        got = {key(w) for w in rr}
        if exp is None:
            exp = {key(w) for w in rows if perm in w['permissions']}
        check(f'permission={perm}: {len(exp)} rows', got == exp, (got ^ exp))
    for q, exp in (('zzqq', {('GET', 'needle/zzqq')}),                     # path
                   ('needle.name', {('GET', 'needle/zzqq')}),              # name
                   ('Catalog::index', {('GET', 'shop/catalog'), ('GET', 'shop/admin')}),  # handler
                   ('handlerneedle', {('GET', 'handlerneedle')})):
        r, rr = rows_for(q=q)
        got = {key(w) for w in rr}
        check(f'q={q}', got == exp, got ^ exp)
    r, rr = rows_for(q='ZZQQ')
    info(f'q=ZZQQ (case) -> {len(rr)} rows')
    r, rr = rows_for(q='Page::echo')
    check('q on handler Page::echo finds the echo routes', {key(w) for w in rr} >= {('POST', 'post/echo'), ('PUT', 'put/echo')}, len(rr))
    r, rr = rows_for(method='GET', origin='app', status='protected', permission='tickets.view', q='canonly')
    check('combined filters (method+origin+status+permission+q)', [key(w) for w in rr] == [('GET', 'prot/canonly')], [key(w) for w in rr])
    r, rr = rows_for(method='POST', origin='RoleWarden', status='protected')
    exp = {key(w) for w in rows if w['method'] == 'POST' and w['origin'] == 'RoleWarden' and w['status'] == 'Protected'}
    check(f'combined method=POST origin=RoleWarden status=protected ({len(exp)})', {key(w) for w in rr} == exp, len(rr))
    r, rr = rows_for(method='GET', status='open', origin='Acme\\Shop')
    check('combined GET+open+Acme\\Shop -> shop/catalog', [key(w) for w in rr] == [('GET', 'shop/catalog')], [key(w) for w in rr])
    r = get(admin, '/rolewarden/routes', method='POST', status='protected')
    sel = re.findall(r'<option value="([^"]*)"\s+selected', r.text)
    info(f'selected options kept after filtering: {sel}')
    check('chosen filters stay selected in the form', 'POST' in sel and 'protected' in sel, sel)

    print('\n== Point 4: unknown values ==')
    weird = [
        {'method': 'FOO'}, {'origin': 'Nope\\Ns'}, {'status': 'bogus'}, {'permission': 'nope.none'},
        {'permission': 'not a slug'}, {'q': '<script>alert(9)</script>'}, {'q': "' OR 1=1 --"},
        {'method[]': 'GET'}, {'status[]': 'open', 'origin[]': 'x'}, {'q[]': 'a'}, {'q': 'x' * 5000},
        {'origin': '<b>x</b>'}, {'method': '%00'}, {'page': '-1'}, {'permission[]': 'routes.view'},
    ]
    for p in weird:
        r = get(admin, '/rolewarden/routes', **p)
        short = {k: (v[:20] + '...' if len(v) > 20 else v) for k, v in p.items()}
        check(f'{short}: page answers 200', r.status_code == 200 and 'rw-t-routes' in r.text, r.status_code)
        noleak(f'{short}', r.text)
        info(f'{short}: {len(parse_rows(r.text))} rows')
    r = get(admin, '/rolewarden/routes', q='<script>alert(9)</script>', origin='<b>x</b>')
    check('search text reflected escaped', '<script>alert(9)</script>' not in r.text and '<b>x</b>' not in r.text, '')

    print('\n== Point 6: service(rwRoutes)->all() ==')
    r = get(admin, '/get/dump')
    d = r.json()
    allr = d['all']
    svc = {(x['method'], x['path']): x for x in allr}
    check('service list from a request has as many routes as the page', len(allr) == len(rows), (len(allr), len(rows)))
    diff = []
    for w in rows:
        x = svc.get(key(w))
        if not x:
            diff.append((key(w), 'missing'))
            continue
        lab = {'app': 'Application'}.get(x['origin'], x['origin'])
        if (x['name'], x['handler'], x['filters'], sorted(x['permissions']), sorted(x['groups']), x['status'], lab) != \
           (w['name'], w['handler'], w['filters'], sorted(w['permissions']), sorted(w['groups']), STATUS[w['status']], w['origin']):
            diff.append((key(w), x, w))
    check('service list equals the page row by row', not diff, diff[:3])
    check('service list in the same order as the page', [(x['method'], x['path']) for x in allr] == [key(w) for w in rows], '')
    cli = service_cli()
    ck = {(x['method'], x['path']) for x in cli}
    info(f'service from CLI command: {len(cli)} routes; differences with request: {sorted(set(svc) ^ ck)}')
    check('service list from a spark command equals the request one (but __hot-reload)', ck == set(svc) - {('GET', '__hot-reload')}, sorted(set(svc) ^ ck))
    info(f'keys of one item: {sorted(allr[0].keys())}')

    print('\n== Point 7: escaping ==')
    check('route name with <script> escaped', 'x"<script>alert(1)</script>' not in body and 'x&quot;&lt;script&gt;alert(1)&lt;/script&gt;' in body, '')
    check('filter argument with <svg onload> escaped', '<svg onload' not in body, '')
    check('filter argument with <img onerror> escaped', '<img src=x' not in body, '')
    check('escaped name shown in the row', ('GET', 'esc/([^/]+)') in rwk and rwk[('GET', 'esc/([^/]+)')]['name'] == 'x"<script>alert(1)</script>', '')
    r = get(admin, '/rolewarden/routes', permission='esc.x"><svg onload=alert(3)>')
    check('filter by a permission with special characters works and is escaped',
          [key(w) for w in parse_rows(r.text)] == [('GET', 'esc/([^/]+)')] and '<svg onload' not in r.text, [key(w) for w in parse_rows(r.text)])

    print('\n== Point 8: routing after the screen ==')
    for p in ({}, {'method': 'POST'}, {'method': 'PUT', 'status': 'open'}):
        r = get(admin, '/rolewarden/routes', **p)
        check(f'routes page {p} 200', r.status_code == 200, r.status_code)
        r = admin.post(BASE + '/post/echo', data={'v': 'one'}, allow_redirects=False)
        check(f'POST post/echo after the page {p}', r.status_code == 200 and r.text == 'ECHO POST one', (r.status_code, r.text[:80]))
        r = admin.put(BASE + '/put/echo', allow_redirects=False)
        check('PUT put/echo after the page', r.status_code == 200 and r.text.startswith('ECHO PUT'), (r.status_code, r.text[:80]))
        r = admin.delete(BASE + '/del/echo', allow_redirects=False)
        check('DELETE del/echo after the page', r.status_code == 200 and r.text.startswith('ECHO DELETE'), (r.status_code, r.text[:80]))
        r = admin.patch(BASE + '/patch/echo', allow_redirects=False)
        check('PATCH patch/echo after the page', r.status_code == 200 and r.text.startswith('ECHO PATCH'), (r.status_code, r.text[:80]))
        r = admin.post(BASE + '/match/both', data={'v': 'm'}, allow_redirects=False)
        check('POST match/both after the page', r.status_code == 200 and r.text == 'ECHO POST m', (r.status_code, r.text[:80]))
        r = get(admin, '/open/page')
        check('GET open/page after the page', r.status_code == 200 and r.text.startswith('PAGE GET'), r.status_code)
        r = admin.get(BASE + '/post/echo', allow_redirects=False)
        check('GET on a POST-only route still 404', r.status_code == 404, r.status_code)
        noleak('GET on POST-only', r.text)
    r = admin.post(BASE + '/post/dump', allow_redirects=False)
    d = r.json()
    check('inside a POST request, all() leaves the HTTP verb as it was', d['verb_before'] == d['verb_after'] and d['verb_before'].upper() == 'POST', (d['verb_before'], d['verb_after']))
    check('inside a POST request, route_to() of a POST route still works after all()', d['route_to_post'] and 'post/echo' in d['route_to_post'], d['route_to_post'])
    check('service list from a POST request equals the GET one', [(x['method'], x['path']) for x in d['all']] == [(x['method'], x['path']) for x in allr], '')
    r = get(admin, '/get/dump')
    d = r.json()
    check('inside a GET request, verb unchanged', d['verb_before'] == d['verb_after'], (d['verb_before'], d['verb_after']))
    return rows


# ---------------------------------------------------------------- phases B / C (config changes)
_TICK = [0]


def bump(full):
    # opcache in `php spark serve` compares mtimes in whole seconds: give every write a new one
    _TICK[0] += 1
    t = time.time() + _TICK[0] * 5
    os.utime(full, (t, t))


def edit(path, fn):
    full = os.path.join(APP, path)
    shutil.copy(full, full + '.collaudo-bak')
    s = open(full).read()
    open(full, 'w').write(fn(s))
    bump(full)
    time.sleep(3)  # php -S keeps opcache with revalidate_freq=2


def restore(path):
    full = os.path.join(APP, path)
    shutil.move(full + '.collaudo-bak', full)
    bump(full)
    time.sleep(3)


def phase_b():
    print('\n== Point 3 (phase B): global session filter in $globals with exceptions ==')
    def f(s):
        return s.replace("'before' => [\n            // 'honeypot',",
                         "'before' => [\n            'session' => ['except' => ['login*', 'register', 'auth/a/*', 'logout', 'rolewarden/*', 'open/*', 'shop/*', '__hot-reload']],\n            // 'honeypot',", 1)
    edit('app/Config/Filters.php', f)
    try:
        sp = {key(x): x for x in spark_routes()}
        info(f"spark routes now shows for closure/x: {sp.get(('GET', 'closure/x'), {}).get('before')!r}")
        admin = login('paneladmin')
        r = get(admin, '/rolewarden/routes')
        noleak('phase B page', r.text)
        rows = {key(w): w for w in parse_rows(r.text)}
        for p, st in (('closure/x', 'login'), ('viewroute', 'login'), ('needle/zzqq', 'login'),
                      ('open/page', 'open'), ('shop/catalog', 'open'), ('prot/can', 'protected'),
                      ('glob/x', 'protected'), ('prot/group', 'protected')):
            w = rows.get(('GET', p))
            check(f'global session: {p} -> {st}', w and STATUS.get(w['status']) == st, w and (w['status'], w['filters']))
        w = rows.get(('POST', 'post/echo'))
        check('global session: POST post/echo -> Sign-in only', w and STATUS.get(w['status']) == 'login', w and w['status'])
        g = requests.Session()
        for p, reach in (('closure/x', False), ('open/page', True), ('viewroute', False)):
            r = get(g, '/' + p)
            check(f'guest GET /{p} reached={reach} (behaviour agrees)', (r.status_code == 200) == reach, r.status_code)
    finally:
        restore('app/Config/Filters.php')

    print('\n== Point 3 (phase B2): global can: filter in $globals ==')
    def f2(s):
        return s.replace("'before' => [\n            // 'honeypot',",
                         "'before' => [\n            'can:everything.view' => ['except' => ['login*', 'register', 'auth/a/*', 'logout', 'rolewarden/*', '__hot-reload']],\n            // 'honeypot',", 1)
    edit('app/Config/Filters.php', f2)
    try:
        admin = login('paneladmin')
        r = get(admin, '/rolewarden/routes')
        noleak('phase B2 page', r.text)
        info(f'phase B2 status {r.status_code}')
        rows = {key(w): w for w in parse_rows(r.text)}
        w = rows.get(('GET', 'open/page'))
        check('global can:everything.view: open/page -> Protected with everything.view', w and STATUS.get(w['status']) == 'protected' and 'everything.view' in w['permissions'], w)
        w = rows.get(('GET', 'login'))
        check('global can: except login -> login stays Open', w and STATUS.get(w['status']) == 'open', w and w['status'])
    finally:
        restore('app/Config/Filters.php')

    print('\n== Point 3 (phase B3): $methods filter (POST => session) ==')
    edit('app/Config/Filters.php', lambda s: s.replace('public array $methods = [];', "public array $methods = ['POST' => ['session']];", 1))
    try:
        sp = {key(x): x for x in spark_routes()}
        info(f"spark routes for POST post/echo before filters: {sp.get(('POST', 'post/echo'), {}).get('before')}")
        admin = login('paneladmin')
        r = get(admin, '/rolewarden/routes')
        rows = {key(w): w for w in parse_rows(r.text)}
        w = rows.get(('POST', 'post/echo'))
        info(f'$methods POST=>session: POST post/echo shown as {w and (w["status"], w["filters"])}')
        g = requests.Session()
        rr = g.post(BASE + '/post/echo', data={'v': 'g'}, allow_redirects=False)
        info(f'guest POST post/echo with $methods session -> {rr.status_code}')
        check('$methods: status agrees with behaviour (guest stopped => not Open)',
              (rr.status_code == 200) == (w is not None and STATUS.get(w['status']) == 'open'), (rr.status_code, w and w['status']))
    finally:
        restore('app/Config/Filters.php')

    print('\n== new route added after visiting the page shows up (no stale list) ==')
    edit('app/Config/Routes.php', lambda s: s + "\n$routes->get('late/added', 'Page::show', ['filter' => 'session']);\n")
    try:
        admin = login('paneladmin')
        rows = {key(w): w for w in parse_rows(get(admin, '/rolewarden/routes').text)}
        w = rows.get(('GET', 'late/added'))
        check('a route added to Routes.php appears on the next visit', w and STATUS.get(w['status']) == 'login', w)
    finally:
        restore('app/Config/Routes.php')


def phase_c(base_count):
    print('\n== Point 5 (phase C): auto routing on ==')
    admin = login('paneladmin')
    before = get(admin, '/rolewarden/routes').text
    edit('app/Config/Routing.php', lambda s: s.replace('public bool $autoRoute = false;', 'public bool $autoRoute = true;', 1))
    try:
        r = get(admin, '/rolewarden/routes')
        noleak('auto routing page', r.text)
        rows = parse_rows(r.text)
        a = strip(before.split('rw-t-routes')[0])
        b = strip(r.text.split('rw-t-routes')[0])
        new = [l for l in re.split(r'\s{2,}', b) if l and l not in a]
        info(f'text that appears with auto routing on: {new}')
        check('the screen says auto routing is on', any(re.search(r'auto', l, re.I) for l in new), new)
        check('auto routes not listed (same rows as without auto routing)', len(rows) == base_count, (len(rows), base_count))
        r2 = get(admin, '/autox')
        check('the auto route /autox really answers (auto routing is on)', r2.status_code == 200 and 'AUTO ROUTED' in r2.text, r2.status_code)
        check('the auto route autox is not in the list', not any('autox' in w['path'].lower() or 'Autox' in w['handler'] for w in rows), '')
        rr = admin.post(BASE + '/post/echo', data={'v': 'a'}, allow_redirects=False)
        check('POST still works with auto routing after the page', rr.status_code == 200 and rr.text == 'ECHO POST a', rr.status_code)
        d = get(admin, '/get/dump').json()
        check('service list with auto routing: same count as the page', d['count'] == len(rows), (d['count'], len(rows)))
    finally:
        restore('app/Config/Routing.php')
    r2 = get(admin, '/autox')
    check('with auto routing off /autox is 404 again', r2.status_code == 404, r2.status_code)
    r = get(admin, '/rolewarden/routes')
    a = strip(before.split('rw-t-routes')[0])
    b = strip(r.text.split('rw-t-routes')[0])
    check('with auto routing off again the notice is gone', a == b, '')


if __name__ == '__main__':
    spark("cache:clear")
    rows = phase_a()
    phase_b()
    phase_c(len(rows))
    ok = sum(1 for r in results if r[0])
    ko = [r for r in results if not r[0]]
    print(f'\nTOTAL: {ok} passed, {len(ko)} failed')
    for r in ko:
        print(f'  FAILED: {r[1]} -- {r[2]}')
    sys.exit(1 if ko else 0)
