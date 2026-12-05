#!/usr/bin/env bash
# ROUTES-M1 collaudo, whole run. Needs MYSQL_PWD in the environment (never written to the repository).
# 1) snapshot rolewarden_test  2) prepare the test app  3) fresh install + migration checks
# 4) users  5) HTTP checks  6) stop the server  7) restore rolewarden_test and compare with the snapshot
set -u
HERE=$(cd "$(dirname "$0")" && pwd)
APP=${RW_APP:-/tmp/rw-app-m1}
PORT=${RW_PORT:-8098}
WORK=${RW_WORK:-/tmp/rw-m1-snap}
: "${MYSQL_PWD:?set MYSQL_PWD}"
export RW_APP=$APP RW_PORT=$PORT MYSQL_PWD
M="mysql -h127.0.0.1 -uroot rolewarden_test"
DUMP="mysqldump -h127.0.0.1 -uroot --skip-dump-date --routines --events rolewarden_test"
mkdir -p "$WORK"
[ -f "$WORK/before.sql" ] || $DUMP > "$WORK/before.sql"
echo "snapshot: $(sha256sum < "$WORK/before.sql")"

bash "$HERE/verify-routes-m1.setup.sh"
cd "$APP"
echo "== fresh install on an emptied rolewarden_test =="
( echo 'SET FOREIGN_KEY_CHECKS=0;'; $M -N -e "SELECT CONCAT('DROP TABLE IF EXISTS \`',table_name,'\`;') FROM information_schema.tables WHERE table_schema='rolewarden_test'" ) | $M
php spark migrate -n 'CodeIgniter\Settings' | tail -1
php spark migrate -n 'CodeIgniter\Shield' | tail -1
php spark migrate -n RoleWarden | tail -1
php spark db:seed 'RoleWarden\Database\Seeds\RoleWardenSeeder' | tail -1
bash "$HERE/verify-routes-m1.migrations.sh"

echo "== users =="
for u in "plain user" "paneladmin admin" "superadm super-admin" "negadmin admin" "posonly user"; do
  set -- $u; php spark collaudo:mkuser "$1" "$1@t.test" 'Collaudo-Pass-2026!' "$2" | tail -1
done
$M -e "insert into acl_user_permissions (user_id,permission_id,granted,created_at,updated_at) select u.id,p.id,0,now(),now() from users u, acl_permissions p where u.username='negadmin' and p.slug='routes.view';
       insert into acl_user_permissions (user_id,permission_id,granted,created_at,updated_at) select u.id,p.id,1,now(),now() from users u, acl_permissions p where u.username='posonly' and p.slug='routes.view'"
echo "plain: role user | paneladmin: admin (panel role) | superadm: super-admin | negadmin: admin + negative override routes.view | posonly: user + positive override routes.view"
php spark cache:clear | tail -1

php spark serve --port "$PORT" > "$WORK/serve.log" 2>&1 &
sleep 2
python3 -I "$HERE/verify-routes-m1.py"; rc=$?
pkill -f "spark serve --port $PORT"; pkill -f "127.0.0.1:$PORT"; pkill -f "localhost:$PORT"

echo "== restore rolewarden_test =="
( echo 'SET FOREIGN_KEY_CHECKS=0;'; $M -N -e "SELECT CONCAT('DROP TABLE IF EXISTS \`',table_name,'\`;') FROM information_schema.tables WHERE table_schema='rolewarden_test'" ) | $M
$M < "$WORK/before.sql"
$DUMP > "$WORK/after.sql"
if cmp -s "$WORK/before.sql" "$WORK/after.sql"; then echo "restore: identical to snapshot ($(sha256sum < "$WORK/after.sql" | cut -c1-16)...)"; else echo "restore: DIFFERENT from snapshot"; rc=1; fi
exit $rc
