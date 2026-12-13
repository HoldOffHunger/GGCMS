#!/usr/bin/env bash
set -euo pipefail
if [[ ${1:-} != --local-fixture ]]; then
    echo "Usage: $0 --local-fixture" >&2
    exit 2
fi
: "${GGCMS_CONFIG_REPO:?Set the private configuration checkout}"
engine=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../../.." && pwd)
work=$(mktemp -d)
db=j436text$(od -An -N5 -tx1 /dev/urandom | tr -d ' \n')
[[ $db =~ ^j436text[0-9a-f]{10}$ ]]
mysql() { command mysql --protocol=socket "$@"; }
mysql -e "CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
trap 'mysql -e "DROP DATABASE $db"' EXIT
printf 'Fixture logs: %s\n' "$work"
export GGCMS_WORK_DIR="$work/work"
sed '/^INSERT INTO /d' "$engine/usr/lib/ggcms/cli/sql/clonefrom.sql" | mysql "$db"
python3 - "$work" <<'PY'
import base64, hashlib, json, pathlib, sys
root = pathlib.Path(sys.argv[1])
headers = ['Entry_id', 'TextBody_id', 'TextBody_ExactCurrentSHA256', 'TextBody_ExactTextBase64']
records = []
inserts = []
for i, ending in enumerate(('\r\n\r\n', '\n\n', '\r\n\r\n'), 2):
    before = ('\n<p> Un café </p>\n\n<p>Credit to archives</p>' + ending).encode()
    after = ('\n<p> Un café </p>' + ending).encode()
    records.append([i, i, hashlib.sha256(before).hexdigest(), base64.b64encode(after).decode()])
    inserts.append(f"INSERT INTO TextBody (id, Text, Entryid) VALUES ({i}, UNHEX('{before.hex()}'), {i});")
    (root/f'before-{i}.hex').write_text(before.hex().upper())
    (root/f'after-{i}.hex').write_text(after.hex().upper())
(root/'bodies.sql').write_text('\n'.join(inserts))
(root/'valid.json').write_text(json.dumps([headers, *records[:2]]))
(root/'image.json').write_text(json.dumps([
    [*headers, 'Image_Title'], [*records[2], 'Another image'],
]))
stale = records[0].copy()
stale[2] = hashlib.sha256(b'out-of-date guard').hexdigest()
(root/'stale.json').write_text(json.dumps([headers, stale]))
PY
{
cat <<'SQL'
SET SESSION sql_mode = '';
INSERT INTO Entry (id, Title, ListTitle, ListTitleSortKey, Code, Publish) VALUES
 (1,'Fixture root','Fixture root','Fixture root','',1),
 (2,'First body','First body','First body','first-body',1),
 (3,'Second body','Second body','Second body','second-body',1),
 (4,'Image body','Image body','Image body','image-body',1);
INSERT INTO Assignment (id, Parentid, Childid) VALUES (1,1,0),(2,1,2),(3,1,3),(4,1,4);
INSERT INTO User (id, Username) VALUES (1,'fixture-admin');
INSERT INTO UserAdmin (id, Userid) VALUES (1,1);
INSERT INTO Image (id, Entryid, FileName, Title) VALUES (1,4,'fixture.png','Image fixture');
SQL
cat "$work/bodies.sql"
} | mysql "$db"
run() {
    local name=$1; shift
    "${PHP_BIN:-php8.4}" -d mysqli.default_host=localhost -d mysqli.default_user=root \
        "$engine/usr/lib/ggcms/cli/scripts/internal/entries/import_entries.php" "$db.test" \
        --file="$work/$name.json" --user=ADMIN --keep-cache --report="$work/$name.report" "$@" > "$work/$name.log"
}
body() { mysql -NB "$db" -e "SELECT HEX(Text) FROM TextBody WHERE id=$1"; }
run stale
grep -q 'SHA-256 guard did not match' "$work/stale.report"
test "$(body 2)" = "$(cat "$work/before-2.hex")"
run image || true
grep -q 'moves, additions, deletes or edits to other record types' "$work/image.report"
test "$(body 4)" = "$(cat "$work/before-4.hex")"
test "$(mysql -NB "$db" -e 'SELECT COUNT(*) FROM Image WHERE id=1')" = 1
run valid
test "$(grep -c -E '^Line [0-9]+ +Updated old record' "$work/valid.report")" = 2
test "$(body 2)" = "$(cat "$work/before-2.hex")"
test "$(body 3)" = "$(cat "$work/before-3.hex")"
run valid --apply
test "$(grep -c -E '^Line [0-9]+ +Updated old record' "$work/valid.report")" = 2
test "$(body 2)" = "$(cat "$work/after-2.hex")"
test "$(body 3)" = "$(cat "$work/after-3.hex")"
echo 'Exact TextBody preview, byte-identical application, stale guard and image refusal passed.'
