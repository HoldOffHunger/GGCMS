#!/usr/bin/env python3
"""Reads Japanese the Japanese way for GGCMS's entry codes (J-554): text on stdin, Hepburn romaji on stdout, lower case.

ICU reads every Han character as Mandarin, so 大杉栄 would come out da shan rong. cutlet (MeCab with UniDic) reads words in
context; a name's reading often can't be known from its characters, so names.json beside this file is asked first, longest
match first: cutlet reads 大杉栄 as Oosugi Hisashi, and 八太舟三 as Hatta fune san.

cutlet and its dictionary live in a folder of their own, GGCMS_LATINIZE_SITE, by default /opt/ggcms-latinize/site, so
nothing is installed into the system's Python. Exit 2 if they're missing; the generator then drops the kanji instead."""
import json
import os
import re
import sys
from pathlib import Path

SITE = os.environ.get("GGCMS_LATINIZE_SITE", "/opt/ggcms-latinize/site")
NAMES = Path(__file__).resolve().with_name("names.json")


def read(text: str, katsu, names: dict) -> str:
    out, i = [], 0
    longest = max((len(k) for k in names), default=0)
    while i < len(text):
        for size in range(min(longest, len(text) - i), 0, -1):
            if text[i:i + size] in names:
                out.append(f" {names[text[i:i + size]]} ")
                i += size
                break
        else:
            j = i  # a run of text with no known name in it
            while j < len(text) and not any(text[j:j + s] in names for s in range(1, longest + 1)):
                j += 1
            out.append(" " + katsu.romaji(text[i:j]) + " ")
            i = j
    return " ".join(re.sub(r"[^a-z0-9]+", " ", "".join(out).lower()).split())  # cutlet writes ・ as /


def main() -> int:
    sys.path.insert(0, SITE)
    try:
        import cutlet
    except ImportError:
        print(f"cutlet is not installed in {SITE}", file=sys.stderr)
        return 2
    katsu = cutlet.Cutlet()
    katsu.use_foreign_spelling = False  # アナーキー is anaakii, not "anarchy": the code spells what the title says
    names = json.loads(NAMES.read_text(encoding="utf-8")) if NAMES.exists() else {}
    for line in sys.stdin.read().splitlines():
        print(read(line, katsu, names))
    return 0


if __name__ == "__main__":
    sys.exit(main())
