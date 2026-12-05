#!/usr/bin/env bash
# Runner of the MENU-M3 black-box verification.
# Prerequisites: the test app built by verify-menu-m3.setup.sh in $RW_APP (default /tmp/rw-app),
# served with `php spark serve --port 8099`, its fixture dumped in $RW_WORK/fixture.sql.
# The database password is read from MYSQL_PWD (environment), never written here.
# Only the rolewarden_test database is touched.
set -u
APP=${RW_APP:-/tmp/rw-app}
WORK=${RW_WORK:-/tmp/rw-m3}
HERE=$(cd "$(dirname "$0")" && pwd)
DB=rolewarden_test
: "${MYSQL_PWD:?set MYSQL_PWD}"
my() { mysql -h127.0.0.1 -uroot -N -B "$DB" "$@"; }
tables() { my -e "select group_concat(table_name order by table_name) from information_schema.tables where table_schema='$DB' and table_name like 'acl_menu%'"; }

echo "== restore fixture"
my < "$WORK/fixture.sql"
(cd "$APP" && php spark cache:clear >/dev/null)

echo "== phase main"
python3 -I "$HERE/verify-menu-m3.py" main
MAIN=$?

echo
echo "== point 10: migrations"
my < "$WORK/fixture.sql"
(cd "$APP" && php spark cache:clear >/dev/null)
FULL=$(tables)
echo "menu tables with the full migration: $FULL"
echo "-- simulate an application not yet migrated: drop the two tables and forget the migration"
my -e "SET FOREIGN_KEY_CHECKS=0; DROP TABLE acl_menu_items; DROP TABLE acl_menus; SET FOREIGN_KEY_CHECKS=1; DELETE FROM migrations WHERE class LIKE '%CreateMenus';"
(cd "$APP" && php spark cache:clear >/dev/null)
echo "menu tables now: '$(tables)'"
python3 -I "$HERE/verify-menu-m3.py" premigration
PRE=$?
echo "-- php spark migrate -n RoleWarden"
(cd "$APP" && php spark migrate -n RoleWarden 2>&1 | grep -v '^$' | tail -3)
echo "migrations row: $(my -e "select concat(version,' batch ',batch) from migrations where class like '%CreateMenus'")"
AFTER_MIGRATE=$(tables)
echo "menu tables after migrate: $AFTER_MIGRATE"
PREV=$(( $(my -e "select batch from migrations where class like '%CreateMenus'") - 1 ))
echo "-- php spark migrate:rollback -b $PREV"
(cd "$APP" && php spark migrate:rollback -b "$PREV" -f 2>&1 | grep -v '^$' | tail -3)
AFTER_ROLLBACK=$(tables)
echo "menu tables after rollback: '$AFTER_ROLLBACK'"
echo "other acl_ tables still there: $(my -e "select count(*) from information_schema.tables where table_schema='$DB' and table_name like 'acl_%'")"
echo "-- migrate again"
(cd "$APP" && php spark migrate -n RoleWarden 2>&1 | grep -v '^$' | tail -1)
AGAIN=$(tables)
echo "menu tables after second migrate: $AGAIN"
MIG=1
if [ "$AFTER_MIGRATE" = "$FULL" ] && [ "$AFTER_ROLLBACK" = "NULL" ] && [ "$AGAIN" = "$FULL" ]; then
  echo "PASS [10] migrate creates acl_menus and acl_menu_items, rollback removes them"; MIG=0
else
  echo "FAIL [10] migrate/rollback of the menu tables"
fi
echo
echo "== exit codes: main=$MAIN premigration=$PRE migrations=$MIG"
