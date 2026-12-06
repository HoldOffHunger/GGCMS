"""Run with python3 tests/cli/integration/audit_number_padding.py [PHP_BIN]."""
import json
import subprocess
import sys
from pathlib import Path

TOOL = (Path(__file__).resolve().parents[3]
        / "usr/lib/ggcms/cli/scripts/internal/entries/audit_number_padding.php")


def row(id, title, listing, code, parent=0, sort=""):
    return dict(id=id, Publish=1, Title=title, Subtitle="", ListTitle=listing,
                ListTitleSortKey=sort, Code=code, parents=[parent])


entries = [
    row(1, "Chapter 02", "Chapter 00002", "chapter-02"),
    row(2, "Chapter 2", "Chapter 2", "chapter-2"),
    row(3, "Section 08", "Section 00008", "section-08"),
    row(4, "Study 4", "Study 00004", "study-4"),
    row(5, "00161 Katajanokka", "00161 Katajanokka", "00161-katajanokka"),
    row(6, "1,000 Welcomes", "1,000 Welcomes", "1000-welcomes"),
    row(7, "Different title", "Different title", "book-7-chapter-03-of-punishment", sort="Historical key"),
    row(8, "1848, the Year of Revolutions", "01848 The Year of Revolutions", "1848-the-year",
        sort="0000001848 The Year of Revolutions"),
    row(9, "Chapter 01", "Chapter 01", "chapter-01", parent=999),
]
php = sys.argv[1] if len(sys.argv) == 2 else "php"
output = subprocess.check_output([php, str(TOOL)], input="".join(json.dumps(entry) + "\n" for entry in entries), text=True)
report = json.loads(output)
proposals = {item["id"]: item["after"] for item in report["proposals"]}
assert "Code" not in proposals[1] and report["collisions"][0]["holders"] == [2]
assert proposals[3]["Code"] == "section-8" and proposals[3]["Title"] == "Section 8"
assert proposals[4]["ListTitle"] == "Study 4" and proposals[4]["ListTitleSortKey"] == "Study 0000000004"
assert 5 not in proposals and 6 not in proposals and 9 not in proposals
assert proposals[7] == {"Code": "book-7-chapter-3-of-punishment"}
assert proposals[8] == {"ListTitle": "1848 The Year of Revolutions"}
print("Padding audit checks passed.")
