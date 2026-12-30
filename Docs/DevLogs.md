# Development Log

A day-by-day record of what changed in the engine and why, newest first.

Commit messages explain a single change to whoever is reading that diff. This
explains the day to whoever was not there: what was found, what it turned out
to cost, and what was decided. Where a number appears it was measured on the
live installation rather than estimated.

## 2026, December 30

- Every field is Americanized on every save, and nothing can turn it off. Only
  the main text was, and only while a box was ticked, so British spelling got
  onto RevoltLib in titles, quotes, credit lines, tags and captions. The box,
  the importer's column and the six Abstract Globals are gone
  (`AmericanizeEveryField()` in `ChangeRecordsPrepare.php`). It runs before a
  blank Code is generated, so a new address comes from the American title.
- The word list no longer turns one good American word into another. Pairs
  such as Fred and Ferd, Poe and Pe, Brent and Brant came with the first
  import from the old repository on 30 August. They are commented out, each
  with its reason.
- Every PHP file opens with two lines saying that the standard language here is
  Americanized English. The stylesheet and script lists carry them as well, and
  `style.php` and `build_legacy_css.php` skip them.

## 2026, December 27

- A site may cite a book it does not hold. `import_reference_books.php` makes
  the catalog card: an entry under the site's `reference` branch (made on the
  first applied run) with one `Publication` row, never the book's text. A
  citation then names the book by its code, and its source line gives the
  chapter and page. The book has a page of its own, the card and the entries
  it is cited for (`entry-reference-book.php`). Live on RevoltLib with twelve
  books and 192 citations on 80 entries (J-952).
- Saving an entry no longer strips its citations of their source. The Edit
  form's Book select listed only the Reference branch's books, so once a site
  had such a branch, a citation whose source is a text in its own library came
  back from any save, the form's or `modify_entry.php`'s, with no source, and
  the save emptied its verdict. Saving a quote on The Conquest of Bread on int
  hid all eleven of its citations. A source outside the branch is offered by
  its entry id and stays chosen. Found before the ship, by comparing drawn
  pages with live ones (J-952).
- The visitor statistics are named and stamped by the calendar's year. They
  used PHP's `o`, the ISO week's year, which would have filed 1 to 3 January
  2027 under `2026-Jan`, and left the archiver finding nothing to do on those
  days and all through April. The writer, the statistics page and the archiver
  changed together. No file already written is renamed (J-1010).
- A comment is saved with its writer's address. It took `REMOTE_ADDR`, which
  behind nginx is always 127.0.0.1, so the review pages said the same for every
  comment. It now reads the address as the login limits do, from the entry
  nginx itself adds. Comments already saved keep what they have (J-1014).
- A signed-out visitor to any page that needs a login is sent to log in. The
  redirect returned what `header()` returns, nothing, so the handler went on
  looking for a page and stamped 404 on it: "Page not found", on every such
  page of every site, since 404s began to say 404 on 31 August (J-1011).
- A suggestion is saved with its writer's address, read as the login limits
  read it. It was saved with none, though the table has the column and the
  review pages print it. Suggestions already saved stay blank (J-1015).
- `userstatus.php` lists its pages; with no action it came out blank. Its Page
  Statistics offers every site, where the Hostname box had never been given
  the list, and reads the logs from where they are written, a line at a time
  (J-1011).
- The request log names the visitor. It wrote `REMOTE_ADDR`, which behind
  nginx is always 127.0.0.1, so Page Statistics counted one unique a day on
  every site. It now takes the address the same way the human beacon does. The
  lines already written cannot be mended: a day with only those shows a dash
  (J-1013).

## 2026, December 26

- `AcademicReference` holds a historical citation: a `Heading`, a `WriteUp` and
  a `Quote` beside the old note, on `clonefrom` and every site. A citation of
  that kind says how another author discussed a work, in that author's own
  words. The importer takes a source by entry id as well as by a reference
  book's code, since the text that discusses a work is an entry in the site's
  own library, and the Edit form shows the three fields. On a page they are
  "What others have said" (`entry-historical-citations.php`): a heading, the
  write-up and a pull quote with its source line linked to the text. The
  reading page draws it wherever a site has `AcademicReference` switched on; a
  row with no heading is still a reference book's, and
  `entry-academic-references.php`'s (J-952).

- An entry may have any number of historical citations, and its page shows
  eight. Where there are more, a line under them links to `citations.php`, a
  new script that lists them all: one sheet, the same citation markup, a
  heading that links back. Like every script it runs at any entry's address,
  so no site needs anything for it. An entry with none is a 404; one with
  eight or fewer is answered but linked from nowhere and marked
  `noindex, follow`, since its own page already says all of it. Which eight is
  a new field, `AcademicReference.Priority`: 1 shows first, then 2, and rows
  with 0 follow in the order they were saved. It is on `clonefrom` and every
  site, the importer carries it, and the Edit form has a box for it. The page
  used to fold everything past three behind a Show more line, which put all
  21 of *God and the State*'s into its reading page; the fold is gone (J-952).

## 2026, December 24

- A section's head shows five pictures, one large and four small, and its own
  pictures now come first. The site's logo used to take the first small place,
  so every section showed the logo and a fifth picture of its own never
  appeared. The logo fills the last place only when nothing else can (J-65).
- Readers may suggest tags, where a site's globals say `UserTagsEnabled()`
  (off everywhere). They wait in `Suggestion`, a table every site has, and
  nothing public reads them: a tag reaches a page only when an administrator
  adds it, and that goes through the importer, so it is checked and saved as an
  edit is. The site's own spelling wins, so `Anarchism`, `anarchism ` and an
  accented twin are one tag. A reader's daily limit is counted and written
  under a lock: thirty requests at once kept five of five (J-313).
- The war room's page was a 500 whenever any site had a comment or suggestion
  waiting: its template called `html_entities()`, which is no function (J-313).
- A suggested tag is saved with its reader's address, read as the login limits
  read it, and the review page shows it to the administrator (J-1016).

## 2026, December 23

- A box at sign-in, "Trust this device", keeps that browser signed in for 90
  days, on as many browsers as a reader likes. It is off until a site's
  globals say `TrustedDevicesEnabled()`, and needs the new `UserTrustedDevice`
  table first. The browser holds a second cookie in two parts: a selector that
  finds the row, and a validator of which only the SHA-256 is stored. The
  validator is replaced each time it signs a browser in, so an old one turning
  up again is a copy, and that device is signed out. Reader preferences lists
  a reader's devices, each with its own button, and one to sign out
  everywhere. A password changed by any tool ends every trusted device, since
  each row keeps a hash of the password it was trusted under (J-244).
- Signing out after fifteen idle minutes now ends the session in the database.
  `ReAuthenticate()` had just given it a new token, and
  `Logout_ResetDatabase()` cleared the old one, which no row held any more, so
  the new one stayed good for 160 hours. For the same reason the first form
  sent from Reader preferences after an idle spell was refused with "Reload
  your preferences"; its forms now carry the new token (J-244).
- Deleting an entry now clears it from the caches. The deletes write their own
  SQL and never told the row cache, so the entry's cached path went on
  answering at its old address. A changed username had the same fault from the
  other side: accounts stopped being content on 8 December, to keep a sign-up
  from flushing the page cache, and the row cache stopped hearing of them too.

  Two requests that missed one record together each added it to the same cache
  file, and two JSON arrays end to end can't be read. int held 4,322 such
  files, each a miss for good; the file is now written once, by whoever makes
  it, and one that can't be read is cleared. The cache of child counts is gone:
  nothing could ever read it, and it was over a quarter of the files. A count
  takes 0.23 ms where it took 0.5 to 1.1.

  A refused query now says which query it was, and an update with no condition
  is refused before it can touch every row (J-717).

## 2026, December 22

- `check_titles.php` lists entries whose title, list title or code looks wrong,
  with nine checks from Ben's notes. It found something nobody was looking for:
  an old character set conversion took the accented letters out of 83 of
  RevoltSource's titles, subtitles and list titles, and 9 of RevoltLib's. Some
  became "?" and some took the rest of the name with them, so Magón is
  "Ricardo Flores Mag" on both sites. The codes were made before the loss, or
  by hand, and still spell most of them (J-261).
- A plain address inside a link is no longer linked a second time.
  `HyperlinkizeText()` knew when it was inside a tag, but not when it was
  between `<a href>` and `</a>`, so a link whose words were an address got
  another link nested in it, and the reader followed the inner one. On
  CopyleftLicense that was 95 links on 55 pages, several of them dead
  addresses J-549 had pointed at archive.org copies to no effect. An address
  in a bare `<a>`, with no href, is still linked. The same loop also skipped
  the character that ended an address, so a tag straight after one wasn't
  seen as a tag, and an address in its attributes could be linked (J-854).
- The home page's "Recently catalogued" list linked every entry as
  `feminism/a-dolls-house/act-3//act-3/`: the entry's code twice, and
  relative. An entry's parents already end with the entry, and the loop
  collecting their codes ran one past the end. It now links the entry's own
  address, absolute. Found by J-165's crawl of int, whose findings on the
  sitemaps and styling are in `SitemapAndStyleAudit.md`.
- The user page (`users.php`) no longer answers 500 for a user who liked an
  entry with no tags: the tag counts called `count()` on the missing list.
  One site's user #59 hit it. A named user reached by id is shown by name
  rather than "User #7", and the three user pages have titles of their own
  ("<name> : User Page", "Comments by ...", "Likes by ...") instead of
  the site's. The page lists likes only, since dislikes aren't public and the
  list labelled every row "Liked On". Empty browse pages say so kindly rather
  than "Browsing : 1 to 0 of 0"; the entries' pictures carry alt text and a
  mouseover; liked entries get a small upvote mark; and a liked book with no
  text of its own shows an excerpt from a chapter that has text, and names it.
  Two per-site switches, both off by default, in
  `etc/ggcms/clonefrom/scripts/users.php`: an Activity panel (first and last
  dates, comments and likes counted by section) and hiding empty panels behind
  a "No comments yet - view anyway" line (J-255).
- `check_schema.php --check=indexes` compares every site's indexes with
  `clonefrom`'s: missing, different, there twice, or unknown. Every site has
  search's index on `TextBody.Text`, which was the old note; eight sites are
  short of an index or carry one twice. A misspelt check, or a database that
  isn't there, is now refused instead of passing (J-270).
- `check_install.php` looks at every site's own content and log folders, and
  `--site=` prints the commands that fix one site's (J-270).
- `simulate_error.php` breaks a page eleven ways on purpose and says whether
  the reader's page, the status and the error queue came out right. It
  writes nothing unless told to, and refuses on production unless the site is
  named twice (J-270).
- The live host no longer displays PHP's own errors. No site says
  `isProductionSite()`, so the engine switched the display on everywhere, and
  a page out of memory showed "Fatal error" with a file's path and answered
  200. The simulator found it (J-270).
- EarthFluent keeps the learner's place in each language on their own
  device: the last lesson opened, moved on to the next once its quiz is
  finished. The front page and each language's page offer "Carry on where
  you left off" with a button to clear it, and follow the place when another
  tab moves it on; the cached pages stay the same for everyone (J-274).
- A new site's founding admin is asked for by name. `install_domain.php` used
  to import whatever account `clonefrom.sql` held, so every site began with
  the same admin. The template now carries no account, and regenerating it
  leaves the accounts out. The installer offers the default in
  `/etc/ggcms/install_defaults.php`, which isn't in this repository, holds the
  name to the username rules, and takes the password unseen or from the
  environment (J-369).
- EarthFluent's lesson quiz now offers the questions missed on the first try
  once more at its end, and says how many were right first time and how many
  the replay fixed; nothing is saved (J-633). Its logic is the first of
  GGCMS's JavaScript with tests, run by `node --test`.
- EarthFluent lessons show the learner's streak and weekly goal above the
  quiz, kept on their own device per language; one missed day in seven is a
  rest day (J-634).
- An entry can recommend others to read next. A recommendation is an
  `Association` row of Type `Recommendation`: `ChosenEntryid` is what to read
  and `SubType` its place in the list, 1 first. No new table. A "Read next"
  block (`read-next.php`) shows up to three at the end of a text: at the foot
  of a text on one page, after a work's chapters, and on its last chapter,
  which shows its own or else the work's. Other chapters show none, and with
  nothing to recommend nothing is printed. A card says "by" only for a person
  credited as the author, or as the artist where there is no author, never
  an editor or a translator. No site has any yet (J-46).
- Every reader of `Association` now says which rows it wants. All of them took
  whatever an entry had, and the first for its author, so a recommendation
  would have been shown as one. `AssociationTypes` has the rule: a credit is
  every type but `Recommendation`, rather than only `Role`, because
  RevoltSource's 4,106 `Writing` rows and a few with a blank type are shown
  today. The ORM divides them, so `association` is credits everywhere and
  `recommendation` is there when there are some. 31 pages of five sites came
  out byte for byte the same (J-46).
- The form and the importer refuse a recommendation of the entry itself, or of
  an id that isn't an entry on the site. An import's preview still lets one
  name an entry the same file is about to make (J-46).
- Lists lost their authors once they were cached. `GetRecordsAndChildren()`
  got back one entry of however many it asked for, as soon as all of them were
  in the row cache, because `ReadCache()` keyed rows by an `id` that
  `ggcms_EntryRecords` calls `Entry_1_id`. All of them are read now (J-46).
- A changed or deleted association is filed in `RecordChange`, as other child
  records are. The comparison was with the rows just posted, so it never found
  a difference, and the importer's check for strays had the same fault
  (J-46).

## 2026, December 21

- `add_code_reservations.php` adds `EntryCodeReservation` rows from a file, so
  an old address that never passed through the belt leads to its entry (J-249).
  Of RevoltLib's 3,106 no-referrer 404s in J-249's week, most were old codes
  that already had reservations but couldn't be found until J-554 looked up the
  decoded path; those work now. Of the 303 still 404 on int, 53 were placed by
  walking each old path piece by piece under the entry the pieces before it led
  to, plus four busy ones matched by title by hand. The rest are scanners,
  chapters that no longer exist under their book, and paths crawlers glued
  onto unrelated pages.
- The importer's blank guard now protects a new child record. A row adding a
  Description with `CurrentBlank_Description_Description` set was added
  beside a description already there, because a new record's guards were
  never read; such a row is now skipped when the entry has a record of that
  kind with the field filled. Found preparing October's 4,853 RevoltLib
  descriptions for the warm, where a dry run would have given entry 105 a
  second one (J-829).
- A second guarded Description in the same entry's rows, or one beside a row
  filling that entry's blank description, is now an error for the whole
  entry rather than two descriptions, whichever row carries the guard and
  whichever comes first (J-829, Lola's retests).

## 2026, December 19

- Every value now reaches its query bound, or cast to an integer on the line
  that builds the SQL where MySQL or the builder can't take a placeholder:
  the LIMITs in `GetRecords()`, the paged ORM queries, search, news, the
  users pages, the war room and the dictionary; the entry ids in joins and
  `RAW` lists across the random-records functions, search, transfer and
  `dbstatus.php`; and `GetRecordsChildren()`'s row range, now bound.
  `DeleteOtherRecords()` binds its extra condition instead of taking a WHERE
  fragment, and `dbstatus.php`'s Entry misspelling search binds its pattern.
  Pages read as before (J-420).
- Undoing a vote no longer deletes it. The row stays with `Active` at 0, and
  voting again sets it back, so a vote's first date survives every change of
  mind; every count and list reads active votes only. Voting with a password
  account was proved on int, which settles Ben's old note that voting was
  broken for anyone but Google: that was the downvote fault fixed in
  September (J-254).
- Google sign-in can no longer make two accounts for one address. RevoltLib
  had two such pairs, each made in the same second by a double sign-in.
  `User` now has a unique key on the address, the second insert is refused,
  and that request signs in as the account the first just made. The new
  `check_user_accounts.php` finds duplicate and broken accounts on any site
  and merges a pair (J-254).
- Search remembers what readers look for, without remembering readers. Each
  search that finds something adds one to its term in a new `SearchTerm`
  table, by the day only; a reload or the next page carries `counted=1` and
  is not counted twice. A nightly script turns the popular terms into a
  static file the search boxes fetch once, on first focus, so suggestions
  cost PHP nothing. Results show how well each matched, as a percentage of
  the best result. A reader's own recent searches stay in their browser and
  can be forgotten with one click. The empty search page offers the site's
  sections as starting searches. On int, fifty recordings took 178 ms
  together, under 4 ms each.
- A language filter is built but shown nowhere yet. RevoltLib's texts are
  15,078 English, two Turkish and one Polish, so no site is multilingual
  enough to need it.
- Users can no longer submit links or email addresses on `.xyz` domains. A
  comment, a suggestion (its URL or its explanation) or a new Google sign-up
  that names one is refused with a message saying why, and the text stays
  in the box. The list is `BlockedTopLevelDomains()` in each site's globals,
  `['xyz']` in `clonefrom.php`, and a site whose globals don't say gets
  `['xyz']` too. Admins' own edits in `modify.php` aren't checked, existing
  accounts on `.xyz` still sign in, nothing already saved is changed, and
  links in from `.xyz` sites are fine (J-283).
- Three read-only source checks (J-295). `check_drift.php` compares a host
  with git: what differs, what's missing, what's extra, and uncommitted
  changes in the checkouts deploy.sh pulls. `find_test_files.php` names test
  and scratch files left among the code, and found one in the engine,
  `dbstatus/Working Copy of GetMySQLDatabases.php`. `list_credits.php`
  lists the open-source code shipped, with versions and licences. It shows
  jQuery 2.1.4 from 2015 and the unused Guzzle 3.9.3 still shipping.
- Every table moves to utf8mb4 (J-444). The tables were still utf8mb3, and a
  few old ones latin1, so an emoji or a rare CJK character typed into a site
  was quietly saved as something else: on int, every site turned an emoji in
  an entry's title into a different character, without an error. The schema
  file and the two tools that create tables now make utf8mb4 tables, and the
  board's patch converts the live databases table by table.
- Converting is slow where a table carries a full-text index: kept, the index
  is updated row by row, and RevoltLib's TextBody ran more than 38 minutes on
  int without finishing. Dropped, converted and added back, it took 8 minutes
  and 5.5.
- InternalServerIssueOld is dropped on every site instead of converted: the
  archive ConvertISEandISITables left behind, which nothing reads.
  RevoltLib's was 1.8 GB and took 21.5 minutes of the conversion on int.
- The workarounds for utf8mb3 stay until production is converted: DBAccess's
  held collation error, ORM's guard on Entry.Code and LogRedaction's
  replacement character.
- Entry codes are plain ASCII. The code generator sends each piece through
  ICU (NFKC, Russian-Latin/BGN, Any-Latin, Latin-ASCII) and keeps only
  `[a-z0-9-]`, so Greek, Cyrillic, Hebrew, Hangul and Devanagari titles get
  readable codes, and a Han or kana word beside a Latin form of the same name
  is dropped rather than read as Mandarin.  Ōsugi Sakae's code had become
  `??`, which starts a query string, so his page was never reachable (J-554).
- A reserved code is found by its decoded path as well as as sent.  The
  reservation holds `støen`; the request sends `st%C3%B8en`, so old paths with
  any letter outside ASCII answered 404 (J-554).
- A Latin letter inside Japanese text no longer empties its code.
  `Tシャツを買いたい` and `CDを聞く` lost every word to the rule that drops
  Han beside a Latin form, and the save died at "NO CODE!"; they now read as
  `t-shatsu-wo-kaitai` and `cd-wo-kiku`.  A Han word alone beside Latin
  words, or a Latin form in brackets, still wins (J-554).
- Chosen passwords can now be screened against Have I Been Pwned's breach data
  (`BreachedPasswords`), sending only the first five characters of the
  password's SHA-1. A new per-site global, `CompromisedPasswordPolicy()`, says
  `off`, `warn` or `prevent`, and is `prevent` everywhere. An outage lets the
  password through and logs it. Nothing calls it yet: GGCMS has no page where a
  user sets or changes a password, so the pages J-294 adds will (J-689).
- Accounts without a username work properly. Google sign-in gives none,
  and that's 87 of RevoltLib's 95 accounts. The user panel's "public
  profile" link put the email address in the URL and found no one; it and
  the other links to a user's page now go by id when there's no name. Such
  a user can pick a username on the preferences page, not only in the box
  on a first comment. Usernames may no longer hold quotes or brackets. A
  password starting or ending with a space can now sign in, since it's no
  longer trimmed. The login page says when JavaScript is off, since the
  Google button needs it (J-294).
- `show_common_404s.php` lists the 404s people hit, with scanners taken out
  (J-249). A week of production's logs had 139,681 404s on our sites; 89,000
  were scanners, bots and probes, and of the rest almost none came from other
  sites' links: 31 addresses, 35 hits. So AI-written suggestions for old
  inbound links weren't built. What's left is broken links on our own pages
  (5,311 addresses), and RevoltLib addresses in an old URL style,
  `/anarchism/notes-[feb-1887]/view.php`, whose entries still exist under new
  codes. Those visitors come round the clock as generic desktop Chrome, one
  hit each: crawlers re-checking old links more than readers.

## 2026, December 18

- Pages whose address holds an apostrophe, an exclamation mark or a letter
  outside A–Z can be cached. `SafePath()` refused any `%` and any such
  character, so EarthFluent's phrase pages (`i-don't-like-it`, `terrific!`)
  and names such as `støen`, 3,519 pages on the two busiest sites, rendered
  against the database on every visit. The path is now decoded once and then
  checked, because nginx's `$uri` is decoded and the file has to carry its
  name; `%2e%2e%2f` is refused as the `../` it becomes. Letters in any script,
  `'` and `!` are allowed, a segment is capped at 200 bytes, and Cloudflare's
  purge re-encodes the letters the way browsers send them (J-553).

- jQuery UI's icons appear: the close buttons, datepicker arrows, resize
  handles and checkbox marks. `css/jquery-ui.min.css` asked for six sprites
  in `css/images/` that were never added, and every request 404ed (J-699).

- A book's EPUB is cached. It is built once, from every chapter, then
  served by nginx without PHP until the site's cache flushes: on 11 Dec a
  crawl asked RevoltLib for 5,924 EPUBs in 35 minutes and held the database
  at 100%. No `.gz` is written for a zip. `?forceregen=1`, the most expensive
  request the engine has, is ignored unless an administrator asks, in EPUB,
  PDF, DAISY, RTF and SGML. And `mimetype` is now the EPUB's first entry,
  stored, as the container format requires; it was last (J-558).
- The warm now catches slow queries and queries that read a whole
  table, before production runs them. While it renders, every query is
  timed, and each SELECT shape is explained once per page. One over 200 ms
  is a SlowQuery issue, a full read of a table over 1,000 rows an
  UnindexedQuery, one ticket per shape with literals as ?, and the warm
  ends by listing them worst first. Off outside the warm, where it costs
  one boolean check a query. A first 2,000-page RevoltLib warm found
  four unindexed shapes, the worst a tag query reading all 85,318 rows
  of Tag. Most slow hits were queries that take 0.15 ms alone but about
  200 ms with sixteen renders competing, so the slow list measures the
  warm's own contention as much as the query (J-492).

- Stylesheet builds are no longer deleted. The builder removed a build a
  month after it stopped being current, which is too soon for a page that
  stays cached for months. And a warm lays pages rendered on int, naming
  int's builds, over production's cache, so pages shipped in December named
  eighteen builds production never had: thirteen sites served some pages
  unstyled, WordWeight about 99% of them. Now only an interrupted build's
  `.partial` is removed, and the ship scripts carry the builds a warm's
  pages name (J-692).

- A script page's OPDS feed no longer sends e-book apps to addresses
  that don't exist. `/privacy.opds` linked `/privacy.opdsview.pdf` and
  fifteen like it, because a script page's address was treated like an
  entry's folder: SortWords logged 248 of those 404s this month. A script
  page's feed now links only the page itself. Its PDF, RTF and EPUB
  renders don't work, so a download link would only have traded the 404
  for a broken file. Entry feeds are unchanged (J-698).

## 2026, December 14

- A person's own page leads a search for their surname. The search word
  is the title's first or last word, however long the name, and the page
  sits in a directory whose published children are mostly two-word titles.
  On RevoltLib that puts Mikhail Bakunin, Peter Kropotkin, Emma Goldman
  and Voltairine De Cleyre first. A search with fewer
  than ten hits, none of them using a search word in the title, also
  offers the closest titles, so "Kroptkin" offers Kropotkin beside the
  four texts that contain the misspelling.

## 2026, December 6

- Site search reads titles and subtitles as well as text. A title match
  counts eighty times the strongest text-body match, and a title that is
  the whole search leads. The count is entries.
  The excerpt is escaped before the matched words are wrapped in `<mark>`.
  A search with no match tries each word as optional, then titles within a
  Levenshtein distance of two, then the site's sections. Results stop at
  `Search_MaxPages()`, 1000 unless a site sets its own. The page asks not to
  be indexed, and `robots.txt` disallows `/search.php`.

- New installs take a FULLTEXT index on `Entry(Title, Subtitle)` from
  `clonefrom.sql`. Databases that already exist take it from J-319's patch,
  which adds the index only when Entry exists and `information_schema.STATISTICS`
  does not already have a FULLTEXT index on those two columns. A site with no
  Entry table is left alone. Teaching `clonefrom_push.php` to add a missing
  index is a separate follow-up.

## 2026, December 4

- The hand-built attributes now go through `ggattr()` or `ggurl()`.
  `check_attribute_escaping.php` fails when a new one does not. Quote hovers
  pass the written marks through, and the header escapes them once.

## 2026, December 1

- Attribute values from data now have one escaper, `ggattr()`, and URLs built
  from them have `ggurl()`. The old copies in the text tool and the importer
  call it. A scan the same day found 627 attributes still built by hand across
  152 files; those call sites were escaped on 4 December.

## 2026, November 25

- Every site now has an ads.txt, made by `ads.php` the way `robots.php` makes
  robots.txt, with `/ads.php` and `/ads.xml` beside it. It lists who may sell
  the site's ad space, from `AdSellers()` in abstract globals: Google AdSense
  for EarthFluent, and the IAB's placeholder line everywhere else, which says
  the site sells no ads. EarthFluent's AdSense account had gone dormant, so it
  served no ads; Ben is reactivating it, and AdSense marks a site without
  ads.txt as earnings at risk.

- EarthFluent's privacy policy names Google AdSense among those who process
  data, saying Google uses cookies to show ads and how to turn personalised
  ads off, as AdSense's rules require. Sites that sell no ads don't show the
  line.

- Seventeen of the nineteen HTTPS certificates were six days from expiring,
  and are renewed to 23 February 2027. They had been issued through Apache,
  and certbot renews a certificate the way it was issued, so twice a day it
  looked for Apache on port 80, where nginx has listened since September.
  Every attempt since mid-November failed, nothing said so, and each one
  restarted Apache seventeen times in a minute, which was the slow spell
  visitors hit at 05:35 and 20:05 UTC on the 24th. Every certificate now
  renews from /var/www/html, where nginx already answers the challenge for
  every site, and a renewal hook reloads nginx so the new certificate is
  served.
- check_certificates.php reports each certificate's expiry and renewal
  method, and proves the challenge folder answers by fetching a probe file
  from nginx for every name, the way Let's Encrypt will. With --repair it
  moves an old-style certificate to the webroot, keeps the old renewal file,
  proves the change with a staging dry run (putting the old file back if
  that fails), and renews at once inside 30 days. It runs daily from cron,
  and mail goes out only when a certificate is inside ten days.
- The slow spell between 20:30 and 21:30 UTC on the 24th, which tripped
  DigitalOcean's database CPU alert, was the managed database's own backup.
  It held MySQL's backup lock for 51 minutes, where on every other day it took
  under a second, and renders across every site slowed to 20 to 50 seconds at
  its start and end. Traffic was flat throughout.

## 2026, November 24

- The save belt keeps intermediate debug copies only when enabled. Fumiko's
  local sync creates a machine-wide marker for the browser and CLI. Earlier
  database values still reach record history, ID matching and image saves.
- Add a shared online courses directory. Its root URL can use the normal
  anonymous page cache. Tenants load the same directory from shared config.

## 2026, November 17

- EarthFluent's quizzes are cached. They were three renders in four on
  EarthFluent: 23,315 between 13:52 and 17:02 UTC, from crawlers, at 40 to
  60 seconds each with the host near load 30. A quiz could not be cached
  because the page shuffled it on every render, so the shuffle moved into
  language-lesson-and-quiz.js (short answer lists once, the questions on
  every Start), and a quiz now caches beside its lesson as
  view.php__quizmode=1&previousquizzes=3.html. Only that one query shape is
  cached, and only at view.php. Quizzes that miss share twelve renders a
  minute, and self-referred permalinks (?id=N sent from ?id=N) are refused.
  The cache warmer can now render a path with a query string.

- Russian and Polish verb lessons now say a finished thing with the verb's
  partner. The overnight lesson checks flagged "I found" as я находил and
  "Let's find!" as Давай находить: the doing verb's own forms, which say
  "used to find" and nothing a Russian says. 25 Russian and 20 Polish verbs
  are flagged `finished` and use the partner for before, later and let's
  (нашёл, найду, Давай найдём; znalazłem, znajdę, Znajdźmy!). Only verbs
  whose partner is the plain English: есть's partner съесть is "ate it up",
  жить's прожить "lived through", so those keep their own. 47 Russian and
  38 Polish lessons change; no part numbers move.
- The importer's child-record deletes did nothing on a type the site's
  Edit form hides. The 10 November safeguard in Remove skips such types so an
  Update cannot wipe what nobody saw, and EarthFluent's form has no
  WordPiece, so a WordPiece delete was reported as "Deleted" and the row
  kept. A type the import file deletes by id now counts as on the form for
  that ride only.

## 2026, November 16

- PronounceThat now pronounces through Google rather than the browser. The
  browser's speechSynthesis has only the voices that browser ships, so one
  word sounded different in Chrome and in Brave. pronounce.json sends the
  text to Google's Text-to-Speech, with Google's Translation detecting the
  language first when the visitor leaves the dropdown on Detect, and hands
  the MP3 back as base64. Nothing is stored. The dropdown is English and
  EarthFluent's thirteen languages, so the same list can later serve
  EarthFluent's lessons. It is off on every site but PronounceThat, and each
  site that turns it on gets 15,000 characters a day and 500 per request.
  Google bills by the character and the text comes from anyone, so past the
  daily allowance nothing is sent. The key is `ggcms.google_speech_key` in
  php.ini, beside the Cloudflare token.

- EarthFluent's Play buttons now use the same voice. listen-to-audio-phrase.js
  is shared with WordWeight, AnarchistCode and a few default pages, so it asks
  Google only on a page that also loads pronounce-with-google.js, which only
  EarthFluent does. Everywhere else it reads with the browser as before. Any
  failure (the day's allowance spent, Google down, a refused autoplay) falls
  back to the browser's voice, so a lesson never goes quiet, and EarthFluent's
  allowance is 30,000 characters a day. Spanish is Latin American (es-US) on
  both sites, as EarthFluent's browser voices were.

- The English misspelling list gained 442 slips from the AI Workers'
  RevoltLib misspelling harvest: every word in the site's texts that no
  dictionary knew, seen in two or more texts, judged in its sentence by a
  local model and then read again by Claude. The model was poor at the top
  of the list. Of its fifteen most common "typos" only socalled was one; the
  rest were halves of phrases (versa, hoc), period spellings (anigh, wotted,
  intreated, chuse), real words it didn't know (rulership, counterposed,
  leftwing) and accent-only "fixes" (naivete, cortege). Of 2,048
  candidates, 899 were words some dictionary knows, 225 were under five
  letters and 26 were another language's. Of the 891 left, Claude kept 442.
  The largest family is OCR reading tl as d (litde, direcdy, apparendy), then
  lost spaces (ofsociety, thesame, itwas) and first letters lost to a drop
  capital (ithout, olitical). Left out: period spellings (superiour, befel,
  cloathed), dialect (skool, araynd, bwother), deliberate coinages
  (provotariat, amerikkanism), halves of words split at an apostrophe (doesn,
  wouldn) and slips with two readings (narchy: anarchy or monarchy; ungry:
  hungry or angry).

## 2026, November 14

- `show_child_record_coverage.php` asks "who needs workers?" of every site.
  For each child table it counts the entries that hold one against the
  entries that could, and puts the table in one of five states: used,
  underused, unused (on and empty), off, and unusual (off with rows, which
  can be deliberate). `--fields` does the same for columns, `--gaps` keeps
  only what a model could fill, most missing first. On Fumiko's copy of
  RevoltLib, 15,092 texts and authors: 15,002 have no Description, 14,343
  no Tag, 13,175 no Image, 12,970 no EventDate and 10,544 no Subtitle, and
  2,934 of the 2,942 images have no description.

- ChildRecordStats, the table kept to show how much a site holds, is stale on
  every local copy: AutonomyBooks has stats for 5 of its 232 entries,
  EarthFluent is missing 2,049 and RevoltLib 105. `--summary` reports it.

- `check_schema.php` reads the switches through a new `ChildTypeSwitches`
  trait shared with the coverage tool, so the layering of clonefrom's file
  under a site's override exists once. Its output is unchanged.

## 2026, November 13

- EarthFluent's lessons moved under lesson types on prod, by the table swap the
  rehearsal proved: 14,498 lessons beneath 130 types, and 89,188 reservations
  so every old lesson and word address still lands. The rehearsal earned its
  hour. With thirteen courses sharing every lesson code, an old address was
  answered by the first course that held the bare code, so
  `/dutch/nouns-objects-part-89/` served the Chinese lesson; the reserved
  lookup now asks for the whole path before the bare code.

- Two child tables for grammar lessons, `WordPiece` and `WordForm`. A lesson
  that teaches how a language does a job -- saying no, asking a question,
  saying who is doing it -- has to show the one piece of each row that does
  it. `WordPiece` holds those pieces in order, each with its role (ending,
  helper word, particle, word order, tone, nothing). `WordForm` holds what a
  translation is a form of, what the form says, and the row it was built
  from. Both hang off the word's entry, are off for every site in clonefrom,
  and are on for EarthFluent. They run through modify.php's pipeline as
  Publication does but have no form on the page yet: the importer is the
  only writer.

- An import may name an entry it is about to make where a field wants that
  entry's id: `identifier:<name>` in a column ending `Entryid`. A row built
  from the row above it cannot know that row's id until the import runs.

- The lesson board, `lesson-board.js`: a lesson's rows written up one at a
  time with the working piece marked, stepped by the reader and never played.
  It reads markup the template prints, so with scripts off the rows are a
  plain list. On Fumiko, 54 lessons for Spanish, Chinese and Japanese import
  from `Development/EarthFluentLessonTypes/grid-<language>.json` and draw
  their boards from the two tables. Adding the two tables meant naming them
  in 21 files across both repositories, most of it by rote.

- `add_child_table.php` does the rote part, at Ben's asking the same day:
  one command names a new child table in all twenty-three files, copying how
  Publication is named, and prints the SQL and the push that follow. Run on
  copies of both repositories from before the two tables went in, it made the
  same change the hand did, apart from blank lines it indents as the files do
  and the hand had not, and three field-to-table cases in the ORM that only an
  Edit form reads and it leaves for whoever writes one. It previews unless told to apply, writes all the
  files or none, and stops with the file named when one has changed shape.

## 2026, November 11

- Every login-required script answered 500 to a logged-out request in any
  format but HTML -- `modify.json`, `user-panel.json`, `chapterify.json`, and
  the importer's own `importer.json`. Found checking prod after the importer's
  deploy. Security sends a stranger to the login page through the format's
  redirect object, and only HTML builds one, so the rest called
  `RedirectToLogin()` on nothing. Now a format without one lets the content
  stage decline, and the request chain sends `/modify.json` on to
  `/modify.php`, where the login is handled as it always was.

- EarthFluent's Japanese and Chinese corrections are live: 714 Japanese rows
  and 390 Chinese, the first pass of either language. The local models'
  suspects were read one by one, and every batch fault widened to the rows
  they had passed. Japanese had values copied down whole lessons --
  B-ムービー over every sport, マックラーカー (muckraker) over 38 Politics
  words from king to soldier -- and katakana where Japanese has its own word,
  some of it false friends: テンション is excitement, not tension, ビル a
  building, not a bill, and フォーク a fork, not folk. Chinese had the row
  above's English glued on (enterarrive), Baghdad filed as Hong Kong's
  neighbour, and 看 (to look) standing for a wristwatch. Both Numbers lessons
  now write every number one way; Chinese had 两千三, which is 2300, for 2003.

- The find-and-replace that made Germany "Japanesey" had reached the
  Ethnicities lessons too. Comparing every course's English titles slot by
  slot found each course's own language written over other nationalities in
  ten courses, and in every course but Spanish over Spanish itself, in the
  slot that follows Colombia as Spain does in Countries. Italian taught
  "Italian" twice. 35 rows have their English title, translation and address
  back, the old address kept so links still resolve.

- These were the first rows to ship through `import_entries.php`: one file
  of 1,139 guarded rows, so every old value is in RecordChange and every
  renamed code reserved, the way an edit through the site would leave them.
  The first run on Fumiko refused 1,067 of them, because RecordChange was
  latin1 on six sites and could not hold 日本語 -- the importer's new
  all-or-nothing backups doing their job. RecordChange is now utf8mb4 on
  every site's database and in `clonefrom`; RevoltLib's 24,127 backups
  converted in 66 seconds, and none of the latin1 tables had already lost a
  value to question marks. Applied on Fumiko over that evening's prod dump,
  warmed (72,376 pages, no leaks, no errors) and swapped in under the
  checksum guard with the pages.

- An update refused at its backups still left some behind. Shipping
  EarthFluent's Japanese corrections on Fumiko, an entry whose title, code and
  translation all changed had its Entry backups and its old code's
  reservations written, then the translation's backup failed -- RecordChange
  is latin1 on six sites and could not hold 日本語 -- and the entry itself was
  never changed: 35 stray backups and 70 reservations for paths entries still
  held. Now a verb works out every backup it needs first and writes them all
  or none, taking back what it wrote if one fails; and the old code is
  reserved only after the entry is saved under its new one, which is the only
  time it means anything. Converting RecordChange to UTF-8 on every site is
  being done separately.

- Deleted records lost their backups. `DetectChangedRecords()` kept a
  deletion under the record's id and a change by appending, and
  `BackupOldRecord()` counted from 0, so a deleted record was found and never
  filed -- nor any change to the same table after it: an edit that removed one
  tag and renamed another kept neither. Had a deletion been reached, its
  `OldValue` would have been NULL in a NOT NULL column. Deleting a whole entry
  filed nothing at all. Now a deleted record is filed whole, one RecordChange
  row with `RecordField` `*` and every column as JSON; a removed row that comes
  back blank under its old id, which is how the Update path usually removes
  one, counts as deleted; deleting an entry files the entry, every child
  record, its assignment and the associations other entries made to it
  before anything goes; and a backup that cannot be written stops the update
  or delete rather than letting it run unrecorded. Proved on Fumiko by
  deleting Javanese and the Spanish *panyabí*: four `*` rows, every column.

- Spell Check Immune landed on the wrong text. The text-body switches were
  checkboxes, which post nothing when clear, and the Prepare stage reads them
  by position, so with two texts and only the second ticked, the first became
  immune and the second did not; the other three switches slipped the same
  way. They are No/Yes selects now, which always post, on every text body --
  including the hidden row Add Text copies, which had none.

- `importer.php`: new entries, changes and deletions from a file -- tab-delimited,
  comma-separated, JSON, JSON lines, Excel, or a zip carrying one of those and
  its images -- with a report of exactly what each row did. Ben's design, first
  built for Confex in Perl. Headers are `Table_Field`, every column optional; an
  id changes a record, a `Delete` of Y deletes one, `Entry_Identifier` gathers
  rows into one entry and lets other rows file beneath it, and `Image_FileName`
  finds a picture in the zip. The page is the manual, with a table picker that
  asks `importer.json` for the table's columns and shows them as a header line
  to copy. `import_entries.php` drives the same page from a shell and prints the
  report, exiting 1 when it holds an error.

- The reason it exists: `RecordChange` had nothing for EarthFluent, because its
  courses were pasted in by a macro that went around `modify.php`, and only
  `modify.php` backs up what it replaces. So the importer goes through
  `modify.php`'s own code rather than beside it. That code -- read, cleanse,
  validate, prepare, back up, save, format, remove, for every field of every
  table -- is now a belt of traits in `traits/scripts/ChangeRecords/`, one stage
  a file, run by `SaveEntry()`, `UpdateEntry()` and
  `DeleteEntryWithChildRecords()`. `modify.php` went from 4,439 lines to 653
  and wraps those three verbs in the HTML it reports with; the importer wraps
  them in a report row. The move was checked line for line, every
  `SetRecordFromQuery_*()` definition swapped for the shared table was proved
  equal to the literal it replaced, and the rendering bug-hunt fixtures that
  lift methods out of `modify.php` by source now read the belt too.

- An import's update reads the entry as the Edit form does, lays the file's
  changes over it, and rides the belt once stopped at Prepare. If any table the
  file did not name would change, the entry is refused rather than damaged.
  Tried on Fumiko's EarthFluent with nine rows -- four new entries (a missing
  lesson and two words filed beneath it by identifier), a twin skipped, a
  guarded translation fix, a delete, a malformed id -- then applied and checked:
  the translation fix wrote RecordChange row 1, `javanés` filed as the old
  value of EntryTranslation 40314, the first change history EarthFluent has
  had. A second run skipped everything already made. Fumiko's database and its
  row cache were put back afterwards.

## 2026, November 10

- Entries can cite published books. `AcademicReference` is a new child table:
  the book (`ReferenceEntryid`, an entry under the site's Reference branch),
  where in it (`Headword`, `VolumeNumber` and `VolumeTitle`, `ChapterNumber`
  and `ChapterTitle`, `Page`), a `Verdict` of supports, conflicts or mentions,
  and a `Note`. `Publication` is its companion, one per book: authors, editors,
  translators, publisher, edition, year and ISBN as plain text, so the people
  are written as the book credits them. Both run through the whole of
  `modify.php`'s pipeline like Price, add and remove like Tags, and are off
  for every site but EarthFluent. A word's page lists its supporting books in
  a closed References block above the share links (`module_entryacademic
  references`); a book that disagrees is kept for review and never shown as
  proof, and the book's own text is never printed. The Reference branch sorts
  last with a plain `zzzz` sort key. Built for Ben's plan to prove every
  EarthFluent translation from the 24 dictionaries the reference worker reads.

- An Update through `modify.php` on EarthFluent deleted the word's
  translation. EarthFluent switches `EntryTranslation` on, so its rows are
  read, but its form never showed them, so they came back with nothing to
  keep and `DeleteChildRecordsForUpdate()` removed them all -- the 8 November
  Price hole from the other side. Found on Fumiko's copy while citing
  *pavo*; the row was put back from prod. An Update now leaves alone any type
  its form did not show, and EarthFluent's form shows its translations.

- Deploying the citation tables took every site but EarthFluent down for
  about two minutes: roughly 170 uncached page loads 500'd, 148 of them
  RevoltLib's. The new switches went into this repository's
  `clonefrom/child_types/enabled.php`, but deploy lays the private
  repository's own copy over it, so every site's class lacked
  `AcademicReference_enabled()` and the ORM, which asks each switch by name,
  fatalled. EarthFluent survived because its override defines its own. The
  private copy was fixed and redeployed, and `ChildTypesEnabledTest` now
  fails when the private default lacks a switch this one has. Cached pages
  served throughout, which is why a first check of front pages looked fine;
  only an uncached load (`?v=` anything) showed it.

- `import_academic_references.php` imports the reference worker's citations,
  dry by default and safe to rerun. On Fumiko's copy EarthFluent's Reference
  branch now holds the 21 dictionaries that cite per word, made through
  `modify.php` with their publication details, and Oxford's 1,980 supporting
  citations are in, one per word, all but 17 with a page. Oxford's 311
  conflicts were not imported: its Spanish half numbers senses "[2>", which
  the judge had read as a pronunciation, so "ant [2> (drástico)" passed for
  the entry for ant. They go back to be judged again.

- EarthFluent's citations are live: the Reference branch (sort key `zzzz`),
  its 21 dictionaries with their publication details, and Oxford's 1,980
  supporting citations, each word's page closing with a line such as "The
  Oxford Spanish Dictionary: Spanish-English / English-Spanish, page 949,
  entry 'archery'". Citations are written out in full -- Volume, Chapter,
  page, entry, then By, Edited by, Translated by, the imprint and ISBN -- so
  a reader or a search engine looking for the book finds the page. Built on
  Fumiko over a fresh prod dump, warmed there (72,376 pages, every one on
  EarthFluent's own stylesheet), and swapped in under the checksum guard
  with the pages. Two traps on the way, both on Fumiko: reloading its
  database left the row cache remembering the old Reference branch, so the
  first book filed itself under a ghost id until the cache was cleared; and a
  partial sync skipped the stylesheet build, so the first warm baked pages
  onto the default stylesheet until it was rebuilt.

- EarthFluent's second wave of Spanish corrections is live: 172 rows, the
  first Spanish pass fed by the local models. Iran had been *Corrí* ("I
  ran"), Stockholm sat in Switzerland, and to fly was the insect. Of the
  models' 177 suspects, 118 stood as they were, 28 were right about the fault
  and wrong about the fix (*tacle* for tackle, Portuguese *constituinte* for
  constituent), and 31 were false alarms or already settled. One stretch of
  ids had come in untranslated as a batch, so it was read whole and 25 rows
  the models had passed (knife, sword, brave, and *casual*, which in Spanish
  means by chance) went in too. Applied on Fumiko over a fresh prod dump,
  warmed there (72,354 pages, no leaks, no errors) and swapped in under the
  checksum guard with the pages, so the cache was never cold.

- Measured against Italian's lesson tree, the other twelve courses lack
  11,276 words between them. Dutch, Polish, Portuguese, Russian and Korean
  were never given the Phrases lessons at all, about 1,790 phrases each;
  German has 8 of the 21 phrase categories, and seven courses lack the
  Currencies and Colours lessons. A local-model job now translates the gaps
  for review, and a create-only tool will place them.

- Ten English titles in EarthFluent's Phrases lessons read "caf退" for café,
  damage from DreamHost's unauthorised transfer, and are mended on prod.
  Every non-ASCII character in the English titles was read: this was the only
  mangling, so no re-encoding was needed. The 79 cached pages that showed it
  were dropped to render afresh.

- Comparing every course's English titles with Italian's, slot by slot,
  found an old find-and-replace that had swapped "German" and "French" for
  each course's own language. Five courses taught Germany as "Japanesey",
  "Hindiy", "Dutchy", "Portuguesey" or "Koreany", with translations to match
  (Japanese 日本語, Portuguese México), and seven had "Italian fries" or the
  like for French fries. Four had "What does do you work?". Two entries were
  titled with a form's own "Entry Translation" label, their real words
  pushed into the subtitle, and Indonesian had "Aku tahu." filed as the
  English. 26 titles, 19 translations and 21 lesson blurbs are mended on
  prod, rows backed up first, and 163 cached pages were dropped. Their 26 URL
  codes (berlin-japanesey) were renamed too, each old path kept as an
  EntryCodeReservation the way transfer.php keeps one, so an old link still
  reaches the page, which names the new address as canonical. Clearing the
  pages that linked to an old code also caught every page linking to the
  Indonesian course, since one old code was plain "indonesian": 6,156 went
  cold, and 6,043 came back from Fumiko's warm of the afternoon, leaving out
  any that showed something since repaired.

- The Windows Chrome farm in human analytics moved again and is now caught
  by its build. All month it had run Windows Chrome 154.0.0.0 at 1920x1080 in
  en-US with no referrer, claiming Asian timezones, which the farm rule
  already dropped. At 04:13 UTC today it began claiming New York and Berlin
  instead: 168 views across the sites, one page per address, 121 of them
  RevoltLib's, which took the day from 37 visitors to 177. That build in
  that shape outside Asia had sent 12 views in the two months before, so
  perhaps a reader a month is lost with it; Chrome 154 arriving from a link,
  in another language or on another screen is kept. RevoltLib's day is back
  to 53. Two test readers in New York had been failing since the Linux rule
  widened on 27 October, which drops them by design; they now read from
  London.

## 2026, November 9

- The English misspelling list gained 73,353 slips made by rule, from the
  shapes Ben kept meeting while fixing Wikipedia by hand: swapped vowels
  (acheive, abuot), a letter lost where a compound joins (breafast,
  somehing), a dropped i (queston, religous), ant/ent and ance/ence
  (independant, emergancy), able/ible (indispensible), sc losing a letter
  (conciousness), the e of a past tense dropped (frightend, prepard) and the
  ly endings (completly, previousely). Each shape was tested against
  RevoltLib's 7,519 reviewed slips before it was written, and the ones that
  found next to nothing stayed out: odd plurals (heros, and volcanos is
  accepted anyway) and an extra i in -ian words (Boliviarian). They come
  from the AI Workers' new rule-made slips job, from common words only. A
  slip any dictionary knows, one under five letters, or one two words could
  make (wating: wasting or wanting) stayed out.

- Making them showed that the AI Workers' English Wiktionary index counted
  misspellings as words: cemetery's page lists cemetary as a form, happened
  lists happend as an obsolete one, and villians is the plural of the
  misspelt villian. Every job that trusted the index had been protecting the
  slips it hunted. About 10,000 such spellings are out of it now, so later
  doubled-letter and OCR runs can find them.

- The list now loads in 0.38 s at a 73 MB peak, up from 53 MB. The spellcheck
  page loads it under PHP's default 128 MB limit, which leaves about 55 MB.

## 2026, November 8

- The English misspelling list gained 34,572 doubled-letter slips: every
  doubled letter but "s" typed once or three times (strugles, imigrants,
  teamates, buzzzer). They come from the AI Workers doubled-letter job, which
  made about 270,000 slips from 150,887 words. Only words common enough for
  pyspellchecker to count went in; the 128,076 uncounted Wiktionary words were
  mostly rare or foreign, and loading them would have made the list about six
  times larger. Names that pyspellchecker lowercases, dropped slips under five
  letters, and slips with two possible corrections (weding: wedding or
  weeding) stayed out. The list now loads at a 52 MB peak, up from 40 MB.

- It also gained 6,488 scanner misreadings that the AI Workers found recurring
  across badly scanned Internet Archive books: li for h (tliat, witli), the
  long s read as f (poffibly, thoufand), rn for m (altemative), and single
  look-alike letters (papcr, duriug). That is 6,488 of 9,586 candidates. Most
  of the rest were too short to trust, or pieces of longer words split at a
  line break (tation, ition). Others were corrections that landed on a rare
  word (uther for "other") or had two plausible readings (caii: can or call).
  In a sample of 300, about 98% were right. The misses were real misreadings
  with the wrong correction (leained gets teamed, not learned).

- RevoltLib's AI Workers spellcheck finished (task 2): 18,564 typos judged in
  7,173 texts. The 9,575 the two models agreed on and the dictionary backed
  were each read in their sentence. 2,099 were rejected, and they were rarely
  the models mangling a real slip. They were text written that way on
  purpose: dialect and accents (Denisov's lisp across all of *War and Peace*,
  Karl Ivanitch in *Boyhood*, Berkman's convicts, *Riddley Walker*), letters
  that must stay verbatim (Sacco and Vanzetti), pre-1850 spellings, quotations
  in other languages, words the dictionary does not know, `[sic]`, and OCR
  spans the fix would have mangled ("wil1", "inhabi tants"). Period spelling is
  modernised in material from 1850 on and kept before it: Godwin,
  Wollstonecraft and Shelley keep "recal", "extacy" and "cieling".

- `apply_spellcheck_fixes.php` writes the rest. It changes an occurrence only
  where the letters around it still match the reviewed sentence, since the
  spellcheck read an October dump. On Fumiko it applied 7,360 fixes in 2,853
  texts and skipped 80, mostly sentences edited since. Before it ran, the table
  was saved to `D:\GGCMS_backups\revoltlib-TextBody-before-spellfix-2026-11-08.sql.gz`.

- 63 texts are now Spell Check Immune: Sacco and Vanzetti's letters and
  Vanzetti's last statement, Moore's *Voice of the Fire* and *Jerusalem*, the
  three Digger tracts, *Boyhood*, Ravachol's "A Narrative" and "Prolle
  Stroll". Narrative chapters where a character's voice is a few lines of
  dialogue (Denisov, the *Prison Memoirs*) were left checkable, because
  immunity hides every real slip around the dialogue too.

- Every modify.php Update on a site without a `Price` table was a 500.
  Only AutonomyBooks has one, and even `clonefrom` does not. Reading child
  records skipped a type the site has switched off, but
  `DeleteChildRecordsForUpdate()` did not. A switched-off type comes back from
  the form with nothing to keep, so it fell into the branch that deletes every
  row of that type for the entry. With Price that meant a missing table; with a
  table that exists it would have meant lost rows, silently. The delete loop now
  checks `_enabled()` as the read does. It was found saving RevoltLib's Lissagaray,
  Chapter 6, which had held a copy of Chapter 5's text, subtitle, code and
  pull-quote since 2022 and now has its own.

- 136 slips from the review went into the English misspelling list: each one
  seen in two or more different sentences and five or more letters long. Left
  out were anything pyspellchecker, English Wiktionary or the American/British
  list counts as a word, and valid or period variants such as "cosey",
  "fusilade" and "surplussage".

## 2026, November 5

- Entries can have a price. `Price` is a new child table, beside `Tag` and
  `Link`: `PriceValue decimal(10,2)` and `Currency enum('USD','EUR','GBP',
  'CAD','AUD')`. AutonomyBooks is the first site to sell from its own pages
  rather than send buyers to eBay, and Google Merchant Center will only list
  a book whose link lands on a page where it can be bought. Each book is to be
  an entry under `/books/`, made by `modify_entry.php` with its price, photos
  and eBay link, so the table is wired through the whole of `modify.php`'s
  pipeline and its form rather than kept as a side file. It is off for every
  site but AutonomyBooks, in `child_types/enabled.php` and
  `ShowModifiableFields()`.

- The form's currency select always comes back with a currency chosen, so a
  row left without an amount would have saved as a price of nothing.
  `PrepareRecordForSaving_Price()` blanks such a row's currency so the
  ordinary empty-row rule passes it over. It blanks rather than drops,
  because the rows are matched to their ids by position.


- Small originals can now be upscaled with Real-ESRGAN on a desktop GPU,
  through three tools shaped like the compression pipeline:
  `export_upscale_candidates.php`, `upscale_export_locally.php` and
  `import_upscaled_images.php`. An original under 1000 pixels is shown to the
  reader at its own size, because the engine never enlarges the standard
  image, so the import remakes the standard and icon from the new original
  with the engine's own resize and rewrites all the stored dimensions. The
  detail is invented, so every installed file is recorded in `upscaled.tsv`.
  The local half was run on a test batch; the server halves have not yet been
  run against a live site.

- Twenty-seven "metric has returned to an acceptable level" mails from the
  database cluster's monitors were load hovering at a threshold, not a fault.
  The cluster had been up 23 days, backups and the confirm check passed, and
  no site had an open 500. The load was real, though: in one hour RevoltLib
  took 28,233 of the host's 46,216 requests, its median render took 15.25
  seconds, half the requests that reached the engine ended with the visitor
  giving up (499), and Apache was running 41 processes against a ceiling of 40.

- The Sogou spider made 5,435 of those renders, a third of RevoltLib's
  engine work, and not one visitor came from sogou.com all day. It is now
  refused with Baiduspider in all three lists: `robots.php`, Apache's
  `block-bots.conf` and nginx's `$ggcms_refused_bot` map. It can still read
  robots.txt.

- `/houseads/catalogue.json` took 54 seconds to load. It is a plain file on
  disk, but nginx's list of file types it answers itself had no `json`, so
  every page with a house ad sent it through Apache to queue behind PHP: 619
  times in that hour. With `json` in the list it answered in 0.07 seconds.
  A `.json` that is not on disk still falls through to the engine as before.
  It now carries the same four-hour `Cache-Control` as the other static files,
  so a change to the house ads can take up to four hours to reach a reader.

- All seventeen sites are now behind Cloudflare: RevoltLib, HoldOffHunger,
  Masereel Group, Our Uprising, RevoltLink and RevoltSource joined the eleven
  already there. Each new zone's edge certificate took a few minutes to issue
  after the zone went active, and until it did, HTTPS through Cloudflare failed
  its handshake.

- The eleven older zones had been caching no HTML at the edge
  (`cf-cache-status: DYNAMIC`), because Cloudflare caches a page only under a
  Cache Rule. Every zone now has the same single rule: a `GET` or `HEAD` with
  no `loggedin` or `AuthenticationToken` cookie is eligible, and the edge TTL
  is "use Cache-Control if present, bypass if not". The origin already sends
  `public` only on pages PageCache would store, so Cloudflare keeps exactly
  those, for four hours. Checked through the edge: anonymous pages went MISS
  then HIT on all seventeen; signed-in requests, query strings, 404s and
  login.php all bypassed.

- WordWeight's earlier rule was "respect origin", which caches a page with no
  Cache-Control for Cloudflare's default two hours. Signed-in and query-string
  pages send none, so they could be kept and shown to others, and its 404 with
  a Location header was. The new rule replaces it.

- Cloudflare does not see the origin's page-cache flush, so an edit or a
  deploy would have reached readers on the edge up to four hours late. A
  write now purges the edge over the same scope the origin flush clears: the
  whole zone for content, the one page under both hostnames for a like. The
  translation writer purges its domain, and a deploy purges every zone, last,
  once Apache is serving the new code. The token lives in php.ini as
  `ggcms.cloudflare_token`. Without it every purge quietly does nothing.

- Correction: deploy.sh has never flushed the origin page cache, though
  PageCache.md said it did. The page now says so.

## 2026, November 3

- A text body can be marked **Spell Check Immune** on modify.php, stored in a
  new `TextBody.SpellCheckImmune` (`tinyint(1)`, default 0). It is for texts
  written in invented words on purpose. The first is RevoltLib's Book 3,
  Chapter 3 of Alan Moore's *Jerusalem*, "Round the Bend" (entry 7090): its
  4,255 coinages filled the AI Workers spellcheck's queue for whole night
  shifts, and it had been skipped by hand. The spellcheck and the misspelling
  harvester in the AI Workers now pass over a marked text, and so do both
  dbstatus.php `DetectBadText` searches.

- The checkbox sits with the three cleaning boxes and is read the way they
  are, positionally from `textbody_SpellCheckImmune[]`. Unlike them it is
  stored, so an entry being edited shows what its text has. It is set only on
  a text with words in it, since a blank row's 0 would otherwise make the row
  look worth saving. On Fumiko, entry 7090 was ticked, saved with the box as
  shown, unticked and saved again through `modify_entry.php`; the column
  followed each time, and the text's checksum never changed.

- `clonefrom_push.php --column=Table.Column` pushes a new column out from
  `clonefrom` the way it already pushed tables: the definition is read from
  `clonefrom`'s `information_schema`, the column goes after the one it follows
  there, and only a site that lacks it is touched. It names one column at a
  time on purpose. **The column must be on every site before the code is
  deployed**, because modify.php now writes `SpellCheckImmune` with every text
  body it saves, and a site without it would refuse the save.

- Fumiko's Ubuntu was rebuilt from scratch after the 1 November accident:
  Ubuntu 24.04 under WSL 1, MySQL 8.0.46 with production's `sql_mode`, PHP 8.1
  with mod_php and `imagick` for the site and the CLI, PHP 8.4 for PHPUnit,
  and RevoltLib from production's 2 November dump (15,461 entries, about 17
  minutes to load). PHP 8.5 and the other sites' databases are not back yet.

## 2026, October 29

- The AI search crawlers that cite their sources may read the sites again:
  OAI-SearchBot, ChatGPT-User, Claude-SearchBot, PerplexityBot and
  Amzn-SearchBot. They had been refused alongside the training crawlers, which
  kept these sites out of AI answers: 5 readers came from chatgpt.com in
  September and October, against 13 from Gemini, which reads through
  Googlebot. robots.php and both server lists in GGCMS_Unhireable dropped the
  same five, so the three still agree. GPTBot, ClaudeBot and the other
  training crawlers stay refused. Checked live: OAI-SearchBot gets 200,
  GPTBot 403.

- The merges sat on GitHub while the host pulled from Codeberg, so the first
  deploy attempt would have redeployed the old code. Both repositories were
  fast-forwarded on Codeberg before deploying. Cloudflare went on serving
  anarchistcode.com's old robots.txt for a while afterwards; the origin was
  already serving the new one.

## 2026, October 28

- Saving an entry no longer wrecks a `<pre>` block in its text. modify.php
  runs every text body through DOMDocument and then collapses each run of
  whitespace to one space, which is harmless in a paragraph and ruinous where
  the whitespace is the text. The Affero GPL's fifteen-line "how to apply"
  block came back as three lines, and its `<year>` and `<name of author>`
  placeholders as `<year></year>` and `<name></name>`. 24 of CopyleftLicense's
  licenses keep text that way. Each block is now set aside before the tidying
  and put back byte for byte after it (`PreformattedBlocks`).

- That was found by the first job to need it: 435 of CopyleftLicense's
  entries had the zero-padded sort form, "Version 00001.00000", in
  `ListTitle`, from before `ListTitleSortKey` existed, and lists showed it to
  readers. Blanking both fields and saving lets modify.php fill them in again.
  Run on Fumiko, every one of the 24 `<pre>` blocks matched production's
  exactly afterwards.

- `deploy.sh` replaces itself when it pulls, and bash carries on with the copy
  it started with. The 27 October deploy therefore ran without its new house
  ads step, and the ads' files reached the docroot only on a second run.

## 2026, October 27

- The sites now advertise one another. `javascript/house-ads.js` picks from
  `/houseads/catalogue.json` by the host's classification and shape: a
  revolutionary site shows only revolutionary sites and the bookshop, a
  commercial site everything but the one-page tools, and a one-page tool
  everything, the other tools a third as often. Reading pages get a 300x250
  rectangle after the first paragraph, on the side away from the first
  `Image::N` picture; one-page tools get a 5:1 banner under the tool. Each ad
  plays at least thirty seconds and changes on a loop boundary. Everything is
  chosen in the browser, so the page cache serves one page to everyone. The
  ads name real sites, so they live in the private repository and deploy.sh
  syncs them into the docroot, where nginx serves them without Apache.
  Nineteen ads, 77 files, 4.7 MB in all.

- Closing a house ad now lasts. Anyone's x hides it for the visit; a
  signed-in reader's posts to `/hidehousead.php`, which keeps it in the new
  `UserHiddenHouseAd` table, and their pages carry the list in the script
  tag. Those pages are always rendered live, so the cache never holds one
  reader's list for another. The table is not a content write and flushes
  nothing. It needs creating in `clonefrom` and every site's database before
  the code that reads it is deployed; until then a lookup finds nothing and
  ads simply come back.

- `clonefrom_push.php` makes the old hand pipeline a command: make a table in
  `clonefrom`, then push it to every site with `CREATE TABLE ... LIKE`. Dry
  run unless `--apply`, creates only, never alters. On Fumiko it pushed
  `UserHiddenHouseAd` to all seventeen sites, and passed over
  `revoltlib_live`, `revoltlib_jan2022` and `masereelgroup_old`, which hold
  an `Entry` table but are archives; the first draft would have written into
  them too.

- The Linux Chrome farm in human analytics is now caught whatever its build.
  In October it sent RevoltLib about 270,000 beacon views from some 169,000
  addresses, 34 times September's whole log. The key-press rule already
  dropped those, but about 520 views across all sites opened with a mouse move,
  carried Chrome 149 to 156 and a Google referrer, and slipped past the
  Chrome 150 rule. RevoltLib's month went from 1,239 visitors to 841, its
  bounce rate from 83.3% to 76.1%, and EarthFluent's from 339 visitors to 227.
  1080p Linux desktop Chrome in en-US with an American timezone now counts as
  the farm. In September that rule matched no view the older rules kept.

## 2026, October 24

- A generated code that a sibling already holds is now unblocked instead of
  refused. Pushing 13,625 quotes onto RevoltLib turned up eighteen paths that
  two entries share. Fourteen were true copies and went, but four were
  different works the generator had given one code, because it stops at 40 or
  50 characters and the words that told them apart came last: Morris's
  "Honesty is the Best Policy" parts 1 and 2, Charlotte Wilson's June and
  September instalments, two translations of Tolstoy's "The Two Brothers and
  the Gold", and Pannekoek's 1936 article beside his book. The URL always
  opened the later one, so the earlier one could never be reached. Saving
  through such a path is worse: modify.php read one twin's form and wrote it
  over the other. Now, when the suggested code is taken, the words both titles
  share are chopped (filler all at once, then content words, rightmost first,
  never the first word or the one before the difference) until the first
  differing word fits: `honesty-best-policy-inconvenience-part-1-morris-william`.
  When no word differs ("Workers Councils" beside "Workers' Councils"), the
  code is left alone and validation still says "already in use". A code a
  person typed is never changed.

## 2026, October 18

- Updating an entry that had associations killed modify.php partway through.
  The engine's hardcoded description of the `Association` table was a copy of
  `Assignment`'s, with `Parentid` and `Childid` where `Entryid`,
  `ChosenEntryid`, `Type` and `SubType` belong. So the read-back after an
  Update selected columns the table doesn't have. The entry's other records
  were already written by then, and each retry added another set: three
  quotes, three links, three dates on one test show. A comparison of every
  hardcoded description against the live schema found only this one wrong.
  modify.php also named `Childid` as Association's primary field, so the
  change history never recorded an association moved to a different entry,
  only deletions.

- `modify_entry.php --user=<id>` had never worked. The lookup joined
  `UserAdmin` and asked for a bare `id`, which MySQL refused as ambiguous, and
  the dump came back as an empty form. Every site with one administrator uses
  `ADMIN` and never noticed. YallHearingThis has two administrators, so it
  needs an id.

- `modify_entry.php` can attach a picture now (`--file=Image[]=`). modify.php
  stores uploads with `move_uploaded_file()`, which refuses any file PHP didn't
  receive in the POST. It now asks the handler first: Handler never vouches for
  a file, and CLIHandler vouches only for the paths it staged itself. Every web
  request still goes through `move_uploaded_file()`. The tool also takes
  `--fields-json`, a file of fields for a program to post, because a transcript
  doesn't survive two shells. It prints modify.php's own errors when a save
  fails, where before it said only "Save attempted, but failed." And it refuses
  to run without Imagick, which it had needed all along but never checked for.
  Without Imagick a save died at the image step, after the text was written.

- The section an association points into is configuration now:
  `AssociationSectionCode()`, `people` unless a site says otherwise. Twelve
  author links, bylines and checks had `people` written into them.
  YallHearingThis points its shows at `/artists/`.

- YallHearingThis was filled in on Fumiko: a Shows section and an Artists
  section, five shows and two artists, made by the new AIWorkers job that will
  do the remaining videos, about 1,770 in all. Nothing has reached production.

## 2026, October 12

- From the evening of 10 October, the server couldn't reach the database
  over DigitalOcean's private network. That was the cluster's Saturday
  maintenance window. The cluster restarted, and its private address,
  10.116.0.3, has answered nothing since. Cached pages went on loading, so
  nothing looked wrong, but every fresh render returned a 500, and the
  backups for 11 and 12 October never ran. The backup script reported all
  seventeen sites as "no database; retired site? delete the stale config",
  and the morning confirm check said all seventeen passed.

- The sites now reach the database at its public address, which its
  firewall limits to this droplet. That showed the engine had never used
  TLS. On the private network it didn't matter. On the public address the
  database password would have crossed the internet in plain text. Every
  connection now goes through one function, `ggcms_mysqli()`. When php.ini
  names `ggcms.database_ca`, the link is TLS and the certificate is
  verified. The backup clients read `/root/.my.cnf`, which still named the
  private host, so it was changed to match and now verifies too.

- Neither alarm went off, and both now would. The backup asks the server
  for a plain `SELECT 1` before anything else. If there's no answer, it
  prints the client's own error and exits 2, which cron mails. A site is
  called retired only when the server actually says its database is
  absent. The confirm check had let dumps reach a week old before calling
  them stale; it now allows 26 hours, so one missed night fails.

- The cluster went from MySQL 8.0.45 to 8.4.11, ahead of DigitalOcean's
  forced upgrade on 30 October, with a fresh backup of all 21 databases
  taken first. The panel showed 8.4 at once, but the server didn't switch
  until 18:48 UTC, about ten minutes later. The switch cost 38 "server has
  gone away" errors in the same second, then nothing. The upgrade moved
  the cluster to a new node, and the private address answered again. The
  sites went back to the private host and kept verified TLS. The fault
  had been on the old node, not in the network.

- The server's single CPU was carrying about 55 requests' worth of work
  at any moment. In 77 minutes Apache took 30,000 requests and spent
  257,000 seconds on them, a page waited nine seconds, and 4,700
  visitors gave up. The traffic broke down like this: favicons and two
  entry images copied off disk by PHP; three scripted-browser farms, each
  pinned to one build of desktop Chrome, asking with no referrer from a
  new address every time; Baiduspider, which sent no readers at all; and
  a PDF collector, msh-pdfmin. nginx now serves each site's own files
  from /srv/ggcms/<site>/www/. It refuses the three farms when they bring
  no referrer, and both crawlers, in robots.txt, Apache and nginx alike.
  In the first ten minutes afterwards Apache spent 143 seconds of work a
  minute against 3,300 before, a request took 0.7 seconds against 8.7,
  and the load average fell from about 20 to under 1. Traffic varies by
  the hour, so some of that is a quieter moment, but most of it is the
  queue draining.

## 2026, October 4

- RevoltSource takes RevoltLib's look, in blue. Its six struggles --
  Social Struggle and the rest, at the top of the site -- had no template
  and fell through to the engine's placeholder, so every reader who opened
  one was shown a dump of the record's fields. They are the reading page
  now, as are its quote collections. People and Writings, with more than
  400 entries each, had fallen back to the old default index. The
  masthead broke the site's name as REVOLTS / OURCE, and a name run
  together now splits where its last word begins.

- RevoltLink takes the same look, in green, and most of the live site had
  the same fault in a larger way: its templates were named for a master
  record coded revoltlink, so the struggles and all 11,816 link pages
  showed the dump. A link's page now leads with a button to the site, and
  every link under Inactive Sites goes to the Wayback Machine instead.

- Refilling RevoltSource's cache on the server, one page at a time, took
  the server's single CPU from a load of 2 to 31 while a scripted-browser
  farm was sending 800 to 900 requests a minute from about 11,000
  addresses, most of them EarthFluent quiz addresses no cache can hold. A
  quarter of all requests were timing out. The server's warm was stopped
  and RevoltSource warmed on Fumiko instead: 5,993 pages in 131 seconds.

- AnarchistCode takes the look, in violet. Its three documents are
  written by the engine's traits rather than stored as text, so the
  reading page takes them as a body. The three templates had been copied
  from the privacy policy's, and the code of conduct and the terms were
  both headed "Privacy Policy".

- OurUprising, the blog of 302 essays, takes the look in ember orange,
  and the whole Revolt family is done. Every genre page -- Politics,
  Property, Literature -- had fallen through to display.php, a debugging
  page that printed the raw records to readers; genres have a template
  now, and display.php is a reading-page fallback.

- OurUprising, the hub, shows every site the configuration classifies
  revolutionary -- seven, from RevoltLib to MasereelGroup -- as cards
  with their pictures, read from each site's own master record.

- Every search on WordWeight failed. A word it held went out as a 404
  with a Location header no browser follows on a 404, and Cloudflare
  kept it; a word it did not hold ended the page in a 500. Both are
  fixed, and WordWeight takes the look in brass: the look-up box in the
  masthead, a word's definitions on the same catalogue cards RevoltLib's
  tag pages use, and its book adverts labelled as adverts.

- Webster's 1913 has its accents back. Somewhere after June 2020 the
  dictionary was moved in a way that turned every non-ASCII letter into
  "?" -- "F. r?volution", "(Zo?l.)", "AS. be?ftan" -- and cut some values
  off at the first one, 290 definitions among them. The June 2020 dump
  still had them, so 19,457 values were restored from it: 10,062
  etymologies, 7,444 definitions, 1,794 pronunciations, a few parts of
  speech and one headword. A value was restored only where today's text
  was exactly the 2020 text damaged that way, and every difference
  between the two was. The live values replaced are in
  /root/dict-restore-undo-20261005-014941.json.

- RevoltSource's documents would fit many times over: the documents
  volume has 21 GB free, and a full set of every format for its 6,000
  pages is about 300 MB. Its PDFs work on quote and people pages; the
  struggle pages and the People and Writings indexes hand back the web
  page instead, because their new templates render only HTML.

- Every format but the web page is now one module, entry-formats.php.
  Each older template had carried several hundred lines of its own copy,
  and the templates written for the reading page carried none, so on
  RevoltSource, RevoltLink and OurUprising a PDF came back as the web
  page and a text file came back empty. Twelve templates use it now, and
  an index's documents are the whole collection rather than the page's
  newest few: People is a 1 MB PDF.

- A document carries an entry's children after the entry itself, so a
  theme's PDF already holds its quotes. A site can now keep the formats
  to the entries that list something -- ShowAlternateFormatsOnLeaves() in
  its identity -- and RevoltSource and RevoltLink do: 4,290 quotes and
  10,046 links offer only their on-screen editions, stop advertising
  documents in the head, and send a request for one on to their theme's
  or section's.

- The stats tool's farm filter missed most of EarthFluent's visitors
  today: the same Windows Chrome at 1920x1080 in en-US with no referrer,
  now claiming New York, Sao Paulo and Paris rather than UTC or Asia.
  67 of the day's 69 counted visitors were the farm. The beacon log
  records each address, so the filter could match the cloud networks the
  farm runs from instead of a fingerprint it keeps changing.

## 2026, September 29

- The page cache writes each page to a temporary file and renames it into
  place. When the write itself failed, the temporary file was left behind:
  45,105 of them had built up between 16 and 26 September, all but two
  empty, 32,123 of them RevoltLib's. A failed write now removes its file,
  as a failed rename already did, and the leftovers are gone.

- About pages fetch the site's figures, as the front page does, so the
  number boxes can appear there too. RevoltLib's is the first to show them.

- Every EarthFluent language page listed none of its lessons. A section
  with more than 400 children is shown by index(), which never counted its
  records, so a template reading those counts saw none and hid the list --
  along with the language's saying and instructions. index() now counts
  last, as display() does; Copyleft License's and WordWeight's section
  pages and the default index read the same counts and show theirs again.

- modify_entry.php, asked to create an entry, read back the parent's Edit
  form and posted it as a Save, so the new child carried off the parent's
  quote, description and picture. A Save now reads the Add form, empty but
  for its defaults, and an Update the Edit form. Saving no longer needs
  Imagick when there are no pictures, either: modify.php made an Imagick
  object on every save and never used it.

- The translation review tool skips a record whose kind is structural or
  whose proposal is a note in parentheses. Applied, the Spanish review would
  have put "(needs investigating, not translating)" on three pages as the
  word.

- EarthFluent's first wave of Spanish corrections is live: 176 words, from
  the turkey that was Turquía to the copy that was dupdo. It is announced
  on the site's new Updates page, and the front page carries a line about
  the latest update. Marking the review store shipped wrote bare line feeds
  into a file of carriage returns; it now keeps each line's own ending.

- EarthFluent's lessons, words, languages and every-lesson pages take the
  new look -- a postcard from where the language is spoken at the head of
  each, the words on cards -- and the lesson template's HTML goes from 4,489
  lines to about 480. Restyling them turned up that most of what a lesson
  does had quietly stopped working:

  - The Listen buttons chose a voice for the language and then spoke a
    fresh utterance with neither voice nor language, so every Spanish,
    Hindi or Korean word was read in the browser's English voice.
  - google-cse.js opened with google.load('search'), Google's retired Web
    Search API. It threw, the Programmable Search element below it never
    loaded, and so no lesson showed a word's pictures and no quiz had
    anything to ask about. Without the dead call both work again.
  - Pronunciation compared what recognition heard with the lesson word
    exactly, capitals and full stop included, so "Estupendo." never
    matched estupendo.
  - Record relations default siblings to off, and EarthFluent had no file
    turning them on: every lesson had lost its previous and next and its
    quizzes over several lessons. Once on, GetSiblings ordered the ten
    either side by ListTitleSortKey, which every lesson leaves empty, so
    "previous" named a lesson from elsewhere in the course; the title now
    breaks the tie.
  - A page with a title template -- EarthFluent's word pages, RevoltSource's
    quote pages -- had "1" on the end of its title, the value of the
    template's require printed after it.

- MasereelGroup's three largest scans, 11,000 pixels wide and 12.2 MB
  between them, had never been shrunk: shrink_images.php measured each
  file with identify, which decoded all 140 million pixels, met the host's
  ImageMagick limit and called them unreadable -- then reported that every
  image fitted. identify now reads only the header. They are 330 KB, the
  originals are on archive.org and in the image backup.

- MasereelGroup takes the new look, set as a woodcut: black ink on cream,
  one red, poster type. Its three text templates were copies of the old
  default page and are now the reading page, which gains a pictures_first
  switch so a book leads with its print. Building it turned up that every
  excerpt dropped its underscores, breaking the addresses of the scans on
  archive.org, and that the front page's figures read "0 days to read it
  all" and "about 0 printed pages" on an archive of 4,375 words.

- The six text tools -- RemoveSpacing, RemoveBlankLines,
  RemoveDuplicateLines, SortWords, ListKeywords, PronounceThat -- share one
  workbench page, text-tool.php, each in its own colour, with CodeMirror's
  line numbers in the boxes. Testing them live first found every tool's
  button blank, and RemoveDuplicateLines doing nothing at all: its button
  called a function that did not exist, under a class its script did not
  listen for. All six cleared the input on its first click, which with a
  real placeholder only erased what a reader had pasted. PronounceThat told
  every voice it was reading English, and often listed no voices at all.
  Their About pages, a few thousand lines each in twelve languages, keep
  the old look for now.

## 2026, September 28

- The front page's numbers are drawn at random, four at a time, from every
  figure the record supports -- texts, words, formats, days to read it all,
  and the year the site opened, taken from the master record's own date.
  The page is served from the cache, so the choice is made in the browser
  for each visit rather than frozen at the last warm. Two figures were
  considered and left out: an account count (46 on RevoltLib, which reads
  as a quiet site rather than a trusted one) and pages served since 2016,
  which no surviving log can support. The reader beacon will support
  readers and pages read per month once it has a month of data.

- Tag pages, browse pages and a person's works list take the new look. Every
  reading page links to a dozen tags, so the tag page is where a reader goes
  next, and it was still the oldest page on the site: boxed headers, no site
  bar. It has a page head naming the tag and how many entries carry it, the
  word's dictionary definition on a catalogue card, and the entries as cards
  whose tags show how many share each. The pager printed a link to every page
  -- 190 of them for RevoltLib's anarchism collection -- and now shows the
  first and last pages and two either side of this one.

- The redesign's first stage. Every page now links one stylesheet built for
  its site from cascade layers -- reset, base, legacy, components, site --
  instead of the one style.php generated per page, and has a doctype: none
  ever had, so every browser drew every page in quirks mode. style.php's
  atomic classes are frozen into the legacy layer, so markup not yet
  converted looks as it did. The shared modules print semantic markup now:
  a site bar on every page, page heads, breadcrumbs, a reading sheet at a
  comfortable measure, the formats grouped by what they are for, catalogue
  records with a citation to copy, entry cards, a next-and-previous that
  asks to be read, a proper comment form. Night reading is a site's switch.
  The two typefaces are self-hosted, so no page reports a visit to a font
  host. The first site themed is described in the configuration repository.

- The old navigation's "last entry" was the farthest one back, not the one
  just before: the younger siblings run in reading order, and it took the
  first. Previous is now the last of them.

- The query recorder printed every query, with its backtrace, at the foot of
  every page an administrator loaded. It is behind `?showqueries=1` now.

- Nobody could sign in. Google is the only way in, and Google now refuses to
  start `platform.js`, the library every sign-in page loaded: its button drew,
  then failed with "idpiframe_initialization_failed". Revoltlib had no client
  configured at all. Sign-in moves to Google Identity Services, whose tokens
  the engine's own verifier already checked, so only the button changed, and
  revoltlib has a client of its own. Google's script now loads only on the
  sign-in and sign-out pages; on every page it would tell Google about every
  reader's visit.

- The scripts that write were read, most exposed first. Downvoting had been a
  500 for everyone, and an anonymous vote another; the vote actions now refuse
  without a user and say Success only when the database agrees. The war room's
  single-comment view printed a visitor's comment as HTML -- a script posted as
  a comment would have run in the administrator's session on moderation -- and
  its single-suggestion view never showed the suggestion at all. Both escape
  what a visitor wrote, and both show it.

- `transfer.php`, which moves an entry and everything beneath it, was open to
  any Google sign-in: it never said it was admin-only. What stopped it was a
  bug that also stopped every administrator -- each transfer died on its
  reservation backup before moving anything. It is admin-only first, then
  mended; it works for the first time, reserves the old path, and refuses a
  move that would hang a branch from its own descendant.

- Two more scripts were open to anyone signed in the way `transfer.php` was:
  `formmaker.php`, which was never finished, and `languageutils.php`, a tool
  for tidying the misspelling dictionaries. Both are admin-only now. A new lint
  test fails for any script that requires a login without being admin-only,
  unless it is named as a page meant for readers, with the reason -- today
  `user-panel`, `chapterify` and `modify`. A new script has to be decided,
  rather than open by default.

- A scanner found that `/.env.production%c0%ae/` was a 500 on earthfluent, and
  the same was true on every site of any path with bytes that are not UTF-8,
  or with an emoji anywhere in the path or query string. The tables are
  utf8mb3, and MySQL throws rather than compare or store what they cannot
  hold; the error recorder failed the same way, so nothing was ever recorded.
  Those paths are 404s now and the records are written, with U+FFFD where the
  unholdable characters were. The last of it -- an emoji in a parameter that
  is looked up -- waits on converting the tables to utf8mb4, which is measured
  in Triage and not yet decided.

- The emoji half followed: every query now runs through one place that
  catches MySQL's refusal, so a lookup for an emoji finds nothing and a save
  that holds one fails politely instead of taking the page down. Storing
  emoji at all still waits on the utf8mb4 conversion.

- The weekly human count had revoltlib up 300% and earthfluent up 1,663%.
  Nearly all of it was two new scripted-browser farms, one page per address
  on a 1920x1080 screen: Linux Chrome that presses a key first, and Windows
  Chrome in en-US claiming an Asian timezone, arriving from nowhere.
  `human_stats.php` leaves both out now. Revoltlib's real week is about 220
  people, up a fifth; earthfluent's remainder is the Windows farm again in
  Western timezones, which cannot be told from real readers view by view,
  so it stays counted.



- `modify.php` let any signed-in reader delete any entry on any site -- one
  GET did it -- because its Delete asked who may see an entry, and asked
  before loading it. Only an administrator, or a reader withdrawing their own
  still-unpublished submission, may delete now.

- A reader's suggested edit -- filed as an unpublished copy for an
  administrator -- was a 500 every time, and the crash turned out to be
  protecting the site: past it, the copy's save would have deleted the live
  entry's image files. It is filed cleanly now, and the original is left
  exactly as it was.




- `Handler.php` begins to split along its stages. Measured over the 405-page
  crawl, everything before rendering costs about 80 KB and 1 ms of a median
  7.8 ms request -- opcache holds the code -- so the split is for clarity, not
  memory. The first piece, `classes/Networking/Handler/HandlerRedirects.php`,
  takes the 26 redirect-and-repair functions, two fifths of the file and the
  part that keeps growing. It keeps no state: every property is still
  Handler's, reached through `$this->handler`. The crawl plus 44 deliberately
  mangled URLs came out the same, status, Location and body.

- The second piece, `HandlerScript`, works out which script, file, class,
  format and extension answer a request; the permalink redirects joined
  `HandlerRedirects`. Handler is down to about 1,240 lines from 2,552. The
  script stage runs on every request and had never been tested; it has four
  tests now.

- The last three stages followed: `HandlerFiles`, `HandlerEntryPath` and
  `HandlerContent`. Handler is about 770 lines -- its properties, the
  constructor that builds the world, `HandleRequest()` conducting the stages
  in order, and the end of the request -- with each stage beside it in
  `classes/Networking/Handler/`. Every move was made by the tokenizer and
  proved by the crawl, 44 mangled URLs, and images and files served from
  disk, all unchanged.

- A link pasted out of prose -- `revoltlib.com/people)` -- 404ed on the host,
  though the engine has repaired exactly that for years. nginx gives every
  dotless path a trailing slash first, so the engine saw `/people)/`; and a
  repair answered in place never went back through nginx for its slash. Both
  are handled, and every such form now reaches the page, canonical to it.

## 2026, September 27

- The hosts moved from PHP 8.1 to 8.5.11 at 20:03 UTC. 8.1 had come from
  Ubuntu's own archive since the release upgrade to 22.04 commented the PHP
  PPA out, so nothing newer had been on offer. The PPA is back for jammy and
  only the fourteen `php8.5-*` packages went in; 8.1 is still installed, and
  going back is two switches (Installation.md, "Changing PHP version").

- It was proved first on Fumiko, Ben's Windows desktop, now a WSL copy of
  production laid out by `bin/local_sync.sh` and loaded with the previous
  night's dumps of all nineteen databases. PHP 8.5 was built there from
  php.net's source, because the packaged builds will not execute under WSL 1.
  405 pages across the seventeen sites were fetched from 8.1 and from 8.5, with
  `ORDER BY RAND()` and `shuffle()` seeded so that two runs could be compared
  byte for byte. Before the day's changes, 8.5 put hundreds of `E_STRICT`
  deprecation notices into the top of every page: the error handler named the
  constant, and `AbstractGlobals.php` had display switched on for every
  request. After them, 8.5 matched 8.1 on every page but the two carrying
  copyleftlicense's archive statistics, whose "last updated" time had
  refreshed between runs; and on 8.1, all 405 matched the code as it stood
  that morning. Crawled again on the host after the switch,
  the same URLs gave 390 pages and 15 redirects, no 500s, and no fatal in any
  site's error table.

- Nearly a thousand properties, in 218 classes and traits, had only ever been
  created by assigning to them -- deprecated since 8.2, an Error in PHP 9. They
  are declared now, scripts opt in to the dynamic record names SimpleORM gives
  them, and a lint test fails on any new one. About 170 constructors stopped
  returning values (deprecated in 8.6), and the handful of calls 8.3 to 8.5
  deprecated were replaced.

- Google sign-in no longer carries Google's 2016 client library: 4,869 files,
  some of whose fallbacks call functions PHP 8 removed. The token is checked
  directly against Google's published certificates, and now must carry a
  verified email address, which the library never required.

- The morning's backup check had flagged five small sites' dumps as a quarter
  smaller than the night before. It was the redaction of the twenty-sixth: the
  error tables kept their rows but lost the request dumps, 80 to 98 per cent
  of their bytes. Every table's row count held or grew.

- PHPUnit moved from 10.5 to 13.3 now the hosts are past 8.4. The suite -- 167
  tests and the lint pair -- runs on Fumiko, never on a host.

- A pilot had local Ollama coder models, Qwen 2.5 at 7B and 14B, hunt bugs in
  the Math and Charset classes, each claim proved or thrown out by running
  the model's own PHPUnit test. Of 42 claims across four runs, one described a
  real bug: `IsThisNumberPrime()` called 0 and 1 prime. A read of the same
  code found five, fixed now: that one; `FindGreatestCommonDivisor()`, which
  answered 1 for gcd(6.0, 4) and recursed until PHP died on a negative; a
  random string asked for with no character set, a `ValueError`; and list
  limits given as strings, which were ignored. None was reachable from a page
  today. The tooling stays on Fumiko, outside the repository; the models are
  not worth scaling.

- Following `ConvertBase()`'s callers led to the sign-in cookie, already in
  Triage: its token was a bcrypt string read as hexadecimal, keeping only the
  hex-looking characters. A thousand of them measured 11 characters at the
  median and 4 at the fewest, all beginning `8i`. Tokens are now sixty
  characters from `random_int()`, from a generator that was already written
  and never switched on. Sessions from before the change are re-issued a new
  token on their next visit, or lapse after 160 idle hours.

- Triage's authentication entries were checked against the code. Three listed
  as open had been fixed weeks ago -- admin-only scripts open to any reader,
  sessions that never lapsed, and first-time Google sign-in -- and one marked
  repaired was still filed as open. They say so now, and PHPUnit covers
  authentication for the first time: every kind of page against every kind of
  visitor, and the 160-hour lapse, each failing on the code before its fix.
  Still open: the token printed into `usersessionid` fields, no limit on login
  attempts, and unsalted SHA-256 passwords.

- The first of those is closed. Seventeen files printed the session token into
  a hidden `usersessionid` field that nothing read; with the cookie `HttpOnly`,
  page markup was the one place an injected script could take a session from.
  A crawl of 405 pages before and after found 26 changed, by that field alone.
  Fumiko's crawl needs `Listen 8445` put back after every `local_sync.sh`,
  which copies production's `ports.conf` over it.

- Logins are limited. Three wrong passwords for an account from one address in
  a day hold that address back from that account; ten from anywhere lock the
  account; both lapse as the failures age out, and each limit crossed records
  an ISI. It needs a new `LoginAttempt` table on every site, made from
  `clonefrom`, before it is deployed. On Fumiko, through the real ORM, three
  wrong passwords were kept, the fourth was refused uncounted, and the one ISI
  carried the account and address with the password redacted.

- Passwords move from one pass of unsalted SHA-256 to `password_hash()`, in a
  new `User.PasswordHash` column that must be added on every site before
  deploying. Each account upgrades itself the next time its owner signs in.
  On the way, a worse hole: every account Google sign-in made had no username
  and the same password, SHA-256 of a seed the public repository prints, and a
  blank username was a valid login. It is refused now, and Google accounts get
  no password. No account on the current seed existed yet.

- The rendering bug hunt's own runner, `tests/regression/rendering-bug-hunt/run.php`,
  had 48 of its fixture runs failing under PHP 8.5 before any of today's work.
  None was an engine fault: the fixtures fail on any deprecation, and their
  stand-in classes created undeclared properties. All 509 cases pass now,
  under 8.5 and 8.1.

- A file-by-file bug hunt over the whole engine began, with its ledger in
  `Docs/BugHunt.md`. The first evening closed Triage's `ping.php` entry --
  it fetched `file://` and private addresses into the public document root --
  and its GET-over-POST precedence entry, and made the unused datetime escaper
  safe. `dbstatus::KillDisconnectedImages()` was left inert on purpose: fixing
  its path would arm an unreviewed file deleter.

- Every `.webp` and `.jfif` image on the sites -- 410 of them -- had been
  coming back as an empty page: the MIME table `Image.php` served from had
  never heard of either. It serves from its own list of image types now, by
  the path alone, and nothing that can carry a script. The files beside the
  images get a real Content-Type. Fumiko's databases were brought to
  production's schema; until then `users.php` exports 500ed there on the new
  `PasswordHash` column.

## 2026, September 26

- Every error and issue row on every site had been storing the request it came
  from whole: `print_r()` of `$_SERVER`, `$_POST` and `$_GET`, and for errors the
  entire handler. So a failed login kept its plaintext password, cookies and
  session ids went in with the server array, and every error on all seventeen
  sites carried the global password seed. Both loggers now write through one
  redaction trait -- sensitive keys masked at any depth and in any case, the
  server array cut to fifteen diagnostic fields, sensitive query values masked
  in every stored URL -- and the handler dump is replaced by a few chosen facts
  and the real stack trace, which the dump had been long enough to cut off.
  `scrub_server_errors.php` then cleared 21,551 old rows and masked 65 URLs;
  a recount found no password, cookie or seed left in either table. The
  nightly database backups still hold the old rows until they age out.

- revoltlib's `news.rss` and `news.atom` had never rendered. When every news
  entry already has its own images, one lookup sent MySQL an empty `IN()`, and
  the old front controller printed the exception inside a 200 -- so FeedBurner
  had been fetching a 170-byte error message for as long as anyone can tell.
  Making the front controller answer 500 is what exposed it; the fix was the
  same empty-list guard its neighbouring function already had. The feed is
  144 KB and a hundred items.

- `sitemap.json`, `.rss`, `.atom` and `.csv` answered 500 on every site, first
  for a bullet and a non-breaking space only HTML, TXT and braille defined, then
  for a text module that exists for html, txt and xml alone. There is no such
  sitemap to serve, so those formats are now not found.

- GPT's rendering bug hunt from 8 to 14 September was reviewed and landed with
  its 499 regression cases. Among its catches: login sessions never expired,
  because the expiry compared `LastAccess` with itself plus 160 hours. Two of
  its choices were changed. Feeds escaped stored text as it stood, but titles
  already carry references -- revoltlib's "Ain&#x27;t No PC Gonna Fix it Baby"
  -- so display text now decodes before it escapes, while URLs and serialised
  documents are only escaped. And a failed session lookup threw on every HTTPS
  request carrying the cookie; a reader now sees the page logged out and the
  failure is filed as an issue.

- earthfluent served 17% of its pages from cache against wordweight's recovery,
  and 89% of its renders carried a query string. Every format alternate had
  carried the whole query along, so a Japanese or mobile page advertised
  `view.xml?language=ja` and `view.xml?mobilefriendly=1`: 2,001 XML renders a
  day at over three seconds each. Alternates now drop parameters that only
  change presentation. robots.txt disallows those parameters, since its format
  rules end in `$` and any query slipped past them -- and it now allows
  `/sitemap.xml`, which its own `/*.xml$` rule had been refusing while the
  Sitemap line pointed crawlers at it.

- Each site's identity now names a `DefaultLanguage()` and the
  `SupportedLanguages()` it offers, English and all twelve by default. A request
  for the default language, or one the site does not offer, is the plain page,
  so a site that says `['en']` has one cacheable page per entry instead of
  thirteen.

- The public engine checkout had been carrying gitignored copies of every
  site's templates and configuration, and sessions edited them believing they
  were live. Nine fixes from 3 and 4 September were stranded there -- word games
  printing words raw into JavaScript, birth and death dates carried from one row
  into the next -- and were merged into the private repository before the
  copies were removed.

- wordweight's word pages each carried the same thousand random-word links,
  191 KB of a 222 KB page, and the 30 GB of cache they made filled the volume.
  The list is now `randomwords.json`, fetched by the page, and a word page is
  about 30 KB.

## 2026, September 7

- Every 500 in the day's log bar two came from one vulnerability scanner
  walking `/admin/phpinfo.php`, `/beta/phpinfo.php` and twenty-three siblings
  against wordweight.com. `display_wordweight()` reached for `$this->dictionary`
  and nothing on that path ever constructs it; the dictionary lives on the
  handler, as the tag lookup forty lines above and the earthfluent template
  both already had it. Twenty-five fatals in ten seconds, and the fix was a
  missing `handler->` and the guard its neighbour was already using.
  `Construct_Dictionaries()` is conditional, so absence is legitimate and the
  answer is a 404.

- The braille exporter merged each converted paragraph into its accumulated
  output with `array_merge` inside the paragraph loop, copying the whole array
  once per paragraph. On a book-length chapter that exhausted the 128 MB limit
  — the other two 500s. `convertSentence` beneath it was already appending
  correctly, so it was one line.

- Five image tools added under `scripts/internal/images/`. The images are the
  largest thing on this host and the only large thing with no second copy:
  `/srv/ggcms` is 6.0 GB, revoltlib's image directory is 5.3 GB of it, 957
  files hold 4.08 GB, and the database backups contain `Image` rows, which are
  filenames and dimensions and not one byte of any picture. On this day those
  files served 4.6 GB of traffic in thirteen hours on one vCPU.

- Two decisions inside the quality search were measured rather than assumed,
  and the first answer was wrong both times. PHASH looked like the obvious
  fidelity metric and is non-monotonic against a real scan — distance 0.03 at
  quality 95 but 4.36 at 75 — so a search would have accepted 60 and rejected
  90; it answers "is this the same picture", which is a different question.
  Then, when `compare` exhausted memory on a 36-megapixel file, comparing
  downscaled copies was the obvious fix and flattened quality 85 through 65
  into 1.8 dB of range, which cannot choose between them. A full-resolution
  1200px centre crop separates the same range by 3.4 dB, and taken in the read
  specification rather than as an operator it costs 48 MB of peak RSS where a
  full decode could not complete at all.

- ImageMagick's `policy.xml` caps area at 128 megapixels here, and two of
  masereelgroup's woodcut scans are 142 and 145. They come back instantly with
  "cache resources exhausted" and 11 MB of RSS, which is a refusal and not an
  exhaustion; a 109-megapixel scan clears that cap and then wants 870 MB
  decoded against a 256 MiB memory limit. The limits are what stop one
  `convert` taking a gigabyte on a box with two, so the tools report those
  files and leave them alone, and they name which limit was hit rather than
  reporting all four failure modes as one.

- The compressor refuses to run without a backup, refuses to change dimensions,
  and refuses to compress a file twice. The last is the one that would have
  gone unnoticed: a second pass sees a quality-80 file, searches below it and
  re-encodes, and JPEG generation loss is cumulative and invisible one step at
  a time. A ledger keyed by the hash of what was written makes a restored or
  edited file eligible again and an untouched one not.

- `ByteDisplay::formatBytes` exploded its number against its own width,
  `print_r`'d the pieces and returned the argument unchanged. So
  `check_free_space.php` has printed a raw byte count and a stray `Array` dump
  since it was written, which is a poor showing for the one tool meant to
  notice the disk filling.

- **Found and not yet fixed.** The command-line PHP is 8.1 and Apache's is 8.0,
  and they carry separate mysqli credentials.
  `/etc/php/8.1/mods-available/mysqli.ini` still names
  `db-mysql-nyc3-52995`, the cluster destroyed on 6 September, so every CLI
  tool that connects through mysqli rather than shelling out to the `mysql`
  client hangs until it times out — `check_schema.php` among them. The
  hostname still resolves, which is why it hangs rather than failing.
  `refresh_db_host.sh` reads the database host from that same CLI ini, so the
  hourly pin it maintains is for the destroyed cluster; `/etc/hosts` pins
  167.172.24.115 for it, and the live cluster is not pinned at all. The script
  is also not in root's crontab, so it has not run since 5 September.

- The command-line PHP is 8.1 and Apache's is 8.0, and they carry separate
  mysqli credentials in different files. `/etc/php/8.1/mods-available/mysqli.ini`
  still named the cluster destroyed on 6 September, whose hostname still
  resolves -- so every CLI tool connecting through mysqli hung until it timed
  out rather than failing, `check_schema.php` among them. Repointed; it now
  reports clean in seconds. Still outstanding: `/etc/hosts` pins the destroyed
  cluster and the live one is not pinned at all, and `refresh_db_host.sh` reads
  the host from that same CLI ini, so the pin it maintains is for a cluster
  that does not exist. It is also not in root's crontab.

- Fifty-one rows on revoltlib named their three files without the `<Entryid>-`
  prefix the files on disk carry. Every picture present, none of them
  reachable: the page builds the name from the row, and that URL returns 200
  with an empty `text/html` body, the same broken-image signature as the
  malformed `/image//` fallback. Repaired after checking that all three
  variants agreed and that the file's dimensions matched the row -- matching on
  a filename alone is a guess, matching on filename and dimensions is evidence.
  Missing files went from 171 to 18, the remainder being six rows whose files
  are genuinely gone.

- `Image::3` is a one-based index into the entry's own image list, not an Image
  id, and a reference past the end of that list is replaced with an empty
  string. Four such on revoltlib in fourteen hundred entries carrying the
  markup, none of them findable any other way.

- Of revoltlib's 1,680 files that no Image row names, 155 are the real pictures
  whose rows name them wrongly and 964 are icons and standards sharing their
  base's fate. Only 561 are genuinely unreferenced. The raw count invites
  exactly the wrong conclusion, which is why the orphan checker classifies and
  has no delete flag.

- The compression projection was wrong and reported 1.4 GB for revoltlib. It
  divided the saving by the bytes of the files that improved and applied that
  rate to everything, from a sample where seven of twelve had refused -- a
  number reached by pretending the sample was the five that worked. Corrected
  to divide by everything tested: 558 MB at the strict setting, 850 MB at
  40 dB, where eight of twelve improve.

- Moved the compression off the droplet. Sixteen hours of niced CPU there
  against ten minutes of transfer, measured: 10 MB/s down, 8.7 MB/s up. The
  desktop is a processor and not an authority, so the import re-checks a
  backup exists, the live file still matches its manifest hash, the returned
  file matches its recorded hash, the dimensions have not moved and the result
  is smaller. Both hash checks were tested by corrupting a batch on purpose.

- Two decisions inside the search were measured rather than assumed and both
  first answers were wrong -- PHASH is non-monotonic against a real scan, and
  downscaling for the comparison flattens quality 85 through 65 into 1.8 dB.
  A full-resolution centre crop separates the same range by 3.4 dB. Given
  cores, five windows are measured and the worst kept, because averaging would
  let a calm sky pay for a ruined face.

- **Not upgrading ImageMagick on the droplet.** The engine uses the imagick
  extension at `modify.php:2774` and `SimpleImages.php:79`, compiled against
  the exact library that would be replaced, and 20.04 offers no ImageMagick 7
  -- so it is a source build, after which the image-upload path is linked
  against a library that arrived an hour ago. It would also buy nothing: no
  metric ever runs server-side.

- A slice-replacement silently deleted a method from a trait and `php -l`
  reported no syntax errors, because a call to a missing method is a runtime
  error. The regression run caught it. A small static check now greps every
  `$this->method()` against the methods defined in the class and the traits it
  actually composes -- the first version of that check was handed every trait
  regardless, and duly resolved a call the class could not make.

- The braille fix from earlier in the day was half a fix, and the log said so
  within an hour of the deploy. Removing an `array_merge` from the paragraph
  loop took away the quadratic copying, which was real, but not the size: the
  failure moved from the merge to the append and went on asking for 16 MB at a
  time to double an array that should never have existed. `formattedOutput`
  built the whole document as one array per word, flattened it with
  `array_column` and imploded that — and `convertWord` returns
  `['text' => $word, 'braille' => ...]`, so every word carried its own source
  text beside its braille for `array_column` to throw away. PHP's per-array
  overhead dwarfs the few bytes of braille in each, and all three structures
  are alive at the peak. Accumulating into a string instead takes a 1.28 MB
  document — the size of *Recipes for Disaster* — from 256 MB peak to 34 MB,
  where the old code could not finish at all under the 128 MB the host gives
  it. Byte-identical output, same SHA-256 in all three modes at both sizes.

## 2026, September 4

- Every row-cache directory owned by root is silently unwritable, and nothing
  anywhere says so. Apache writes the cache as `www-data`; a directory created
  by a command-line script run as root cannot be written into, and the failure
  produces no error, no ticket and no log line — only a directory that never
  fills. revoltlib, the largest of the seventeen sites, had five of its seven
  cache types in that state and holding zero files, while the two that happened
  to be owned correctly held 6,147 and 5,954. Same site, same code, same
  request; ownership was the only difference. Repaired by handing the whole
  tree back to the web server. The deploy's own permissions step was checked
  afterwards and does not recreate the problem, so the culprit is any
  maintenance script run as root.

- The row cache stored one master record per site and wrote it only where the
  site's master entry happened to be numbered one. The cache is asked for it by
  the name `1`, meaning "the single master record of this domain" — but the
  write named the entry-id column as the key to file rows under, and those two
  only agree when the master entry is genuinely id 1. Twelve of the thirteen
  sites checked have exactly that by coincidence and cached correctly, which is
  what hid it. revoltlib's is id 3, and it had never once written the file,
  re-running the query on every render since the row cache was introduced.

- The approved-comment list had never been cached on any site at all, for the
  same reason pointing the other way: the write named no key column, so it fell
  back to filing rows under each comment's own id, while asking for them by the
  entry's id. A comment numbered 2 on entry 14 went into a drawer labelled 2,
  the drawer labelled 14 was never created, and nothing was written.

  That was one setting away from being much worse than a missing cache. A write
  that files nothing falls through to recording the entry as *blank* — known to
  have no rows — and a blank is a cache hit, not a miss. Comments would have
  stopped appearing rather than merely stopped caching. It escaped only because
  blank-lists are enabled per cache type and this type never had one turned on.

- The rule underneath both: a cache write lands only when the values of the key
  column and the values asked for are the same thing. Nothing reports a
  mismatch. The user-id cache, which asks for user ids and files by id, is the
  one that always worked — and having something correct to compare against is
  what made the other two legible.

- Invalidation on write now reaches the approved-comment list and the cached
  usernames, which it had never covered. Approving a comment is the case that
  needed thinking about: it updates the comment by its own id and names no
  entry, so nothing identifies which page just gained a visible comment. Where
  the write names no entry the whole type is dropped, on the same reasoning the
  entry branch already uses — over-deleting costs a render, under-deleting hides
  a moderator's decision indefinitely.

- One missing slash was costing the whole machine. Eight links in wordweight's
  index template were written relative — `href="Abject/view.php"`, no leading
  slash — and that template renders at every level where a word has children.
  So a crawler on `/Squamose/view.php` resolved the next word to
  `/Squamose/Gelada/view.php`, and onward without end: an infinite URL space
  generated by the site's own markup.

  Every step in that chain cost **twenty-eight seconds to answer 404**, measured
  at the backend with the rate limiter bypassed so the figure is pure render.
  Forty workers held for half a minute apiece is the entire explanation of that
  evening — load average seventeen, ssh timing out, DNS failing, three deploys
  refused, and twenty-five second replies on sites that had nothing to do with
  it. wordweight took 3,369 requests in an hour against revoltlib's 96, and it
  is the one site a page cache cannot help: its sitemap holds a single page.

  Fixed at the source with a leading slash, and at the front door with a depth
  rule, because the space already exists in Google's index and will be walked
  for months. Afterwards: load 1.86, wordweight's home page 0.124 seconds
  against 3.6 to 13.8 before.

- The access log was growing four gigabytes a day against 3.8 GB of free disk,
  which no rotation policy can survive — fourteen days of it would not fit on
  the volume twice over. Roughly half was redirects and another 45% not-founds
  from the crawl above. Silenced both at nginx and left everything that
  resolves to a page logged in full, which is the only part any question has
  ever been answered from. Measured after: 253 MB a day, a 94% reduction.

- The page cache is written pre-compressed and served that way. `gzip` was on
  and `gzip_static` was not, so nginx compressed every cached page on every
  request — twelve thousand files that never change, on one core, against a
  crawl. Pages compress to between 13% and 19% of themselves, so it is
  bandwidth as much as processor. Written in PageCache rather than only in the
  warmer, so a page the server caches for itself is identical to one built
  off-host.

  The hazard that creates is silent and worth knowing: nginx decides whether to
  serve a `.gz` by looking for the `.gz`, not at the page beside it, so a
  compressed copy outliving its page is served for ever. FlushPage removes it
  first and unconditionally.

- Pages can now be rendered somewhere other than the machine that serves them.
  A cache key is a pure function of host and request path, a cached page holds
  nothing naming the machine that built it, and the serving rule is a bare
  file-exists test — so a tree built anywhere is valid anywhere. revoltlib's
  12,215 pages took twelve minutes on a workstation; the same work on the
  server is hours it does not have, and a domain flush had no second half.

  A page built on Windows against a local copy of the database was verified
  byte-identical to what production serves for the same URL, and the site went
  from 1,972 cached pages to 12,162.

- The issue queue got a lister, filtered by type, and it immediately earned
  itself: the Windows-1252 braille fix from the day before had closed the plain
  path completely — zero faults since, confirmed against 300 local renders —
  while 158 faults had fired since deploy and **every one of them was
  `?mode=dotted`**. The characters still missing there are `@ $ = # _ ~ % < + >`,
  plain ASCII punctuation rather than anything to do with encoding. A separate
  fault that the first fix merely uncovered by clearing the noise in front of
  it.

- `IgnoreParents` was never an unfinished feature. It is in the canonical
  schema with its own index and in fifteen of seventeen live databases; only
  revoltlib and earthfluent lacked the column, which is drift rather than
  indecision, and both had been failing that query silently. The runtime option
  it belongs to is fully implemented and takes an entry code, excluding
  associated records whose parent, grandparent or great-grandparent carries it.

- A note for whoever reads the braille handler next: `BRF.php` passes
  `mode=dotted` and the library's own comment says its modes are `binary`,
  `dots` or `ascii`. It works today only because every comparison in that file
  tests for `binary` or `ascii`, so anything else lands in the dots branch by
  position. One `elseif` for `dots` added anywhere in that file and dotted
  braille stops working with no error to explain it.

## 2026, September 3

- Sixty-five per cent of the row cache was worthless. Of 156,671 files,
  101,649 contained the four characters `null` and nothing else — earthfluent
  74% of them, revoltlink 69%, revoltsource 60%. A cached read of many ids
  fails the moment one is missing, so a single `null` file turned an entire
  batch into a miss and sent the query to the database anyway; and because the
  writer declines to overwrite a file that already exists, the `null` was never
  replaced by anything better. Once written, that key could never hit again.

- Clearing a site's row cache left it permanently empty. The write created no
  directories and required them instead, so removing them made every subsequent
  write a silent no-op and every read a miss. The cache stayed switched on,
  reported nothing wrong, and served no purpose. revoltlib was found in exactly
  that state, emptied on 31 August and still empty two days and many thousands
  of renders later.

- The dictionary asked for one file and wrote another. All 113,609 definitions
  store their term in upper case and one lookup path uppercased to match, while
  the other lowercased — so on a case-sensitive filesystem it requested a name
  nothing writes and wrote a name nothing reads. The variable holding those
  words had been called `$lowercased_words` while holding uppercased ones for
  as long as anyone can tell; it is named for its contents now.

- Eight hundred and fifteen requests failed with "mysqli object is already
  closed" in thirty-two minutes, every one of them a 500 on a page that would
  otherwise have rendered. The guard that establishes the connection is open is
  not wrong so much as unable to be right: it answers a question about a link
  that a destructor elsewhere can shut between the answer and the use. The
  throw is now treated as the authoritative answer — do not use this, open a
  new one — once, and then give up, so a genuinely broken connection still
  fails rather than looping. The trace of whoever closed it goes to the error
  log instead of into the response, where it had been printing an internal
  stack trace in front of every visitor who tripped it.

- Two thousand four hundred and seven braille tickets came from about six
  characters, and this pipeline was manufacturing them. Numeric references in
  the Windows-1252 punctuation range cannot be decoded — they address a control
  block with nothing to decode to — so they survive as literal text, and the
  later substitution of the word "and" for every ampersand rewrote them into
  strings like `and#151;`, which reach the converter as eight characters, one
  of them a `#` with no braille glyph. They are translated now, before anything
  downstream can misread them.

- Braille output is cached, and a missing glyph is logged once per render
  rather than once per occurrence, with a cap on how many one render may file.

- A statement setting the session SQL mode was removed from the private
  configuration: the managed database already hands out precisely that mode,
  byte for byte, so the statement changed nothing and cost 9.22 ms of round
  trip to another host to do it. It was the most-executed application statement
  on the server.
