#!/usr/bin/env python3
"""Black-box verification of tappa MENU-M3 (menus that follow permissions).

Runs against the throwaway CI4 + Shield app built by verify-menu-m3.setup.sh
(served with `php spark serve --port 8099`), database rolewarden_test only.
Database password comes from the environment (MYSQL_PWD), never from this file.

Usage: MYSQL_PWD=... python3 -I verify-menu-m3.py [phase]
  phase: main (default) | premigration
"""
import html
import http.cookiejar
import json
import os
import re
import subprocess
import sys
import urllib.parse
import urllib.request
from html.parser import HTMLParser

BASE = os.environ.get('RW_BASE', 'http://127.0.0.1:8099')
APP = os.environ.get('RW_APP', '/tmp/rw-app')
DB = 'rolewarden_test'
PASSWORD = 'Collaudo-M3-pass!'

results = []


def check(point, name, ok, evidence=''):
    results.append((point, name, bool(ok), evidence))
    print(('PASS' if ok else 'FAIL') + f' [{point}] {name}' + (f'\n       {evidence}' if evidence else ''))


def sql(q):
    out = subprocess.run(['mysql', '-h127.0.0.1', '-uroot', '-N', '-B', DB, '-e', q],
                         capture_output=True, text=True)
    if out.returncode != 0:
        raise RuntimeError(out.stderr)
    return out.stdout.strip()


# ---------------------------------------------------------------- HTTP

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


class Client:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), NoRedirect)

    def req(self, path, data=None, headers=None, method=None):
        url = path if path.startswith('http') else BASE + path
        body = None
        h = dict(headers or {})
        if isinstance(data, dict):
            body = urllib.parse.urlencode(data).encode()
        elif isinstance(data, (list,)):
            body = json.dumps(data).encode()
            h['Content-Type'] = 'application/json'
        r = urllib.request.Request(url, data=body, headers=h, method=method)
        try:
            resp = self.op.open(r)
            return resp.status, resp.read().decode('utf-8', 'replace')
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode('utf-8', 'replace')

    def login(self, user):
        st, page = self.req('/login')
        tok = re.search(r'name="csrf_test_name" value="([^"]+)"', page).group(1)
        st, _ = self.req('/login', {'csrf_test_name': tok, 'email': f'{user}@example.test', 'password': PASSWORD})
        return st

    def page(self, path, menus):
        st, body = self.req(path, headers={'X-Menu': menus})
        return st, body


# ---------------------------------------------------------------- HTML parsing

class MenuParser(HTMLParser):
    """Turns each <nav class="rw-menu"> into a tree of dicts."""

    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.navs = {}
        self.cur_nav = None
        self.stack = []      # stack of li dicts
        self.lists = []      # stack of child lists
        self.span = None
        self.all_attrs = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        self.all_attrs.append((tag, attrs))
        cls = a.get('class') or ''
        if tag == 'nav' and 'rw-menu' in cls.split():
            self.cur_nav = {'slug': a.get('data-menu'), 'aria-label': a.get('aria-label'), 'items': []}
            self.navs[a.get('data-menu')] = self.cur_nav
            self.lists = [self.cur_nav['items']]
            self.stack = []
            return
        if self.cur_nav is None:
            return
        if tag == 'ul' and self.stack:
            self.lists.append(self.stack[-1]['children'])
            self.stack[-1]['_ul'] = self.stack[-1].get('_ul', 0) + 1
        elif tag == 'ul':
            self.cur_nav['level1'] = a.get('data-level')
        elif tag == 'li':
            li = {'li_class': cls, 'label': '', 'children': [], 'role': a.get('role'),
                  'kind': 'divider' if 'divider' in cls else ('heading' if 'heading' in cls else 'item')}
            self.lists[-1].append(li)
            self.stack.append(li)
        elif tag == 'a' and self.stack:
            li = self.stack[-1]
            li['href'] = a.get('href')
            li['a_attrs'] = a
        elif tag == 'span' and self.stack:
            if 'rw-menu-label' in cls:
                self.span = 'label'
            elif 'rw-menu-badge' in cls:
                self.span = 'badge'
                self.stack[-1]['badge'] = ''
            elif 'rw-menu-icon' in cls:
                self.stack[-1]['icon'] = a.get('data-icon')
                self.span = None
            else:
                self.span = None

    def handle_endtag(self, tag):
        if self.cur_nav is None:
            return
        if tag == 'nav':
            self.cur_nav = None
        elif tag == 'span':
            self.span = None
        elif tag == 'li' and self.stack:
            li = self.stack.pop()
            for _ in range(li.pop('_ul', 0)):
                self.lists.pop()

    def handle_data(self, data):
        if self.cur_nav is not None and self.stack and self.span:
            li = self.stack[-1]
            li[self.span] = li.get(self.span, '') + data


def navs(body):
    p = MenuParser()
    p.feed(body)
    return p


def shape(items):
    """Compact representation: labels, '---' for dividers, 'H:' for headings, children in []."""
    out = []
    for it in items:
        if it['kind'] == 'divider':
            out.append('---')
            continue
        s = ('H:' if it['kind'] == 'heading' else '') + it['label']
        if it['children']:
            out.append({s: shape(it['children'])})
        else:
            out.append(s)
    return out


def flat(items):
    for it in items:
        yield it
        yield from flat(it['children'])


def find(items, label):
    for it in flat(items):
        if it['label'] == label:
            return it
    return None


def menu(client, path, slug):
    st, body = client.page(path, slug)
    p = navs(body)
    nav = p.navs.get(slug)
    return st, body, nav


SQL_ERR = re.compile(r'(SQLSTATE|mysqli_sql_exception|You have an error in your SQL|Table \'[^\']+\' doesn\'t exist|DatabaseException)', re.I)


# ---------------------------------------------------------------- phases

def phase_main():
    guest = Client()
    clients = {}
    for u in ['cliente', 'operatore', 'hdadmin', 'superu', 'inactiveu', 'overrideu']:
        c = Client()
        st = c.login(u)
        check('setup', f'login {u}', st in (302, 303), f'HTTP {st}')
        clients[u] = c

    # ---- 1. three users, three menus; guest only guestOnly
    expected = {
        'cliente': ['Tickets', 'New ticket', '---', 'Help'],
        'operatore': ['Tickets', {'H:Desk': ['Queue']}, '---', 'Help'],
        'hdadmin': ['Tickets', 'New ticket', {'H:Desk': ['Queue', {'Reports': ['Monthly']}]}, '---',
                    {'H:Admin': ['Users', 'Roles']}, '---', 'Help'],
    }
    shapes = {}
    for u, exp in expected.items():
        st, body, nav = menu(clients[u], '/page', 'helpdesk')
        got = shape(nav['items']) if nav else None
        shapes[u] = got
        check(1, f'helpdesk menu for {u}', st == 200 and got == exp, f'got {json.dumps(got)}')
    check(1, 'three users get three different menus', len({json.dumps(s) for s in shapes.values()}) == 3)
    st, body, nav = menu(guest, '/page', 'helpdesk')
    check(1, 'guest sees only the guestOnly item', nav and shape(nav['items']) == ['Sign in'],
          f'got {json.dumps(shape(nav["items"]) if nav else None)}')
    for u in expected:
        st, body, nav = menu(clients[u], '/page', 'helpdesk')
        check(1, f'{u} does not see guestOnly "Sign in"', find(nav['items'], 'Sign in') is None)

    # guests menu: headings/dividers without permissions vs guests
    st, body, nav = menu(guest, '/page', 'guests')
    g = shape(nav['items']) if nav else None
    check(1, 'guest: guestOnly items + headings/dividers without permissions',
          g == ['H:G-heading-noperm', 'G-guest', '---', 'G-guest2', {'H:G-heading-guestonly-children': ['G-guest3']}],
          f'got {json.dumps(g)}')
    check(1, 'guest: item without permissions not shown', g is not None and 'G-noperm' not in json.dumps(g))
    check(1, 'guest: heading with permissions not shown', g is not None and 'G-heading-perm' not in json.dumps(g))
    st, body, nav = menu(clients['hdadmin'], '/page', 'guests')
    g = shape(nav['items']) if nav else None
    check(1, 'signed-in on guests menu: only item without permissions', g == ['G-noperm'], f'got {json.dumps(g)}')

    # ---- 2. structure rules
    st, body, nav = menu(clients['hdadmin'], '/page', 'helpdesk')
    check(2, 'match all: Users shown with users.view+users.edit (hdadmin)', find(nav['items'], 'Users') is not None)
    st, body, nav = menu(clients['operatore'], '/page', 'helpdesk')
    check(2, 'match all: Users hidden with only users.view (operatore)', find(nav['items'], 'Users') is None)
    check(2, 'match any: Roles hidden for operatore (neither roles.view nor reports.view)',
          find(nav['items'], 'Roles') is None)
    check(2, 'heading Admin disappears when no child is visible (operatore)',
          nav and 'H:Admin' not in json.dumps(shape(nav['items'])))
    check(2, 'active => false hides the item (Profile)', find(nav['items'], 'Profile') is None)

    st, body, nav = menu(clients['cliente'], '/page', 'dividers')
    d = shape(nav['items']) if nav else None
    check(2, 'dividers never lead, trail or repeat', d == ['DA', '---', 'DC'], f'got {json.dumps(d)}')

    st, body, nav = menu(clients['cliente'], '/page', 'headings')
    h = shape(nav['items']) if nav else None
    check(2, 'headings: empty heading kept only when followed by something before next heading/divider',
          h == ['H:H2-empty-followed-by-visible', 'HV', '---', 'HW', {'H:H5-children-one-visible': ['HC2']}],
          f'got {json.dumps(h)}')

    st, body, nav = menu(clients['cliente'], '/page', 'parents')
    p = shape(nav['items']) if nav else None
    check(2, 'children hidden when the parent is hidden (permissions) or inactive',
          p == [{'P-visible': ['P-visible-child']}], f'got {json.dumps(p)}')

    st, body, nav = menu(clients['cliente'], '/page', 'depth')
    dp = shape(nav['items']) if nav else None
    check(2, 'max depth 3 by default: L4 ignored', dp == [{'L1': [{'L2': ['L3']}]}], f'got {json.dumps(dp)}')
    levels = re.findall(r'data-level="(\d)"', body)
    check(2, 'no list deeper than level 3 in HTML', levels and max(map(int, levels)) == 3, f'levels {levels}')

    # $menuMaxDepth override through .env
    env = open(APP + '/.env').read()
    open(APP + '/.env', 'w').write(env + '\nrolewarden.menuMaxDepth = 2\n')
    try:
        st, body, nav = menu(clients['cliente'], '/page', 'depth')
        dp = shape(nav['items']) if nav else None
        check(2, '$menuMaxDepth = 2 (via .env) shows two levels', dp == [{'L1': ['L2']}], f'got {json.dumps(dp)}')
    finally:
        open(APP + '/.env', 'w').write(env)

    # ---- 3. addresses
    st, body, nav = menu(clients['cliente'], '/page', 'urls')
    items = {it['label']: it for it in flat(nav['items'])} if nav else {}
    check(3, 'urls menu rendered', st == 200 and nav is not None, f'HTTP {st}')
    site = BASE + '/index.php/'
    exp_href = {
        'U-rel': site + 'admin/users',
        'U-abs': '/abs/path',
        'U-hash': '#frag',
        'U-query': '?q=1',
        'U-https': 'https://example.com/x',
        'U-http': 'http://example.com/y',
        'U-mailto': 'mailto:a@example.com',
        'U-tel': 'tel:+39123',
        'U-newtab': 'https://example.com/nt',
        'R-params': site + 'tickets/42',
        'R-plain': site + 'tickets',
    }
    for lab, href in exp_href.items():
        got = items.get(lab, {}).get('href')
        check(3, f'{lab} shown with href {href}', got == href, f'got {got!r}')
    for lab in ['U-js', 'U-jsmixed', 'U-jsspace', 'U-jstab', 'U-data', 'U-vbs', 'U-ftp']:
        check(3, f'{lab} (scheme not allowed) hidden', lab not in items,
              f'href {items.get(lab, {}).get("href")!r}' if lab in items else '')
    for lab in ['R-missing', 'R-noparams', 'R-badparams']:
        check(3, f'{lab} (route missing / wrong params) hidden', lab not in items,
              f'href {items.get(lab, {}).get("href")!r}' if lab in items else '')
    check(3, 'no javascript: anywhere in the menu HTML', 'javascript' not in body.lower().split('<nav', 1)[-1])
    nt = items.get('U-newtab', {}).get('a_attrs', {})
    check(3, 'newTab: target=_blank with rel noopener', nt.get('target') == '_blank' and 'noopener' in (nt.get('rel') or ''),
          f'attrs {nt}')
    nn = items.get('U-https', {}).get('a_attrs', {})
    check(3, 'no target on items without newTab', 'target' not in nn, f'attrs {nn}')
    # protocol-relative: reported as observation
    pr = items.get('U-protorel', {}).get('href')
    results.append(('3', f'OBSERVATION: protocol-relative //evil.example.com/p -> {pr!r}', True, 'see ambiguities'))
    print(f'OBS [3] protocol-relative url rendered as {pr!r}')

    # ---- 4. current page
    st, body, nav = menu(clients['hdadmin'], '/reports/monthly', 'helpdesk')
    mo, rep, desk = find(nav['items'], 'Monthly'), find(nav['items'], 'Reports'), find(nav['items'], 'Desk')
    check(4, 'current item: aria-current="page" and is-current',
          mo and mo['a_attrs'].get('aria-current') == 'page' and 'is-current' in mo['li_class'],
          f'li class {mo and mo["li_class"]!r}, a {mo and mo.get("a_attrs")}')
    check(4, 'parents of current item are is-open (Reports, heading Desk)',
          rep and 'is-open' in rep['li_class'] and desk and 'is-open' in desk['li_class'],
          f'Reports {rep and rep["li_class"]!r}, Desk {desk and desk["li_class"]!r}')
    others = [it['label'] for it in flat(nav['items']) if 'is-current' in it['li_class'] or
              (it.get('a_attrs') or {}).get('aria-current')]
    check(4, 'only one item is current', others == ['Monthly'], f'current: {others}')
    tk = find(nav['items'], 'Tickets')
    check(4, 'non-ancestor not is-open', tk and 'is-open' not in tk['li_class'], f'{tk and tk["li_class"]!r}')
    st, body, nav = menu(clients['hdadmin'], '/admin/users', 'helpdesk')
    us, adm = find(nav['items'], 'Users'), find(nav['items'], 'Admin')
    check(4, 'url item current on its page (admin/users) and heading is-open',
          us and 'is-current' in us['li_class'] and us['a_attrs'].get('aria-current') == 'page'
          and adm and 'is-open' in adm['li_class'], f'Users {us and us["li_class"]!r}, Admin {adm and adm["li_class"]!r}')
    st, body, nav = menu(clients['cliente'], '/tickets/42', 'urls')
    rp = find(nav['items'], 'R-params')
    check(4, 'route item with params current on /tickets/42', rp and 'is-current' in rp['li_class'],
          f'{rp and rp["li_class"]!r}')
    rpl = find(nav['items'], 'R-plain')
    results.append(('4', f'OBSERVATION: on /tickets/42 R-plain (/tickets) li class = {rpl and rpl["li_class"]!r}', True, ''))
    st, body, nav = menu(clients['hdadmin'], '/tickets?page=2', 'helpdesk')
    tk = find(nav['items'], 'Tickets')
    results.append(('4', f'OBSERVATION: on /tickets?page=2 Tickets li class = {tk and tk["li_class"]!r}', True, ''))
    st, body, nav = menu(clients['hdadmin'], '/l3', 'depth')
    l3, l2, l1 = find(nav['items'], 'L3'), find(nav['items'], 'L2'), find(nav['items'], 'L1')
    check(4, 'three-level chain: L3 current, L2 and L1 is-open',
          l3 and 'is-current' in l3['li_class'] and l2 and 'is-open' in l2['li_class'] and l1 and 'is-open' in l1['li_class'],
          f'L1 {l1 and l1["li_class"]!r} L2 {l2 and l2["li_class"]!r} L3 {l3 and l3["li_class"]!r}')

    # ---- 5. badges
    st, body, nav = menu(clients['cliente'], '/page', 'badges')
    b = {it['label']: it for it in flat(nav['items'])}
    check(5, 'badge 5 shown', b.get('B-five', {}).get('badge') == '5', f'{b.get("B-five", {}).get("badge")!r}')
    for lab in ['B-zero', 'B-null', 'B-empty']:
        check(5, f'{lab}: no badge element', lab in b and 'badge' not in b[lab], f'{b.get(lab)}')
    check(5, 'text badge "new" shown', b.get('B-text', {}).get('badge') == 'new')
    check(5, 'badge value escaped', b.get('B-html', {}).get('badge') == '<b>x</b>' and '<b>x</b>' not in body,
          f'{b.get("B-html", {}).get("badge")!r}')
    check(5, 'unregistered badge key: item shown without badge', 'B-unreg' in b and 'badge' not in b['B-unreg'],
          f'{b.get("B-unreg")}')
    uid = sql("select id from users where username='cliente'")
    check(5, 'badge callback receives the user id', b.get('B-user', {}).get('badge') == 'u' + uid,
          f'{b.get("B-user", {}).get("badge")!r}')
    st, body, nav = menu(guest, '/page', 'helpdesk')
    st, gb, gnav = menu(guest, '/page', 'badges')
    results.append(('5', f'OBSERVATION: guest on badges menu -> {json.dumps(shape(gnav["items"])) if gnav else None}', True, ''))
    st, body, nav = menu(clients['cliente'], '/page', 'helpdesk')
    check(5, 'badge from helpdesk config (tickets.open) shown on Tickets', find(nav['items'], 'Tickets').get('badge') == '7')

    # ---- 7. tree, forUser, unknown slug, custom view
    st, body = clients['operatore'].req('/t/tree/helpdesk')
    tree = json.loads(body)['tree']
    labels = [t.get('label') or t.get('type') for t in tree]
    check(7, 'rolewarden_menu_tree() returns filtered items for the signed-in user',
          labels == ['Tickets', 'Desk', 'divider', 'Help'] and [c['label'] for c in tree[1]['children']] == ['Queue'],
          f'labels {labels}')
    st, body = guest.req('/t/tree/nope-unknown')
    check(7, 'rolewarden_menu_tree() unknown slug -> empty', json.loads(body)['tree'] in ([], ''), body[:200])
    st, body = guest.req('/t/render/nope-unknown')
    check(7, 'rolewarden_menu() unknown slug -> empty string', st == 200 and body == '', f'HTTP {st} body {body[:100]!r}')
    hid = sql("select id from users where username='hdadmin'")
    st, body = guest.req(f'/t/foruser/{hid}/helpdesk')
    fu = json.loads(body)
    el = [t.get('label') or t.get('type') for t in fu.get('entity', [])]
    il = [t.get('label') or t.get('type') for t in fu.get('int', [])]
    check(7, "service('rwMenu')->forUser(\$user, slug) as a guest gives hdadmin's items",
          el == ['Tickets', 'New ticket', 'Desk', 'divider', 'Admin', 'divider', 'Help'], f'labels {el}; int id: {fu.get("int_error") or il}')
    st, body = clients['hdadmin'].req('/t/render/helpdesk?view=App%5CViews%5Cnav')
    m = re.search(r'<pre id="custom-view">(.*)</pre>', body, re.S)
    cv = json.loads(html.unescape(m.group(1))) if m else None
    check(7, "rolewarden_menu(slug, ['view' => ...]) passes \$menu and \$items to the view",
          cv is not None and 'items' in cv and [i.get('label') for i in cv['items']][0] == 'Tickets',
          f'menu {cv and cv["menu"]}')
    st, body, nav = menu(clients['cliente'], '/page', 'lang')
    check(7, 'label as language key translated', nav and nav['items'][0]['label'] == 'Translated tickets',
          f'{nav and nav["items"][0]["label"]!r}')

    # ---- 8. escaping
    st, body, nav = menu(clients['cliente'], '/page', 'esc')
    seg = body.split('<!-- MENU esc -->')[1].split('<!-- END esc -->')[0]
    check(8, 'no raw <script> from labels or name', '<script' not in seg.lower(), '')
    check(8, 'no injected <img>/<i> element', '<img' not in seg.lower() and '<i>' not in seg.lower())
    check(8, 'menu name escaped in aria-label', nav and nav['aria-label'] == '<script>alert("name")</script>',
          f'{nav and nav["aria-label"]!r}')
    it0 = nav['items'][0] if nav else {}
    check(8, 'label escaped and readable', it0.get('label') == '<script>alert("label")</script>', f'{it0.get("label")!r}')
    check(8, 'href with quotes escaped (no attribute injection)',
          it0.get('href') == '/x?a="onmouseover="alert(1)' and 'onmouseover' not in it0.get('a_attrs', {}),
          f'attrs {it0.get("a_attrs")}')
    check(8, 'icon escaped', it0.get('icon') == '"><img src=x onerror=alert(2)>', f'{it0.get("icon")!r}')
    it1 = nav['items'][1] if nav and len(nav['items']) > 1 else {}
    check(8, "single quotes in href escaped", it1.get('href') == "/y'onclick='alert(3)" and 'onclick' not in it1.get('a_attrs', {}),
          f'attrs {it1.get("a_attrs")}')
    check(8, 'helpdesk name with HTML escaped in aria-label',
          '<b>Main</b>' not in menu(clients['cliente'], '/page', 'helpdesk')[1])

    # ---- 9. super admin, deactivated, user override
    st, body, nav = menu(clients['superu'], '/page', 'helpdesk')
    s = shape(nav['items']) if nav else None
    check(9, 'super admin sees all items with permissions (except his own negative override on reports.view)',
          s == ['Tickets', 'New ticket', {'H:Desk': ['Queue']}, '---', {'H:Admin': ['Users', 'Roles']}, '---', 'Help'],
          f'got {json.dumps(s)}')
    st, body, nav = menu(clients['superu'], '/page', 'dividers')
    d = shape(nav['items']) if nav else None
    check(9, 'super admin sees items whose permission does not even exist (nobody.has)',
          d == ['DA', '---', 'DB', '---', 'DC', '---', 'DD'], f'got {json.dumps(d)}')
    st, body, nav = menu(clients['overrideu'], '/page', 'helpdesk')
    check(9, 'negative user override (tickets.view) hides Tickets for an hdadmin', find(nav['items'], 'Tickets') is None,
          json.dumps(shape(nav['items'])))
    iid = sql("select id from users where username='inactiveu'")
    st, body, nav = menu(clients['inactiveu'], '/page', 'helpdesk')
    check(9, 'inactiveu (hdadmin) sees the full menu while active', find(nav['items'], 'Users') is not None)
    sql(f"update users set active=0 where id={iid}")
    clients['inactiveu'].req(f'/t/forget?user={iid}')
    st, body = guest.req(f'/t/explain?u={iid}&p=tickets.view')
    check(9, 'explain() says rule inactive for the deactivated user', json.loads(body).get('rule') == 'inactive', body[:200])
    st, body, nav = menu(clients['inactiveu'], '/page', 'helpdesk')
    s = shape(nav['items']) if nav else None
    check(9, 'deactivated user sees no item with permissions', nav is not None and s == ['Help'],
          f'HTTP {st} got {json.dumps(s)}')
    st, body = guest.req(f'/t/foruser/{iid}/helpdesk')
    check(9, 'forUser() of deactivated user: no item with permissions',
          [t['label'] for t in json.loads(body)['entity']] == ['Help'], body[:300])
    sql(f"update users set active=1 where id={iid}")
    clients['inactiveu'].req(f'/t/forget?user={iid}')

    # ---- 6. database menus through the models
    st, body = guest.req('/t/model', [
        {'model': 'menu', 'op': 'insert', 'data': {'slug': 'shared', 'name': 'Shared from DB'}},
    ])
    r = json.loads(body)
    menu_id = r[0] if r and isinstance(r[0], int) else None
    check(6, 'MenuModel::insert creates a menu', menu_id is not None, body[:300])
    st, body = guest.req('/t/model', [
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': menu_id, 'label': 'From DB', 'type': 'url', 'url': 'from-db', 'sort': 1}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': menu_id, 'label': 'DB assign', 'type': 'route', 'route_name': 'tickets.show',
                                                    'route_params': [42], 'permissions': ['tickets.assign'], 'sort': 2}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': menu_id, 'label': 'DB all', 'type': 'url', 'url': 'db-all',
                                                    'permissions': ['users.view', 'users.edit'], 'match_mode': 'all', 'sort': 3}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': menu_id, 'label': 'DB guest', 'type': 'url', 'url': 'db-guest',
                                                    'guest_only': 1, 'sort': 4}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': menu_id, 'label': 'DB inactive', 'type': 'url', 'url': 'db-inactive',
                                                    'is_active': 0, 'sort': 5}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': menu_id, 'label': 'DB js', 'type': 'url', 'url': 'javascript:alert(1)', 'sort': 6}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': menu_id, 'label': 'DB <b>esc</b>', 'type': 'url', 'url': 'db-esc', 'sort': 7,
                                                    'badge_key': 'b.five', 'new_tab': 1}},
    ])
    ids = json.loads(body)
    check(6, 'MenuItemModel::insert with permissions/route_params as PHP arrays', all(isinstance(i, int) for i in ids), body[:400])
    stored = sql(f"select permissions, route_params from acl_menu_items where menu_id={menu_id} and label='DB assign'")
    results.append(('6', f'OBSERVATION: stored permissions/route_params columns = {stored!r}', True, ''))
    assign_id = ids[1] if len(ids) > 1 else None
    st, body = guest.req('/t/model', [
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': menu_id, 'parent_id': assign_id, 'label': 'DB child', 'type': 'url', 'url': 'db-child'}},
    ])
    st, body, nav = menu(clients['operatore'], '/page', 'shared')
    s = shape(nav['items']) if nav else None
    check(6, 'stored menu wins over config menu with the same slug (operatore)',
          s == ['From DB', {'DB assign': ['DB child']}, 'DB <b>esc</b>'], f'got {json.dumps(s)}; name {nav and nav["aria-label"]!r}')
    check(6, 'stored menu name used', nav and nav['aria-label'] == 'Shared from DB', f'{nav and nav["aria-label"]!r}')
    da = find(nav['items'], 'DB assign') if nav else None
    check(6, 'stored route item with route_params builds the URL', da and da.get('href') == BASE + '/index.php/tickets/42', f'{da and da.get("href")}')
    st, body, nav = menu(clients['hdadmin'], '/page', 'shared')
    s = shape(nav['items']) if nav else None
    check(6, 'stored menu: match all, guest_only, is_active, javascript filtered (hdadmin)',
          s == ['From DB', {'DB assign': ['DB child']}, 'DB all', 'DB <b>esc</b>'], f'got {json.dumps(s)}')
    de = find(nav['items'], 'DB <b>esc</b>') if nav else None
    check(6, 'stored item: label escaped, badge and new_tab applied',
          de and de.get('badge') == '5' and (de.get('a_attrs') or {}).get('target') == '_blank' and '<b>esc</b>' not in body,
          f'{de}')
    st, body, nav = menu(guest, '/page', 'shared')
    s = shape(nav['items']) if nav else None
    check(6, 'stored menu for guest: only guest_only item', s == ['DB guest'], f'got {json.dumps(s)}')

    # write through the model -> next request
    st, body = guest.req('/t/model', [{'model': 'item', 'op': 'update', 'id': ids[0], 'data': {'label': 'From DB v2'}}])
    st, body, nav = menu(clients['operatore'], '/page', 'shared')
    check(6, 'update through MenuItemModel visible at the next request', nav and find(nav['items'], 'From DB v2') is not None,
          json.dumps(shape(nav['items'])) if nav else '')
    st, body = guest.req('/t/model', [{'model': 'menu', 'op': 'update', 'id': menu_id, 'data': {'name': 'Shared DB v2'}}])
    st, body, nav = menu(clients['operatore'], '/page', 'shared')
    check(6, 'update through MenuModel (name) visible at the next request', nav and nav['aria-label'] == 'Shared DB v2',
          f'{nav and nav["aria-label"]!r}')
    # direct query: documented as NOT emptying the cache
    sql(f"update acl_menu_items set label='From DB direct' where id={ids[0]}")
    st, body, nav = menu(clients['operatore'], '/page', 'shared')
    results.append(('6', 'OBSERVATION: after a direct UPDATE (no model) the menu shows '
                    + json.dumps(shape(nav['items']) if nav else None) + ' (doc: a direct query does not empty the cache)', True, ''))
    st, body = guest.req('/t/model', [{'model': 'item', 'op': 'update', 'id': ids[0], 'data': {'label': 'From DB v3'}}])
    st, body, nav = menu(clients['operatore'], '/page', 'shared')
    check(6, 'next model write empties the cache again', nav and find(nav['items'], 'From DB v3') is not None,
          json.dumps(shape(nav['items'])) if nav else '')
    # delete through model
    st, body = guest.req('/t/model', [{'model': 'item', 'op': 'delete', 'id': ids[0]}])
    st, body, nav = menu(clients['operatore'], '/page', 'shared')
    check(6, 'delete through MenuItemModel visible at the next request', nav and find(nav['items'], 'From DB v3') is None,
          json.dumps(shape(nav['items'])) if nav else '')
    # role permission change visible at once
    rid = sql("select id from acl_roles where slug='operatore'")
    pid = sql("select id from acl_permissions where slug='tickets.assign'")
    sql(f"delete from acl_role_permissions where role_id={rid} and permission_id={pid}")
    guest.req(f'/t/forget?role={rid}')
    st, body, nav = menu(clients['operatore'], '/page', 'shared')
    s1 = shape(nav['items']) if nav else None
    st, body, nav2 = menu(clients['operatore'], '/page', 'helpdesk')
    s2 = shape(nav2['items']) if nav2 else None
    check(6, 'role loses tickets.assign: DB item and config Queue disappear at the next request',
          s1 == [] or (s1 is not None and 'DB assign' not in json.dumps(s1)) and 'Queue' not in json.dumps(s2),
          f'shared {json.dumps(s1)}; helpdesk {json.dumps(s2)}')
    sql(f"insert into acl_role_permissions (role_id, permission_id) values ({rid},{pid})")
    guest.req(f'/t/forget?role={rid}')
    st, body, nav = menu(clients['operatore'], '/page', 'helpdesk')
    check(6, 'role regains tickets.assign: Queue back at once', nav and find(nav['items'], 'Queue') is not None)
    # menu only in the DB
    st, body = guest.req('/t/model', [
        {'model': 'menu', 'op': 'insert', 'data': {'slug': 'dbonly', 'name': 'Only DB'}},
    ])
    mid2 = json.loads(body)[0]
    guest.req('/t/model', [{'model': 'item', 'op': 'insert', 'data': {'menu_id': mid2, 'label': 'Only', 'type': 'url', 'url': 'only'}}])
    st, body, nav = menu(clients['cliente'], '/page', 'dbonly')
    check(6, 'menu stored only in the DB is printed', nav and shape(nav['items']) == ['Only'])
    # deleting the stored menu falls back to config
    st, body = guest.req('/t/model', [{'model': 'menu', 'op': 'delete', 'id': menu_id}])
    st, body, nav = menu(clients['operatore'], '/page', 'shared')
    s = shape(nav['items']) if nav else None
    check(6, 'deleting the stored menu falls back to the config one', s == ['From config'], f'got {json.dumps(s)} / {body[:200] if not nav else ""}')
    orphan = sql(f"select count(*) from acl_menu_items where menu_id={menu_id}")
    results.append(('6', f'OBSERVATION: items left in acl_menu_items after MenuModel::delete of their menu: {orphan}', True, ''))

    # ---- 8. no SQL on screen anywhere in these responses
    for u, c in list(clients.items()) + [('guest', guest)]:
        for slug in ['helpdesk', 'urls', 'esc', 'shared', 'dbonly']:
            st, body = c.page('/page', slug)
            if SQL_ERR.search(body) or st >= 500:
                check(8, f'no SQL error on screen ({u}, {slug})', False, f'HTTP {st}')
                break
        else:
            check(8, f'no SQL error on screen and no 5xx ({u})', True)


def phase_premigration():
    """Menu tables absent (simulates an app updated to the new code before migrating)."""
    guest = Client()
    c = Client()
    check(10, 'login hdadmin without menu tables', c.login('hdadmin') in (302, 303))
    st, body, nav = menu(c, '/page', 'helpdesk')
    s = shape(nav['items']) if nav else None
    check(10, 'config menu works without menu tables', st == 200 and s is not None and 'Tickets' in json.dumps(s),
          f'HTTP {st} got {json.dumps(s)} {"" if nav else SQL_ERR.search(body) and SQL_ERR.search(body).group(0)}')
    st, body, nav = menu(guest, '/page', 'helpdesk')
    check(10, 'guest: config menu works without menu tables', st == 200 and nav and shape(nav['items']) == ['Sign in'], f'HTTP {st}')
    st, body = c.req('/t/render/dbonly')
    check(10, 'slug only in DB: empty, no error, no SQL on screen', st == 200 and body == '' and not SQL_ERR.search(body),
          f'HTTP {st} {body[:150]!r}')
    st, body = c.req('/t/tree/helpdesk')
    check(10, 'rolewarden_menu_tree() works without menu tables', st == 200 and 'Tickets' in body, f'HTTP {st}')
    st, body = c.req('/rolewarden')
    check(10, 'panel opens without menu tables (no 5xx, no SQL)', st < 500 and not SQL_ERR.search(body), f'HTTP {st}')


if __name__ == '__main__':
    phase = sys.argv[1] if len(sys.argv) > 1 else 'main'
    {'main': phase_main, 'premigration': phase_premigration}[phase]()
    for r in results:
        if r[1].startswith('OBSERVATION'):
            print(f'OBS [{r[0]}] {r[1]}')
    fails = [r for r in results if not r[2]]
    print(f'\n{len(results)} checks, {len(fails)} failed')
    sys.exit(1 if fails else 0)
