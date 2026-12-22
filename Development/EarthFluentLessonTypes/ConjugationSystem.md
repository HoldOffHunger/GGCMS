# EarthFluent's conjugation system

A handoff for whoever picks this up next. Written by Claude (Fable) with Ben on 16 November 2026. It says what exists,
how to run it, how to add a language, what is live, and what is not. Ben does not read this file: anything he needs to
know, say to him in chat.

## What it is

EarthFluent teaches 13 languages. Each course has ten lesson types; two of them, **Patterns** and **Sentence Building**,
are built on a **spine** of eighteen jobs every language does (`spine.json`): who is doing it, when, still going or
finished, telling someone to do it, and so on. Every course has one hand-written lesson per job (`grid-<language>.json`,
Part 1 of that job).

The conjugation system makes everything after Part 1 from dictionary data, with no model writing any form:

1. `make_forms.py` reads a verb's table out of the Wiktionary dump and names each form by the spine's **features**
   (`who=i;when=now`), not by grammar terms. Output: `forms-<language>.json`.
2. `make_forms_import.py` hangs those forms on the course's own verb entries as `WordForm` rows (`FormText` is the form,
   `BaseWord` the dictionary word, `Features` what it says, `Source` `wiktionary`). The verb's page then shows a table.
3. `make_form_lessons.py` turns forms into lessons in the grid's shape, from a **recipe** per job. Output:
   `lessons-<language>.json`. `check_grid.py` checks it; `make_grid_import.py --lessons` makes the import file.
4. `make_lessons_update.py` and `make_forms_update.py` correct lessons and forms already on the site (the importer can
   make a record, not change one). `ship/corrections_run.sh` runs what they write, on Fumiko or prod. A row that lost
   lit pieces from its end has them deleted by a separate `pieces-delete-<language>.sql` (`--table=WordPiece`). Until
   17 Nov 2026 the importer reported such deletes and kept the rows: Remove skipped any type the site's form hides.

**Everything about a language lives in one file: `forms-recipes-<language>.json`.** Its `about` field says what that
language needed that the others did not. Read the `about` of the language nearest the one you are adding before you start.

## The features vocabulary

- `who`: `i`, `you`, `she`, `we`, `you-all`, `they`
- `when`: `now`, `before`, `later`
- `going=yes`: going on (Spanish `estoy hablando`); with `when=before` it is the "was doing" form (`hablaba`)
- `written=yes` with `when=before`: the story past (German `ging`, Dutch `ging`)
- `done=yes`: the finished verb of a pair (Russian `прочитал`), borrowed from the verb's partner
- `command=yes`, with `who`, and optionally `polite=yes` or `not=yes`
- `form`: `infinitive`, `going` (gerund), `done` (participle), `helper` and `partner` (bookkeeping, never imported)

The verb page's table (private repo, `templates/earthfluent/view/display_greatgreatgrandchildof_EarthFluent.com.php`)
has a fixed list of columns keyed by these strings and shows only the columns a verb has. A new feature combination
needs a new line there or it will not be shown.

## What a recipe file can say

| Key | Means |
|---|---|
| `slots` | One per form to keep: `features`, and `tags` (all must be on the dump's form) with optional `without`, `nth` (take the nth match), `shown` (how a table shows it, `"no {}"`), `inside` (what `shown` adds goes inside a split verb), `split` (a two-word form the dump gives whole: first word is the helper) |
| `compound` slot | A two-word form built here: `helper` features, `part` features, optional `verb` (same helper for every verb, `ir`), `join` (`aan het`), `agree` (the part changes with the helper verb: `["-a", "/a"]` replaces the last letter and shows `andato/a`), `alone_for_itself` |
| `partner` slot | Borrow this form from the verb's partner (needs `partner_tags`) |
| `skip_tags`, `skip_prefixes` | Forms of the dump to ignore |
| `all_tables` | Read every table of the entry, not only the first (German, whose perfect and future are in later tables) |
| `helper_tags`, `helper_prefers`, `helper_of`, `helper_default`, `helper_verbs` | Which helper a verb takes: from the dump, or a default with exceptions (Dutch) |
| `reading_kana`, `derive` slots, `follow_redirects`, `suru` | Japanese: keep the kana spelling as each form's reading; make a form from another by its ending (`["ます", "ました"]`); follow a kanji word that only redirects to its kana entry; find a する verb under its noun |
| `built`, `patterns`, `separable_verbs` | A language whose verb never changes: each form is `pattern` around the dictionary word, with `reading` (pinyin) and `sandhi`; the dump is asked only whether it is a verb and for its sound (Chinese) |
| `strip_inner_accents` + `accented_monosyllables`, `strip_marks` | Remove the dump's stress marks (Italian, Russian) |
| `class_letters` | How many final letters sort a verb into a class (Italian 3) |
| `elide` | Little words that lose their vowel (`je` → `j'`) |
| `endings` | Regular endings by tense and class (`"*"` for every verb). The board lights the longest one a form ends in; `""` in a list means having no ending is regular |
| `recipes` | Per job: `strategy`, `description` (`{1}`..`{4}` are the rows), `own_way`, optional `skip`, and four `rows`: `english` template, `features`, optional `endings`, `wrap`, `capital`, `words`, `from`, `mark_part`, `says` |
| `middle`, `splits` | Sentences added when a stem changed, or the verb splits in two |
| `verbs.list` | `[word, base, she-form, past, ing, flags...]`. Flags: `stative` (skipped by recipes with `"skip": "stative"`, no number spent), `no-<job>` (lesson taken down, **its part number stays spent**), `splits`, `finished` and `own-lets` (Russian, Polish: below). A row can also say `mark_form` (light the verb itself) and its `words` can be `{"text", "role"}` (`了` as a particle) |
| `variants` | Per recipe: other rows (and `description`, `strategy`) for some verbs. `if_form` picks verbs that have a form (Hindi's ने past); `if_flag` picks verbs the list flags; `unless_flag` lets one verb out; `"middle": false` drops the "middle of the word changes" sentence (a partner verb is another word) |

**Aspect, Russian and Polish (17 Nov 2026).** A verb flagged `finished` says its before, later and let's with its
partner (нашёл, найду, Давай найдём; znalazłem, znajdę, Znajdźmy!), because the doing verb's own say "used to find" and
"will be finding". Flag only verbs whose partner is the plain English: the partners of eat, live, work, think and the
like mean "ate it up", "lived through", "worked a while". Polish borrows the partner's let's as an internal form
(not imported). A verb also flagged `partner-command` (J-702, 18 Dec 2026) takes its positive commands from the
partner too, through internal slots (Найди!, Найдите!; Znajdź!, Znajdźcie!), because the doing verb's own say keep
doing it. Chosen verb by verb: дать/dać, найти/znaleźć, забыть/zapomnieć, помочь/pomóc. The other finished verbs keep
their own command, which invites someone to go ahead (Бери!, Открывай!, Kupuj!), and every negative stays the doing
verb's (Не находи!). The English needs nothing new: a finished verb's partner is already the plain English.

**Part numbers are positions in `verbs.list`.** Never reorder or delete a verb in a language that is live: append, or
flag it `no-<job>`. Otherwise every later lesson's title and address shifts.

## Running it

The dumps are in `E:\ModelWorkshop\dictionaries\<language>\kaikki.org-dictionary-<Language>.jsonl`. Working files and
logs are in `D:\ef-types-ship\` (scratch disk); the scripts worth keeping are copied to `ship/` beside this file.

```
# 1. the verbs the course teaches (Fumiko's database, read only)
wsl -u root bash ship/verblist2.sh german de      -> D:\ef-types-ship\forms\verbs-german.txt
# 2. forms, then lessons
python make_forms.py german E:\ModelWorkshop\dictionaries --verbs=D:\ef-types-ship\forms\verbs-german.txt
python make_form_lessons.py german
python check_grid.py                               # must say clean for every file
# 3. import files
wsl -u root bash ship/words.sh /mnt/d/ef-types-ship/forms/words-german.tsv german de
python make_forms_import.py german D:\ef-types-ship\forms\words-german.tsv D:\ef-types-ship\forms
python make_grid_import.py D:\ef-types-ship\forms --lessons german
# 4. Fumiko: preview, apply, look at the boards and a verb's table
wsl -u root bash ship/lang_fumiko.sh german de gehen --apply
# 5. prod, only when Ben says to ship: copy the tsv files and words-german.tsv to /mnt/nyc01/ef-types-ship/forms/, then
bash prodlang.sh german de        # guards, previews, applies with --keep-cache, re-renders the changed pages
```

After any generator change, regenerate the languages already done and confirm their files are byte for byte unchanged
(`git status` shows nothing but what you meant). That check caught three mistakes.

### Rules that cost something to learn

- **`import_entries.php --apply` on prod must have `--keep-cache`**, then the changed pages re-rendered one at a time
  with `warm_page_cache.php --domain=earthfluent.com --url=<path> --format=html`. Without it the importer empties all
  ~200,000 cached pages and the host's one core falls over. `prodlang.sh` does this.
- **Never re-import an old `lessons-<language>.tsv` on prod.** A lesson retired with `no-command` would come back.
  Regenerate first; for forms alone use `ship/formsonly.sh`.
- **Fumiko's ids and prod's can differ.** Anything that updates or deletes finds its own rows by SQL on each database
  (`make_lessons_update.py`, `ship/lessons_update_run.sh`). `prodlang.sh` refuses to run if prod's verb entries are not
  the list Fumiko made; when it does, regenerate `words-<language>.tsv` and the forms file and try again.
- **A cached page keeps the stylesheet it was rendered with** (the CSS file name has a hash). A style fix reaches a page
  only when that page is re-rendered.
- **The board finds an `ending` mark as the last place its letters occur** in the row, and any other mark as the first
  whole word after the previous mark. A mark that would land in the wrong place must be left off.
- Write edit scripts to a file and run them. A `\b`, `\25` or `\.` typed through a shell heredoc into Python has
  silently become a control character three times in this work.
- Fumiko is WSL (`wsl -u root -e bash -l <script>`); its MySQL and Apache do not start by themselves after a reboot
  (`service mysql start`, `service apache2 start`). The local site is `https://localhost:8443` with `Host: earthfluent.com`.

## Where each language stands (16 November 2026)

| Language | Recipe | On Fumiko | On prod | Notes |
|---|---|---|---|---|
| Spanish | yes | yes | yes | |
| French | yes | yes | yes | No "going" job (French has no such form) |
| Italian | yes | yes | yes | |
| Portuguese | yes | yes | yes | **Brazilian**, as the course is. Ben wants a separate European course later; do not bend this one |
| German | yes | yes | yes | Seven split verbs (`ankommen`). No "going" job |
| Dutch | yes | yes | yes | Seven split verbs. Helper is `hebben` unless `helper_of` or `helper_of_endings` says |
| Russian | yes | yes | yes | Tables show the partner's forms as "finished" columns. No aspect-pair lessons yet |
| Polish | yes | yes | yes | As Russian; the dump names fewer partners |
| Chinese | yes | yes | yes | `built`: forms are patterns around the verb (`了`, `在`, `会`), with pinyin from the dump. No who-by-when grid: the page lists the forms |
| Japanese | yes | yes | yes | Polite forms; the polite past, negative and asking forms are `derive`d from the masu and て forms. Kana readings beside each form. Kanji verbs redirect to kana entries (`follow_redirects`, put back by `rekanji`); する verbs sit under their noun (`suru`) |
| Korean | yes | yes | yes | Polite 요 forms; later, going on and the asking forms are `derive`d from forms the table gives, marked `internal` so they are not imported. Romanization beside each form (`reading_roman`, `reading_suffix`). The dictionary word is the entry's own (`dictionary_is_word`) |
| Hindi | yes | yes | yes | Live 17 Nov. Six persons; now and going on are `derive`d from the stem (खाता हूँ, खा रहा हूँ, `second_word_helps`); the future is the one-word form (`single_word`); `respell` modernises the dump's खायी and दिये. The 117 verbs that take ने in the past (`ergative`, a hand list) get one past form, `when=before;ne=yes`, and their when lessons use the recipe's `variants` rows (मैंने खाया, उसने खाया). Compounds like बर्बाद करना take their light verb's forms (`light_verbs`, in make_forms_import) |
| Indonesian | yes | yes | yes | Live 17 Nov. `built`, as Chinese: sudah, sedang, akan and tidak in front of the verb. Commands drop meN- (menulis, Tulis!): `roots` takes the dump's 'active of buat' where it gives one, else the meN- sound-rule candidate the dump knows best; `of` corrects a few by hand and `keep` lists the meN- verbs that keep it (Menangislah). `no_reading`: nothing in brackets |

Everything above was shipped to prod on 16 November 2026 (by Opus, from Fable's batch): the wrong-course address fix,
Russian and Polish, the corrected Spanish and French verbs' tables, the German and Dutch split-verb lessons, and the
German and Dutch helper and command corrections. Nothing is waiting.

## Checking the work

- **`check_grid.py`** is rules only: marks must be in their rows, parts unique, strategies from the spine.
- **The lesson check worker** (`E:\AIWorkers\earthfluent_pilot\`, pile `lessons-<code>`) reads each pair by blind
  back-translation. The forms are the dictionary's, so what it finds is English that does not say what the form says.
  It found three real things in Spanish and French (the before of "know" is "found out"; `pedir` is "ask for"; French
  `sortir` takes `être`) and many false alarms where a form is also another word (`camino`, `juego`). The Italian,
  Portuguese, German and Dutch runs (tasks 141 to 144) found three more, all fixed in `d4cb727`; Italian and Portuguese
  were clean. Expect it to flag every Dutch and German spoken past (`zij heeft gezien`) as the wrong tense: it is not.
  The Spanish, French, Chinese, Russian and Polish runs (tasks 97, 98, 147 to 149) were read on 18 Dec 2026 (J-192): 45 of their suspects were already fixed by 17 Nov's regeneration and live; the rest were false alarms (forms that are also nouns, and every Russian description naming быть) except two Chinese kinds, now fixed by recipe: `skill` verbs say later with 的 (我会游泳 alone reads as I can swim), and 教 says please as 请你教 (请教 is asking advice). 的 is not lit, because make_lessons_update.py cannot add a piece to a live row. The positive commands of Find!, Forget!, Give! and Help! now come from the partner (`partner-command`, J-702). Still open, in Russian and Polish: Run! is Бегай!/Biegaj!, run around, where the plain command is Беги!/Biegnij! from the other verb of the pair.
- **The part-of-speech worker** (`E:\AIWorkers\earthfluent_pos\`) found words filed under the wrong lesson type; 2,743
  corrections went live on 15 Nov. Its rule is unreliable for Chinese, Japanese, Korean, Hindi and Indonesian.

## Known gaps, in the order I would take them

1. **The five remaining languages.** Start by reading what each dump holds for a verb, as was done for the others.
2. **Aspect-pair lessons for Russian and Polish.** The when and let's rows of `finished` verbs now use the partner. Still
   missing: lessons that teach the pair itself. They need English for the finished verb, which differs verb by verb
   ("read it through", "set off"): a per-verb field, not a template. The partner's positive commands are done for the
   verbs that need them (`partner-command`), where the plain English already fits.
3. **Only four of eighteen jobs generate lessons** (who, when, going, command). Others that could: saying no, asking a
   question, want-can-must.
4. **Verbs said with a reflexive word** (`se lever`, `jubilarse`, `uczyć się`) are skipped everywhere.
5. **Endings are matched per tense, not per person**, so an irregular form that happens to end in another person's
   regular ending is lit (`foi` lights `i`). Mostly harmless; the lesson usually says the verb goes its own way.
6. **The split-verb lessons leave the ending unlit** wherever the board would put it in the wrong word.
7. **`/nouns-animals-part-1/`**, a bare code with no course, still answers with whichever course comes first. That is
   the reserved-code lookup, not the one fixed here.
