#!/bin/bash
# update_one.sh <folder> <php> <language> [apply|prod]
# One language's corrections to lessons already on the site (make_lessons_update.py's lessons-update-<language>.sql in
# <folder>): finds this database's own rows, previews, and with apply or prod imports them. prod keeps the page cache
# and re-renders the lessons that changed and the Patterns page, as lessons_update_run.sh does for its four languages.
D=$1; PHP=$2; L=$3; MODE=$4; cd "$D" || exit 1
IMPORT=/usr/lib/ggcms/cli/scripts/internal/entries/import_entries.php
HEAD='Entry_id\tEntry_Title\tEntryTranslation_id\tEntryTranslation_Title\tDescription_id\tDescription_Description\tWordPiece_id\tWordPiece_Piece\tWordForm_id\tWordForm_BuiltFromEntryid\tDelete\n'
( printf "$HEAD"; mysql -N -B --default-character-set=utf8mb4 earthfluent < lessons-update-$L.sql ) > lessons-update-$L.tsv
echo "$L rows found: $(( $(wc -l < lessons-update-$L.tsv) - 1 ))"
run() { $PHP $IMPORT earthfluent.com --file=$D/lessons-update-$L.tsv --user=ADMIN --limit=0 $1 --report=$D/report-$L.txt > /dev/null 2>&1
        echo "exit $?: updated $(grep -c 'Updated old record$' report-$L.txt) unchanged $(grep -c 'Unchanged$' report-$L.txt) skipped $(grep -c 'Skipped$' report-$L.txt) error $(grep -c 'Error$' report-$L.txt)"; }
echo "preview $(run "")"
grep -h -A3 "Skipped$\|Error$" report-$L.txt | head -16
[ -z "$MODE" ] && exit 0
if ! grep -q "skipped 0 error 0" <<< "$(run "")"; then echo "PREVIEW NOT CLEAN, nothing applied"; exit 1; fi
# the lessons to re-render are read before the import: each changed row's lesson
ids=$(awk -F'\t' 'NR>1 && $1!="" {print $1}' lessons-update-$L.tsv | sort -un | paste -sd, -)
mysql -N -B earthfluent -e "SELECT DISTINCT CONCAT('/', c.Code, '/', t.Code, '/', l.Code, '/') FROM Entry l JOIN Assignment la ON la.Childid=l.id JOIN Entry t ON t.id=la.Parentid JOIN Assignment ta ON ta.Childid=t.id JOIN Entry c ON c.id=ta.Parentid JOIN Assignment ca ON ca.Childid=c.id AND ca.Parentid=1 WHERE l.id IN ($ids) OR l.id IN (SELECT a.Parentid FROM Assignment a WHERE a.Childid IN ($ids))" > urls-$L.txt
echo "/$L/patterns/" >> urls-$L.txt
if [ "$MODE" = "prod" ]; then FLAGS="--apply --keep-cache"; else FLAGS="--apply"; fi
echo "apply $(run "$FLAGS")"
if [ "$MODE" = "prod" ]; then
  ok=0; sort -u urls-$L.txt > urls-$L-u.txt
  while read -r url; do nice -n 19 $PHP /usr/lib/ggcms/cli/scripts/internal/page_cache/warm_page_cache.php --domain=earthfluent.com --url="$url" --format=html > /dev/null 2>&1 && ok=$((ok+1)); done < urls-$L-u.txt
  echo "re-rendered $ok of $(wc -l < urls-$L-u.txt)"
fi
