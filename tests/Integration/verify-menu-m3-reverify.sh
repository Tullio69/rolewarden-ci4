#!/usr/bin/env bash
# Runner of the MENU-M3 re-verification (after the fixes of D1/D2 and the documented A1-A7).
# Prerequisites as for verify-menu-m3.sh: test app in $RW_APP served on :8099, fixture in $RW_WORK.
# Password from MYSQL_PWD (environment). Only rolewarden_test is touched.
set -u
APP=${RW_APP:-/tmp/rw-app}
WORK=${RW_WORK:-/tmp/rw-m3}
HERE=$(cd "$(dirname "$0")" && pwd)
DB=rolewarden_test
: "${MYSQL_PWD:?set MYSQL_PWD}"
CFG="$APP/app/Config/RoleWarden.php"

# A configured menu with invalid permission slugs, added once to the throwaway app (not to the module).
if ! grep -q "'badperm'" "$CFG"; then
  python3 -I - "$CFG" <<'EOF'
import sys
p = sys.argv[1]
s = open(p).read()
menu = """        'badperm' => ['name' => 'Bad permissions', 'items' => [
            ['label' => 'C-Ok', 'url' => 'c-ok'],
            ['label' => 'C-Wild', 'url' => 'c-wild', 'permissions' => ['tickets.*']],
            ['label' => 'C-Noslug', 'url' => 'c-noslug', 'permissions' => ['notaslug']],
            ['label' => 'C-After', 'url' => 'c-after', 'permissions' => ['tickets.view']],
        ]],
"""
s = s.replace("        'shared' => [", menu + "        'shared' => [", 1)
open(p, 'w').write(s)
EOF
fi

echo "== restore fixture"
mysql -h127.0.0.1 -uroot "$DB" < "$WORK/fixture.sql"
(cd "$APP" && php spark cache:clear >/dev/null)
echo "== reverify"
python3 -I "$HERE/verify-menu-m3-reverify.py"
