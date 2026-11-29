#!/usr/bin/env bash
# A real transfer and importer move against a newly created local database.
# Requires PHP 8.5. Set GGCMS_CONFIG_REPO to the private configuration checkout.
# Run: bash tests/cli/integration/transfer_permalink.sh --local-fixture
# Set PHP_BIN if PHP 8.5 is installed somewhere other than the default.
set -euo pipefail
if [[ ${1:-} != --local-fixture ]]; then
    echo "Usage: bash $0 --local-fixture" >&2
    exit 1
fi
: "${GGCMS_CONFIG_REPO:?Set the path to the private configuration checkout}"
php_bin=${PHP_BIN:-/opt/php85/bin/php}
if [[ -z ${PHP_BIN:-} && ! -x $php_bin ]]; then
    php_bin=php
fi
if ! "$php_bin" -r 'exit(PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 5 ? 0 : 1);' 2>/dev/null; then
    echo "This fixture requires PHP 8.5. Set PHP_BIN to its executable." >&2
    exit 1
fi
fixture_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)
engine=$(cd -- "$fixture_dir/../../.." && pwd)
artifacts=$(mktemp -d)
printf 'Fixture logs: %s\n' "$artifacts"
db=j99perm$(od -An -N5 -tx1 /dev/urandom | tr -d ' \n')
[[ "$db" =~ ^j99perm[0-9a-f]{10}$ ]]
export GGCMS_WORK_DIR="$artifacts/work"
export GGCMS_TEST_TRANSFER_HOST=$db.test
host=$GGCMS_TEST_TRANSFER_HOST
php() { "$php_bin" -d mysqli.default_host=localhost "$@"; }
mysql() { command mysql --protocol=socket "$@"; }
pid=
cleanup() {
    if test -n "$pid"; then kill "$pid" 2>/dev/null || true; fi
    mysql -e "DROP DATABASE $db"
}
mysql -e "CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
trap cleanup EXIT
LC_ALL=C sed '/^INSERT INTO /d' "$engine/usr/lib/ggcms/cli/sql/clonefrom.sql" | mysql "$db"
mysql "$db" <<'SQL'
SET SESSION sql_mode = '';
INSERT INTO Entry (id, Title, ListTitle, Code, Publish) VALUES
 (1, 'Permalink fixture', 'Permalink fixture', '', 1),
 (2, 'First parent', 'First parent', 'first-parent', 1),
 (3, 'Second parent', 'Second parent', 'second-parent', 1),
 (4, 'Transfer fixture J99', 'Transfer fixture J99', 'transfer-fixture', 1);
INSERT INTO Assignment (id, Parentid, Childid) VALUES
 (1, 1, 0), (2, 1, 2), (3, 1, 3), (44, 2, 4);
INSERT INTO User (id, Username) VALUES (1, 'permalink-fixture-admin');
INSERT INTO UserAdmin (id, Userid) VALUES (1, 1);
SQL
php -S 127.0.0.1:18499 "$fixture_dir/transfer_permalink_router.php" > "$artifacts/http.log" 2>&1 &
pid=$!
sleep 1
kill -0 "$pid"
probe() {
    local label=$1 parent=$2
    local path="$artifacts/$label.html"
    local code
    code=$(curl -sS --max-time 15 -H "Host: $host" -o "$path" -w '%{http_code}' 'http://127.0.0.1:18499/?id=44')
    echo "$label: HTTP $code"
    test "$code" = 200
    grep -q 'Transfer fixture J99' "$path"
    grep -q "/$parent/transfer-fixture/" "$path"
    test "$(mysql -N "$db" -e 'SELECT id,Parentid,Childid FROM Assignment WHERE Childid=4')" = "$(printf '44\t%s\t4' "$3")"
    echo "$label: assignment 44 resolves to /$parent/transfer-fixture/"
}
probe before first-parent 2
php "$engine/usr/lib/ggcms/cli/scripts/internal/entries/transfer_entry.php" "$host" --path=/first-parent/transfer-fixture/ --to=3 --user=ADMIN --apply | tee "$artifacts/transfer.log"
probe after-transfer second-parent 3
printf 'Entry_id\tEntry_ParentPath\n4\t/first-parent/\n' > "$artifacts/import.tsv"
php "$engine/usr/lib/ggcms/cli/scripts/internal/entries/import_entries.php" "$host" --file="$artifacts/import.tsv" --user=ADMIN --apply | tee "$artifacts/import.log"
probe after-import first-parent 2
printf 'Entry_id\tEntry_Identifier\tEntry_ParentIdentifier\tEntry_Title\tEntry_Code\tEntry_Publish\n4\t\tnew-parent\t\t\t\n\tnew-parent\t\tThird parent\tthird-parent\t1\n' > "$artifacts/import-identifier.tsv"
php "$engine/usr/lib/ggcms/cli/scripts/internal/entries/import_entries.php" "$host" \
    --file="$artifacts/import-identifier.tsv" --user=ADMIN --apply | tee "$artifacts/import-identifier.log"
third_parent=$(mysql -N "$db" -e "SELECT id FROM Entry WHERE Code='third-parent'")
[[ "$third_parent" =~ ^[0-9]+$ ]]
probe after-import-identifier third-parent "$third_parent"
