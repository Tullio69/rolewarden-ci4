#!/usr/bin/env python3
"""Re-verification of tappa MENU-M3 after the fixes for D1/D2 and the documented answers to A1-A7.

Black-box: HTTP requests to the throwaway app of verify-menu-m3.setup.sh (port 8099) and direct
queries on rolewarden_test. Reuses the helpers of verify-menu-m3.py. Password from MYSQL_PWD.

Checks (documentation/api.html, section "menus", as of the commit under test):
  R1 a permission that is not an area.action slug is refused by MenuItemModel on save (insert, update)
  R2 such a permission written directly in the database hides its item, the page does not fail
  R3 an unreadable permissions JSON hides its item
  R4 a taken menu slug fails MenuModel validation (insert() false, error on slug), no SQL error;
     a menu updated while keeping its own slug saves
  R5 every documented item field name is accepted and honoured
  R6 the same for a configured item with an invalid permission (it "reaches the menu another way")
"""
import importlib.util
import sys as _sys
_sys.dont_write_bytecode = True
import json
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
spec = importlib.util.spec_from_file_location('vm3', os.path.join(HERE, 'verify-menu-m3.py'))
vm3 = importlib.util.module_from_spec(spec)
spec.loader.exec_module(vm3)
Client, menu, shape, find, sql, check, SQL_ERR, BASE = (vm3.Client, vm3.menu, vm3.shape, vm3.find, vm3.sql,
                                                        vm3.check, vm3.SQL_ERR, vm3.BASE)
results = vm3.results


def model(c, ops):
    st, body = c.req('/t/model', ops)
    try:
        return st, json.loads(body), body
    except ValueError:
        return st, None, body


def has_error_on(res, field):
    return any(isinstance(x, dict) and 'errors' in x and field in x['errors'] for x in (res or []))


def refused(res, field):
    """Refused on save: insert()/update() false with an error on field, or an exception (no row written)."""
    if res and res[0] is False and has_error_on(res, field):
        return 'validation'
    if res and isinstance(res[0], dict) and 'exception' in res[0] and not SQL_ERR.search(res[0]['exception']):
        return 'exception: ' + res[0]['exception']
    return None


def no_exception(res):
    return not any(isinstance(x, dict) and 'exception' in x for x in (res or []))


def main():
    guest = Client()
    users = {}
    for u in ['cliente', 'operatore', 'hdadmin', 'superu']:
        users[u] = Client()
        users[u].login(u)

    # ------------------------------------------------ R4 menu slug unique, update keeping own slug
    st, r, body = model(guest, [{'model': 'menu', 'op': 'insert', 'data': {'slug': 'rv', 'name': 'Reverify'}}])
    mid = r[0] if r and isinstance(r[0], int) else None
    check('R4', 'MenuModel::insert of a new slug works', mid is not None, body[:200])
    st, r, body = model(guest, [{'model': 'menu', 'op': 'insert', 'data': {'slug': 'rv', 'name': 'Duplicate'}}])
    check('R4', 'taken slug: insert() returns false', r and r[0] is False, body[:300])
    check('R4', 'taken slug: validation error on slug', has_error_on(r, 'slug'), body[:300])
    check('R4', 'taken slug: no exception, no SQL text, HTTP 200', st == 200 and no_exception(r) and not vm3.SQL_ERR.search(body),
          f'HTTP {st} {body[:300]}')
    check('R4', 'taken slug: no second row', sql("select count(*) from acl_menus where slug='rv'") == '1')
    # slug taken by a configured menu only (helpdesk is in config, not in the DB): documented "stored wins", so allowed
    st, r, body = model(guest, [{'model': 'menu', 'op': 'update', 'id': mid, 'data': {'slug': 'rv', 'name': 'Reverify renamed'}}])
    check('R4', 'update keeping its own slug saves', r and r[0] is True and not has_error_on(r, 'slug'), body[:300])
    st, r, body = model(guest, [{'model': 'menu', 'op': 'update', 'id': mid, 'data': {'name': 'Reverify renamed 2'}}])
    check('R4', 'update without slug saves', r and r[0] is True, body[:300])
    st, r2, body2 = model(guest, [{'model': 'menu', 'op': 'insert', 'data': {'slug': 'rv-other', 'name': 'Other'}}])
    other = r2[0] if r2 and isinstance(r2[0], int) else None
    st, r, body = model(guest, [{'model': 'menu', 'op': 'update', 'id': other, 'data': {'slug': 'rv'}}])
    check('R4', 'update to a slug taken by another menu: false with error on slug, no SQL',
          r and r[0] is False and has_error_on(r, 'slug') and no_exception(r) and not vm3.SQL_ERR.search(body), body[:300])
    check('R4', 'name persisted', sql(f"select name from acl_menus where id={mid}") == 'Reverify renamed 2')
    # same through HTTP in production-like terms: the error body never carries SQL (already checked above)

    # ------------------------------------------------ R5 documented field names
    st, r, body = model(guest, [
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': mid, 'type': 'heading', 'label': 'RV-Head', 'sort': 1}},
    ])
    head = r[0] if r and isinstance(r[0], int) else None
    full = {'menu_id': mid, 'parent_id': head, 'type': 'route', 'label': 'RV-Full', 'icon': 'rv-icon',
            'route_name': 'tickets.show', 'route_params': [7], 'url': None, 'new_tab': 1,
            'permissions': ['users.view', 'users.edit'], 'match_mode': 'all', 'guest_only': 0,
            'badge_key': 'b.five', 'sort': 2, 'is_active': 1}
    st, r, body = model(guest, [{'model': 'item', 'op': 'insert', 'data': full}])
    full_id = r[0] if r and isinstance(r[0], int) else None
    check('R5', 'insert with all 15 documented fields accepted', full_id is not None and no_exception(r), body[:300])
    row = sql(f"select concat_ws('|', menu_id, parent_id, type, label, icon, route_name, route_params, ifnull(url,'NULL'),"
              f" new_tab, permissions, match_mode, guest_only, badge_key, sort, is_active) from acl_menu_items where id={full_id or 0}")
    check('R5', 'all documented fields stored', row == f'{mid}|{head}|route|RV-Full|rv-icon|tickets.show|[7]|NULL|1|'
          '["users.view","users.edit"]|all|0|b.five|2|1', row)
    st, r, body = model(guest, [
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': mid, 'type': 'url', 'label': 'RV-Url', 'url': 'rv-url', 'sort': 3}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': mid, 'type': 'url', 'label': 'RV-Guest', 'url': 'rv-guest',
                                                    'guest_only': 1, 'sort': 4}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': mid, 'type': 'url', 'label': 'RV-Off', 'url': 'rv-off',
                                                    'is_active': 0, 'sort': 5}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': mid, 'type': 'divider', 'sort': 6}},
        {'model': 'item', 'op': 'insert', 'data': {'menu_id': mid, 'type': 'url', 'label': 'RV-Any', 'url': 'rv-any',
                                                    'permissions': ['users.view', 'reports.view'], 'match_mode': 'any', 'sort': 7}},
    ])
    check('R5', 'other documented field combinations accepted', r and all(isinstance(x, int) for x in r), body[:300])
    st, body, nav = menu(users['hdadmin'], '/page', 'rv')
    s = shape(nav['items']) if nav else None
    check('R5', 'hdadmin: heading > full item, url, divider, any; guest_only and is_active=0 hidden',
          s == [{'H:RV-Head': ['RV-Full']}, 'RV-Url', '---', 'RV-Any'], f'HTTP {st} {json.dumps(s)}')
    f = find(nav['items'], 'RV-Full') if nav else None
    check('R5', 'route_name + route_params -> url_to(), new_tab, icon, badge_key honoured',
          f and f.get('href') == BASE + '/index.php/tickets/7' and (f.get('a_attrs') or {}).get('target') == '_blank'
          and f.get('icon') == 'rv-icon' and f.get('badge') == '5', f'{f}')
    st, body, nav = menu(users['operatore'], '/page', 'rv')
    s = shape(nav['items']) if nav else None
    check('R5', 'operatore (users.view only): match_mode all hides RV-Full and its heading, any keeps RV-Any',
          s == ['RV-Url', '---', 'RV-Any'], json.dumps(s))
    st, body, nav = menu(guest, '/page', 'rv')
    s = shape(nav['items']) if nav else None
    check('R5', 'guest: only the guest_only item', s == ['RV-Guest'], json.dumps(s))
    st, r, body = model(guest, [{'model': 'item', 'op': 'update', 'id': full_id, 'data': {'sort': 99, 'parent_id': None}}])
    st, body, nav = menu(users['hdadmin'], '/page', 'rv')
    s = shape(nav['items']) if nav else None
    # the heading has no children now but RV-Url follows it, so it stays (documented heading rule)
    check('R5', 'sort and parent_id updated through the model are honoured (RV-Full moved last, out of the heading)',
          s == ['H:RV-Head', 'RV-Url', '---', 'RV-Any', 'RV-Full'], json.dumps(s))

    # ------------------------------------------------ R1 invalid permission refused by the model
    bad_values = [['tickets.*'], ['notaslug'], ['Tickets.View'], ['tickets.view', '*'], ['']]
    for bad in bad_values:
        st, r, body = model(guest, [{'model': 'item', 'op': 'insert', 'data': {
            'menu_id': mid, 'type': 'url', 'label': 'RV-Bad', 'url': 'rv-bad', 'permissions': bad, 'sort': 50}}])
        how = refused(r, 'permissions')
        check('R1', f'insert with permissions {json.dumps(bad)}: refused on save, no SQL text', how is not None, body[:300])
        results.append(('R1', f'OBSERVATION: insert {json.dumps(bad)} refused by {how}', True, ''))
    check('R1', 'no RV-Bad row stored', sql(f"select count(*) from acl_menu_items where label='RV-Bad'") == '0')
    st, r, body = model(guest, [{'model': 'item', 'op': 'insert', 'data': {
        'menu_id': mid, 'type': 'url', 'label': 'RV-Good', 'url': 'rv-good', 'permissions': ['tickets.view'], 'sort': 51}}])
    good = r[0] if r and isinstance(r[0], int) else None
    check('R1', 'valid area.action permission still accepted', good is not None, body[:200])
    st, r, body = model(guest, [{'model': 'item', 'op': 'update', 'id': good, 'data': {'permissions': ['tickets.*']}}])
    how = refused(r, 'permissions')
    check('R1', 'update to an invalid permission: refused on save, no SQL text', how is not None, body[:300])
    results.append(('R1', f'OBSERVATION: update to ["tickets.*"] refused by {how}', True, ''))
    check('R1', 'stored permissions unchanged after the refused update',
          sql(f"select permissions from acl_menu_items where id={good}") == '["tickets.view"]')

    # ------------------------------------------------ R2 / R3 direct writes
    sql(f"insert into acl_menu_items (menu_id, type, label, url, permissions, match_mode, guest_only, new_tab, is_active, sort)"
        f" values ({mid},'url','RV-Wild','rv-wild','[\"tickets.*\"]','any',0,0,1,60),"
        f" ({mid},'url','RV-Noslug','rv-noslug','[\"notaslug\"]','any',0,0,1,61),"
        f" ({mid},'url','RV-Mixed','rv-mixed','[\"tickets.view\",\"tickets.*\"]','any',0,0,1,62),"
        f" ({mid},'url','RV-Json','rv-json','{{bad json','any',0,0,1,63),"
        f" ({mid},'url','RV-JsonObj','rv-jsonobj','\"tickets.view\"','any',0,0,1,64),"
        f" ({mid},'url','RV-After','rv-after',NULL,'any',0,0,1,65)")
    # empty the menu cache the documented way: a write through a model
    model(guest, [{'model': 'menu', 'op': 'update', 'id': mid, 'data': {'name': 'Reverify'}}])
    for u in ['cliente', 'hdadmin', 'superu']:
        st, body, nav = menu(users[u], '/page', 'rv')
        labels = [i['label'] for i in vm3.flat(nav['items'])] if nav else []
        check('R2', f'{u}: page HTTP 200, menu printed, no SQL/exception text', st == 200 and nav is not None
              and not SQL_ERR.search(body) and 'InvalidArgumentException' not in body, f'HTTP {st} {body[:200] if not nav else ""}')
        check('R2', f'{u}: items with invalid permission hidden (tickets.*, notaslug)',
              'RV-Wild' not in labels and 'RV-Noslug' not in labels, json.dumps(labels))
        results.append(('R2', f'OBSERVATION: {u}: RV-Mixed (["tickets.view","tickets.*"]) shown = {"RV-Mixed" in labels}', True, ''))
        check('R3', f'{u}: unreadable permissions JSON hides the item', 'RV-Json' not in labels, json.dumps(labels))
        results.append(('R3', f'OBSERVATION: {u}: RV-JsonObj (JSON string "tickets.view", not a list) shown = {"RV-JsonObj" in labels}', True, ''))
        check('R2', f'{u}: the rest of the menu still shown (RV-Url, RV-After)', 'RV-Url' in labels and 'RV-After' in labels,
              json.dumps(labels))
    st, body = users['hdadmin'].req('/t/tree/rv')
    check('R2', 'rolewarden_menu_tree() with the bad rows: 200, bad items absent',
          st == 200 and 'RV-Wild' not in body and 'RV-Json' not in body and 'RV-After' in body, f'HTTP {st} {body[:200]}')
    hd = sql("select id from users where username='hdadmin'")
    st, body = guest.req(f'/t/foruser/{hd}/rv')
    check('R2', 'forUser() with the bad rows: 200, bad items absent',
          st == 200 and 'RV-Wild' not in body and 'RV-Json' not in body and 'RV-After' in body, f'HTTP {st} {body[:200]}')

    # ------------------------------------------------ R6 configured item with an invalid permission
    for u in ['cliente', 'hdadmin', 'superu']:
        st, body, nav = menu(users[u], '/page', 'badperm')
        labels = [i['label'] for i in vm3.flat(nav['items'])] if nav else []
        check('R6', f'{u}: config menu with invalid permissions: 200, bad items hidden, others shown',
              st == 200 and 'C-Wild' not in labels and 'C-Noslug' not in labels and 'C-Ok' in labels
              and not SQL_ERR.search(body) and 'InvalidArgumentException' not in body,
              f'HTTP {st} {json.dumps(labels)}')
    st, body, nav = menu(guest, '/page', 'badperm')
    check('R6', 'guest: config menu with invalid permissions renders, no error', st == 200, f'HTTP {st}')

    # ------------------------------------------------ no SQL anywhere, menus of the first run unchanged
    for u, c in list(users.items()) + [('guest', guest)]:
        st, body = c.page('/page', 'rv,badperm,helpdesk')
        check('R2', f'{u}: no 5xx and no SQL text on a page with all the menus', st < 500 and not SQL_ERR.search(body), f'HTTP {st}')


if __name__ == '__main__':
    main()
    for r in results:
        if r[1].startswith('OBSERVATION'):
            print(f'OBS [{r[0]}] {r[1]}')
    fails = [r for r in results if not r[2]]
    print(f'\n{len(results)} checks, {len(fails)} failed')
    sys.exit(1 if fails else 0)
