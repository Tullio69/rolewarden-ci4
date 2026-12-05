#!/usr/bin/env bash
# ROUTES-M1, point 1 (migration part): routes.view added to the panel role, rollback harmless.
# Needs MYSQL_PWD in the environment. Works on rolewarden_test only, in the app $RW_APP.
set -u
APP=${RW_APP:-/tmp/rw-app-m1}
: "${MYSQL_PWD:?set MYSQL_PWD}"
M="mysql -h127.0.0.1 -uroot rolewarden_test -N -B"
cd "$APP"
pass=0; fail=0
ok() { echo "PASS  $1"; pass=$((pass+1)); }
ko() { echo "FAIL  $1 -- $2"; fail=$((fail+1)); }
check() { # name expected actual
  if [ "$2" = "$3" ]; then ok "$1"; else ko "$1" "expected [$2] got [$3]"; fi
}
holders() { $M -e "select group_concat(r.slug order by r.slug) from acl_role_permissions rp join acl_roles r on r.id=rp.role_id join acl_permissions p on p.id=rp.permission_id where p.slug='routes.view'"; }
permcount() { $M -e "select count(*) from acl_permissions"; }
rpcount() { $M -e "select count(*) from acl_role_permissions"; }

echo "== fresh install (Settings, Shield, RoleWarden in separate batches, then seeder) =="
check "routes.view exists after fresh migrate" 1 "$($M -e "select count(*) from acl_permissions where slug='routes.view'")"
check "routes.view held by panel role (admin, default)" "admin" "$(holders)"
check "super-admin role has no explicit row (passes by rule)" 0 "$($M -e "select count(*) from acl_role_permissions rp join acl_roles r on r.id=rp.role_id join acl_permissions p on p.id=rp.permission_id where p.slug='routes.view' and r.slug='super-admin'")"
P0=$(permcount); RP0=$(rpcount)

echo "== simulate a 1.2 install upgraded with a custom panel role =="
$M -e "insert into acl_roles (slug,name,description,is_system,created_at,updated_at) values ('helpdesk-admin','Helpdesk admin','',0,now(),now())" 2>&1 \
  || $M -e "insert into acl_roles (slug,name) values ('helpdesk-admin','Helpdesk admin')"
$M -e "delete rp from acl_role_permissions rp join acl_permissions p on p.id=rp.permission_id where p.slug='routes.view'; delete from acl_permissions where slug='routes.view'; delete from migrations where class like '%AddRoutePermissions'"
php spark collaudo:setting panelRole helpdesk-admin
php spark cache:clear >/dev/null 2>&1
out=$(php spark migrate -n RoleWarden 2>&1); echo "$out" | tail -3
check "migrate runs only AddRoutePermissions" 1 "$(echo "$out" | grep -c 'Running:')"
check "routes.view given to the configured panel role" "helpdesk-admin" "$(holders)"
B=$($M -e "select max(batch) from migrations")
check "AddRoutePermissions in its own new batch" "$B" "$($M -e "select batch from migrations where class like '%AddRoutePermissions'")"

echo "== rollback of that batch =="
P1=$(permcount)
out=$(php spark migrate:rollback -b $((B-1)) -f 2>&1); echo "$out" | tail -3
check "rollback without errors" 0 "$(echo "$out" | grep -ci 'error\|exception')"
check "routes.view removed by rollback" 0 "$($M -e "select count(*) from acl_permissions where slug='routes.view'")"
check "no orphan role_permissions" 0 "$($M -e "select count(*) from acl_role_permissions rp left join acl_permissions p on p.id=rp.permission_id where p.id is null")"
check "other permissions untouched" "$((P1-1))" "$(permcount)"
check "other migrations still there" 0 "$($M -e "select count(*) from migrations where class like '%AddRoutePermissions'")"

echo "== back to the default panel role, migrate again =="
php spark collaudo:setting panelRole
$M -e "delete from acl_roles where slug='helpdesk-admin'"
php spark cache:clear >/dev/null 2>&1
php spark migrate -n RoleWarden 2>&1 | tail -2
check "routes.view back on admin" "admin" "$(holders)"
check "permission count as after fresh install" "$P0" "$(permcount)"
check "role_permissions count as after fresh install" "$RP0" "$(rpcount)"

echo "== migrate again is a no-op =="
out=$(php spark migrate -n RoleWarden 2>&1)
check "second migrate runs nothing" 0 "$(echo "$out" | grep -c 'Running:')"

echo "== panelRole '' (empty): nobody receives it =="
$M -e "delete rp from acl_role_permissions rp join acl_permissions p on p.id=rp.permission_id where p.slug='routes.view'; delete from acl_permissions where slug='routes.view'; delete from migrations where class like '%AddRoutePermissions'"
php spark collaudo:setting panelRole ''
php spark cache:clear >/dev/null 2>&1
php spark migrate -n RoleWarden 2>&1 | tail -1
check "routes.view exists" 1 "$($M -e "select count(*) from acl_permissions where slug='routes.view'")"
check "no role holds routes.view" "NULL" "$(holders)"
php spark collaudo:setting panelRole
# restore admin's grant for the HTTP tests (as the default migration does)
$M -e "insert into acl_role_permissions (role_id, permission_id) select r.id, p.id from acl_roles r, acl_permissions p where r.slug='admin' and p.slug='routes.view'"
check "admin restored" "admin" "$(holders)"
php spark cache:clear >/dev/null 2>&1

echo "== full RoleWarden rollback and reinstall =="
RB=$($M -e "select min(batch) from migrations where namespace='RoleWarden'")
out=$(php spark migrate:rollback -b $((RB-1)) -f 2>&1); echo "$out" | tail -2
check "full RoleWarden rollback without errors" 0 "$(echo "$out" | grep -ci 'error\|exception')"
check "no acl_ tables left" 0 "$($M -e "select count(*) from information_schema.tables where table_schema='rolewarden_test' and table_name like 'acl\_%'")"
out=$(php spark migrate -n RoleWarden 2>&1; php spark db:seed 'RoleWarden\Database\Seeds\RoleWardenSeeder' 2>&1)
check "reinstall without errors" 0 "$(echo "$out" | grep -ci 'error\|exception')"
check "routes.view on admin after reinstall" "admin" "$(holders)"
php spark cache:clear >/dev/null 2>&1

echo "migrations: $pass passed, $fail failed"
