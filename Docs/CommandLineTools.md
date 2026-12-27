# Command-Line Tools

`usr/lib/ggcms/cli/` is not a folder of scripts. It is a second application
built on the same conventions as the web engine, sharing its idioms, its
args-hash calling style, and its trait composition.

It contains 23 classes, 22 traits and 22 entry points. Almost none of it was
being run when this document was written. **A diagnostic that is not on a timer
does not exist** — see [Operations.md](Operations.md) for the crontab that
fixes that.

## Shape

An entry point is a thin shell. It defines paths, loads the standard libraries,
instantiates one class, and calls one method:

```php
#!/usr/bin/php
<?php
    require('/var/www/ggcms_cli_directories.php');
    require('/var/www/ggcms_install_directories.php');
    require(GGCMS_DIR . 'classes/System/GlobalFunctions.php');
    require(GGCMS_CLI_DIR . 'system/StandardCLIFunctions.php');
    require(GGCMS_CLI_DIR . 'classes/Storage/FreeSpace.php');

    $free_space = new FreeSpace(['argv'=>$argv]);
    $free_space->checkFreeSpace();
?>
```

All the behaviour is in the class, and all the shared behaviour is in traits.
`DomainChecker` composes fourteen of them:

```php
use Apache; use Base64; use CLIAccess; use DataArrays; use DBAccess;
use DBTest; use Directories; use DNSRecords; use ErrorCLI; use FileSystem;
use GlobalsTrait; use SSL; use VersionNumber; use ReverseDNSNotation;
use DomainValidation;
```

Interactive prompts go through `CLIAccess::abstractConfirmDialogue()`, which
takes the same args hash as everything else:

```php
$this->abstractConfirmDialogue([
    'message'=>'Choose Source Code Backup Type --',
    'prompt'=>'Backup Code -- (a)ll, (b)asics, (d)ependencies, (r)oot:',
    'index'=>1,
    'internal_key'=>'backup',
    'valid_answers'=>['a', 'b', 'd', 'r'],
]);
```

## The tools

### Domain health — `scripts/internal/domain/`

| Script | Does |
|---|---|
| `check_domain.php` | Full health check of a domain across five layers (below) |
| `check_domain_records.php` | Validates DNS records against what they should be |
| `view_domain_records.php` | Lists the DNS records currently published |
| `list_domain.php` | Lists installed domains |
| `install_domain.php` | Stands up a new domain: database, primary entry, founding admin, directories, config, DNS through doctl, certificate through nginx's webroot, Apache vhosts; checks nginx |

`check_domain.php` is the most valuable tool in the repository and the least
used. Through `DomainChecker` and the `SSL` trait it verifies:

1. **Certificates.** PEM structure of `cert`, `chain`, `fullchain` and
   `privkey` — markers, base64 validity, non-empty keys.
2. **Renewal configuration.** Parses `/etc/letsencrypt/renewal/<domain>.conf`,
   checks every expected key is present and well-formed, and confirms the
   cert, privkey, chain and fullchain files **actually exist on disk**.
3. **Apache.** Parses the `:80` and `:443` vhosts as XML and checks
   `ServerName`, `ServerAlias`, `DocumentRoot`, `ErrorLog`, `CustomLog`,
   `SSLCertificateFile`, `SSLCertificateKeyFile` and `Include` all point at
   real files and directories.
4. **Filesystem.** Domain directories, web-serving directories, stat
   directories.
5. **Database.** Build check, field check, table check, admin-user check.

Had this been on a cron, the August 2026 outage would have been an email in
July 2024.

### Certificates — `scripts/public/ssl/`

| Script | Does |
|---|---|
| `check_certificates.php` | Every Let's Encrypt certificate: expiry, renewal method, and a probe of nginx's challenge folder for each name (`--cert=` for one, `--warn=`/`--fail=` days, `--repair`, `--quiet`); exits 1 to warn and 2 to fail |

```bash
check_certificates.php                        # report
check_certificates.php --cert=revoltlib.com   # one certificate
check_certificates.php --repair --quiet       # cron: fix, stay silent when healthy
```

A certificate renews only through the webroot here, because nginx owns port
80. `--repair` moves an `apache` or `standalone` certificate to the webroot,
backs up the old renewal file, proves the change with a staging dry run (and
puts the old file back if it fails), renews straight away inside 30 days, and
installs the hook that reloads nginx after a renewal. `--warn` defaults to 21
days and `--fail` to 10; certbot starts trying at 30. See the Certificates
section of `Operations.md`.

### Storage — `scripts/public/storage/`

| Script | Does |
|---|---|
| `check_free_space.php` | Disk and inode headroom per volume (`--path=` repeatable, `--warn=`/`--fail=` percent, `--quiet`); exits 1 to warn and 2 to fail |
| `archive_stats.php` | Tars completed months of visitor statistics off the root disk |

The disk filling is what took the production host down. Run this daily.

#### `archive_stats.php`

```bash
archive_stats.php                       # dry: what it would archive
archive_stats.php --apply
archive_stats.php --month=2023-Oct --apply
archive_stats.php --domain=wordweight.com --keep=6 --apply
```

Nothing had ever pruned `/var/log/ggcms`. No logrotate rule mentions ggcms and
nothing in the crontab touched it, so on 7 September 2026 it held 341.8 MB of
statistics across nineteen months, the oldest from August 2022 -- on a 25 GB
root disk with 8 GB free, on a host that the disk filling took down in 2024.
The database dumps have had `purge_database_archives.php` for exactly this
reason; statistics never got the equivalent.

It groups `<domain>/stats/YYYY-Mon.txt` and `YYYY-Mon_memory.txt` by month,
tars each completed month to `/mnt/nyc01`, proves the tarball reads back, and
only then removes the originals.

**Three refusals.**

*It never touches the current month.* That file is being appended to by every
request. The current month is computed with `date('Y-M')` -- the same
expression `UserTracking` names it with, rather than something merely
equivalent. Never `o` for the year: that is the ISO week's, and it calls
1 to 3 January 2027 2026.

*It keeps recent months.* Statistics get read by looking at them, and a month
that must be untarred first will not be looked at.

*It verifies before it deletes.* Every file is read back out of the tarball
with `tar xzOf` and compared by SHA-256 against the original, and a month with
a single mismatch keeps all of its files. `tar tzf` would only prove the names
are listed, which is the half of the question that was never in doubt.

**`--keep` is a length of time, not a number of files**, and the first version
got that wrong in a way this host made obvious. It kept the last N *entries* of
the list -- identical to a calendar cutoff only when every month is present.
This host has no statistics at all for 2024 or 2025, so "the last three months
on disk" meant 2023-Sep, 2023-Oct and 2026-Aug, and it carefully preserved a
file from three years earlier. `2023-Oct` is 159 MB, the largest there is.
Fixing it took the reclaimed total from 14.9 MB to 209.5 MB.

The cutoff is anchored to the first of the month, because
`strtotime('-1 month')` from the 31st lands in the month after the one
intended -- PHP rolls forward rather than clamping.

`--month` is applied *after* eligibility, never instead of it, so naming the
current month or one inside `--keep` selects nothing rather than overriding the
rule that protects it.

**Where the space was.** Statistics were 341.8 MB of a 1.3 GB `/var/log/ggcms`;
the other 720 MB was `revoltlib.com/sql/`, two 360 MB database dumps the nightly
backup wrote to the root disk. Those now go to
`/mnt/nyc01/ggcms_sql_backups/<domain>/<backup|archive>/` -- see
`BackupTrait::databaseDumpRoot()`, which is the single answer to where dumps
live, and was five separate literals across four classes before it.

Between the two changes `/var/log/ggcms` went from 1.3 GB to 144 MB on
7 September 2026, and the root disk from 8.1 GB free to 9.1 GB.

#### `human_stats.php`

```
human_stats.php
human_stats.php --domain=revoltlib.com
human_stats.php --domain=revoltlib.com --report=landings,referrers --days=30
human_stats.php --domain=revoltlib.com --report=hours --month=2026-Sep
human_stats.php --domain=revoltlib.com --page=/bakunin/ --device=phone
human_stats.php --domain=revoltlib.com --report=visitors --top=5
human_stats.php --domain=revoltlib.com --visitor=dc58fcd1 --days=30
```

Analytics for people rather than requests. It reads
`<domain>/stats/YYYY-Mon_humans.txt`, which `humanbeacon.js` writes one line to
per page view -- and only after the reader first scrolls, types, points or
touches, which scrapers almost never do. The request log cannot answer these
questions: most of what it counts is scrapers, and a cached page never reaches
PHP to be counted at all.

With no arguments it prints one row per site for the last seven days against
the seven before. `--domain` opens that site's reports.

**A visitor** is the address, screen, language and timezone together, shown as
an eight-letter id; there is no cookie behind a beacon. **A visit** is one
visitor's run of views with no gap over thirty minutes, and belongs to the
period it started in, so none is cut in half at a boundary.

| Report | What it answers |
|---|---|
| `summary` | views, visitors, visits, pages per visit, bounce, returning, visit length, arrivals by kind, against the previous period |
| `days` | each day, with a bar |
| `pages`, `sections` | what is read, with landings and exit rate; sections group by first path segment |
| `landings` | which pages bring people in, how many come from search, and how far those visits go |
| `flows` | the page-to-page steps readers actually take |
| `referrers` | where visits come from, classed search, social, link or direct |
| `devices` | phone, tablet, desktop, and screen sizes |
| `languages`, `timezones` | browser language; timezone as a location proxy, with no address lookup |
| `hours` | hour and weekday on the reader's own clock, from the timezone the beacon sends |
| `depth`, `loyalty` | pages per visit, visit length, visits per visitor, days active, return within 7 days |
| `engagement` | which interaction woke the beacon, and how soon |
| `visitors`, `visitor` | the most active ids; one id's visits page by page |

`--report=all` prints every report but `visitor`. Periods are `--days=N`
(default 7), `--month=2026-Sep`, or `--all`. Filters keep whole visits:
`--page=/PREFIX/` keeps visits that read anything under it, `--referrer` matches
the site a visit arrived from, and `--device`, `--language` and `--timezone`
match the visit's first view. `--top` caps every list, 10 by default.

Crawlers that name themselves are left out unless `--bots` is given: a user
agent saying bot, spider, crawler or headless. On the beacon's first day,
Applebot, Baiduspider's renderer and a fleet of Windows Chromes on Tencent
Cloud addresses all ran the script and scrolled, which is why scroll no longer
wakes it. Lines from before the agent was logged have none and are always
kept.

The scripted-browser farm is left out unless `--farm` is given. From the
beacon's first day most counted "readers" shared one exact fingerprint -- a
1920x1080 screen, `zh-CN`, `Asia/Shanghai`, a new Chinese address per view, one
page and gone -- and faked the wheel and pointer events the beacon waits for,
so no interaction test catches them. On 14 September 2026 that was 348 of
wordweight's 349 views. Only the exact triple is matched (`isFarm()`), so a
reader in Shanghai on another screen, or anyone reporting UTC, is kept. The
one-row-per-site table shows how many were left out in `Farm out`.

Two readings to know. A pile of `under 50ms` in `engagement` is a script
dispatching events, not a person, and is the first place to look if the
numbers ever seem too good. And a referrer on the site itself counts as
direct: the reader was here more than thirty minutes earlier and came back
through an open tab.

Every `_humans.txt` file on disk is read and filtered by timestamp, not chosen
by filename, because until J-1010 files were named by the ISO week's year, and
`2026-Dec` can hold the last days of December 2025. Read-only, so there is
nothing to schedule.

#### `traffic_stats.php`

```
traffic_stats.php
traffic_stats.php --report=hosts,crawlers --hours=3
traffic_stats.php --host=revoltlib --misses --report=paths --top=20
traffic_stats.php --agent=Baiduspider --report=summary,minutes
traffic_stats.php --status=404 --report=paths --hours=6
```

The request-side companion to `human_stats.php`: what the front end served and
to whom. It reads nginx's access log, which sees everything -- page-cache hits
nginx answers from disk, refusals, and the renders it hands to Apache. `up=-` in
the log means nginx answered alone; anything else reached the engine, which is
the expensive part on a one-core host.

Narrow by default: the last hour, `summary` only, ten rows. It binary-searches
the log for the start of the window instead of reading from the top, so an
hour of a hundred-megabyte log costs well under a second. If the window starts
before the current log does it reads `access.log.1` too, and the summary says
where its data actually begins.

| Report | What it answers |
|---|---|
| `summary` | requests by outcome, share of pages served from the cache, engine renders per second, how many renders carried a query string and so could never be cached |
| `hosts` | each site's requests, cache share, renders, refusals and 404s |
| `crawlers` | self-declared crawlers still being served, by the renders they cost -- the candidates for the refusal list |
| `agents` | every user agent, by renders and refusals |
| `paths` | the paths costing the most renders, query strings grouped |
| `statuses`, `minutes` | status codes; requests and renders per minute |

`--minutes=N` or `--hours=N` sets the window. `--host` and `--agent` match text
anywhere, `--path` a prefix, `--status` an exact code; `--misses` keeps only
requests that reached the engine and `--pages` drops static files and the
beacon. `--log` reads another file, which is how it runs on a workstation
against a copy of the host's log. Read-only.

It found its first use on the day it was written: on 14 September 2026 only 8%
of pages came from the cache, 73% of renders carried a query string, and
`crawlers` put Claude-SearchBot and Amzn-SearchBot at the top with 18,000 and
4,000 renders in three hours -- both refused then, and let back in on 29
October 2026 because they cite and link what they read.

### Installation — `scripts/public/install/`

| Script | Does |
|---|---|
| `check_install.php` | Verifies every requirement in Installation.md; changes nothing |
| `install_ggcms.php` | Builds the layout and offers the packaging steps; refuses the judgement calls |

`check_install.php` is the preflight and the postflight both. Run alone it
answers *is this host ready*; `install_ggcms.php` runs it before and after and
it answers *did that work*.

Besides the host, it looks at every configured site's own folders (J-270): its
content and images under `/srv/ggcms/<site>/`, its logs under
`/var/log/ggcms/<site>/`, and whichever document-cache folders it has. Each
must exist and belong to the web server, with a mode its owner can use. A
document-cache folder that doesn't exist yet is no fault, because the engine
makes it for the first book asked for. Every site gets one line; ask for one
site to see each folder and the commands that would fix them:

```bash
check_install.php                           # the host, and every site
check_install.php --site=revoltlib.com      # that site's folders only
```

For a new site, `install_domain.php` makes the same folders.

The installer draws a hard line. It will create directories, set owners, build
the generated-document cache, enable `rewrite`, install missing PHP extensions
and purge `javascript-common` — everything idempotent, and nothing invasive
without showing you the command and taking a yes. It refuses database
credentials, `AllowOverride`, MPM sizing, swap and DNS, because those depend on
the box and a wrong guess is worse than no guess. It names each one instead.

### Search — `scripts/public/search/`

| Script | Does |
|---|---|
| `build_search_suggestions.php` | Writes each site's search suggestions to its page-cache folder; `--host=<site>`, `--all`, `--dry-run` |

The search page records each search that found something in the site's
`SearchTerm` table: the term, how often, how many results it found last time,
and the day. Never who searched, and never the time of day. A reload, Back or
a click to the next page carries `counted=1` and is not counted again.

Nightly, this script takes the most-searched terms (at least three searches,
and something found last time), drops numbers, addresses, emails and anything
on the bad-word list (`classes/Language/Words/BadWords_en.php`), and writes
`search-suggestions.json` beside the site's cached pages. nginx and Apache
serve it as a plain file at `/_cache/<site>/search-suggestions.json`, so
typing in a search box never reaches PHP. A page-cache flush takes the file
with it until the next night; the boxes fall back to the site's starting
searches (`Search_DefaultTerms()` in the site's config) meanwhile.

The same file says which languages the site's texts are in. A site counts as
multilingual when two or more languages each have at least twenty texts and
five per cent of the whole; only then does the search page offer "Only texts
in my language". No site qualifies today.

`--all` runs each site in its own process, as the page-cache warmer does.
Read-only on the database. The CLI's PHP needs the same database settings as
the web server's.

### Database — `scripts/public/sql/`

| Script | Does |
|---|---|
| `backup_database.php` | Dumps databases |
| `purge_database_archives.php` | Prunes old dumps so backups do not become the disk problem |
| `show_table_sizes.php` | Table sizes, for spotting growth |
| `show_common_404s.php` | The 404s real people hit, from nginx's access logs, with scanners, probes and bots taken out -- see below |
| `list_databases.php` | Lists databases |
| `mysql_connect.php` | Connection test |
| `check_schema.php` | Confirms the tables exist, match the spine, and hold nothing the config forbids fetching |
| `check_database_charsets.php` | Lists every database, table and text column that is not utf8mb4, and prints the ALTER without running it |
| `show_child_record_coverage.php` | How many entries each child table and column actually covers, and which a worker could fill -- see below |
| `check_user_accounts.php` | Duplicate and broken user accounts on one site or all, and merges a duplicate pair -- see below |
| `add_child_table.php` | Names a new child table in every file of both repositories that has to name it -- see below |
| `clonefrom_push.php` | Creates `clonefrom`'s tables in every site that lacks them -- see below |
| `syncdown.php` | Copies production databases down to a workstation's MySQL -- see below |

#### show_common_404s.php

Reads nginx's access logs, rotated and gzipped ones included, and lists the
404 addresses left once scanners are taken out. Read only; no visitor's
address is printed. Name a site or ask for all of them:

    show_common_404s.php --site=revoltlib.com
    show_common_404s.php --all --days=7 --limit=25 --group=inbound,none
    show_common_404s.php --all --json

A 404 is dropped as a scanner's when it isn't a GET or HEAD, matches a probe
pattern (`.env`, `wp-login`, `phpinfo.php`, sitemap guesses...), has a bot's
or a script's user agent, carries a faked referrer (no scheme, an IP address,
or a Google search for "testing"), 404ed on three or more of our sites in the
period, or came from a visitor who asked for fifteen or more missing
addresses in a day. A static file counts only when one of our own pages asked
for it. What's left is grouped by referrer: **own** (a broken link on our own
page), **inbound** (someone else's site), and **none**.

There's no "did it load our stylesheet" test for a real browser: Cloudflare
serves stylesheets, scripts and fonts from its own cache, so nginx sees about
one asset load per twenty page loads.

A week on production (to 19 Dec 2026) takes about 15 seconds and 130 MB.

`check_schema.php` runs five checks and prints only what is wrong:

```bash
check_schema.php                        # every database, every check
check_schema.php --database=revoltlib   # one site
check_schema.php --check=enabled        # one check, every site
check_schema.php --sites                # only databases with a site configuration
check_schema.php --all                  # print what passed as well
```

| Check | Compares |
|---|---|
| `tables` | every table in `clonefrom` exists here, and nothing unrecognised does |
| `columns` | every column `clonefrom` has exists here, in every table both have, and nothing unrecognised does |
| `indexes` | every index `clonefrom` has is here, in every table both have, and none is there twice |
| `spine` | `id` is an auto-incrementing primary key and the two date columns are last — see [Database.md](Database.md) |
| `enabled` | row counts against `child_types/enabled.php` |

`--sites` leaves out job copies, snapshots and the shared dictionaries, which
on int outnumber the sites. A check or a database that doesn't exist is
refused by name.

`indexes` compares what an index does before what it's called, so the same
index under another name is not missing. A primary key is the exception: a
unique index on the same columns doesn't stand in for one. It reports four
things:

| Finding | Means |
|---|---|
| `missing` | `clonefrom` has it and this table doesn't, so whatever it was for reads the whole table |
| `differs` | the name is here with other columns, or it is switched off, and nothing else here does its job |
| `duplicate` | the same columns as another index here; every write keeps both and no read needs the second |
| `unknown` | `clonefrom` hasn't got it; it may be a site's own |

It only reports. An index is added or dropped through a job's patch file, not
by this tool. On 22 December 2026 every site had search's index, the FULLTEXT
one on `TextBody.Text`.

`enabled` is the one worth scheduling. A child table can hold thousands of
rows the ORM is never asked to fetch, because that type is switched off in
config, and nothing anywhere reported the disagreement — it took reading an
error log sideways to discover thirteen sites in exactly that state.

#### `check_database_charsets.php`

```bash
check_database_charsets.php                       # every database except MySQL's own
check_database_charsets.php earthfluent.com       # one site, by domain or database name
check_database_charsets.php --database=revoltlib
```

Read-only. A text column, a table default or a database default passes only
when its character set is `utf8mb4` and its collation starts with `utf8mb4_`.
`utf8mb3` is listed: it is UTF-8, and it is not what
[Installation.md](Installation.md) requires. `binary` columns are skipped.
For each database or table that fails, the `ALTER` that would move it to
`utf8mb4` / `utf8mb4_0900_ai_ci` is printed and never run. The connection's
`character_set_client`, `character_set_connection`, `character_set_results`
and `character_set_server` are printed as GGCMS connects, which is without
`set_charset`.

`clonefrom` is the reference for the first two checks rather than a list kept
inside the tool, so adding a table to the schema does not require remembering
that this file exists.

#### `check_user_accounts.php`

RevoltLib had two pairs of accounts with one email address, each pair made
in the same second: Google sign-in looked the address up and then inserted,
so two sign-ins arriving together both found nothing and both inserted
(J-254). User now has a unique key on `EmailAddress`, and a site's
duplicates have to be merged before it can be added. This finds them.

```bash
check_user_accounts.php --site=revoltlib              # one site (or --site=a,b)
check_user_accounts.php --all                         # every site
check_user_accounts.php --site=revoltlib --merge=24,25            # what merging 25 into 24 would do
check_user_accounts.php --site=revoltlib --merge=24,25 --apply    # do it
```

With neither `--site` nor `--all` it prints its usage. It reports, for each
site: duplicate email addresses and usernames (ignoring case), accounts with
neither a username nor an email, accounts that can never sign in (no password,
and no address Google could sign in with), and votes, comments, sessions and
the rest whose account is gone. A duplicate pair lists what each account
owns, says `made together: double sign-in` when the two were made within
five seconds, and suggests a `--merge`: the account with a session is kept,
or the older if neither or both have one.

`--merge=KEEP,DROP` moves every row the dropped account owns to the kept one
and deletes it, in one transaction, and copies across a username or address
the kept account lacks. Where both hold a row that may exist only once -- a
vote on the same entry, an admin row, a hidden house ad -- the kept row stays
(a vote taking the earlier of the two first dates) and the dropped copy
goes. Nothing is written without `--apply`. No email address is printed, so
the output can go into a review.

`RecordChange` is not counted: its `Userid` holds the `UserSession` id, not
the account's, so it reaches an account through its session.

#### `show_child_record_coverage.php`

`check_schema.php --check=enabled` compares row counts with the switches.
It cannot see a table that is in use but thin -- RevoltLib had 14,062 Quotes
and still thousands of texts with none -- and that is the state an AI Worker
exists for. This counts **entries**, not rows: of the entries that could hold
a child record, how many do.

```bash
show_child_record_coverage.php                          # every site: what wants a person
show_child_record_coverage.php --database=revoltlib --gaps   # who needs workers?
show_child_record_coverage.php --fields --table=Image   # one table, column by column
show_child_record_coverage.php --summary                # one line a site, from ChildRecordStats
show_child_record_coverage.php --gaps --json            # the same, for the Foreman
```

Each child table is in one state:

| State | Meaning |
|---|---|
| `used` | switched on, and on at least `--threshold` (90%) of the entries that could have one |
| `underused` | switched on and in use, but missing from many entries: a worker could fill it |
| `unused` | switched on, never used: switch it off, or start using it |
| `off` | switched off and empty, which agrees |
| `unusual` | switched off with rows in it. Not wrong -- a type can be shut off at once for a security concern -- but worth a look |

Columns, with `--fields`, are `filled`, `sparse` or `empty`, plus `by design`
for a column that is meant to be blank where it is counted (a parent's
`ChildNoun` on a leaf). Text columns only, and not those whose blank means
the default (`Language`) or that the engine writes (file names).

**Which entries count** is the whole question: an index page with no Quote
is not a gap, and a chapter with none is. `--of=leaves`, the default, counts
published entries nothing is assigned under -- RevoltLib's texts and authors,
EarthFluent's words. `--of=text` counts published entries with a TextBody,
`--of=published` every published entry, `--of=all` every entry. A table's
columns are counted over all its rows, since an Image on a book wants a
description as much as one on a chapter.

A child type is any table with an `Entryid` column that clonefrom's
`child_types/enabled.php` has a switch for, so a table added with
`add_child_table.php` is covered without anyone remembering this tool. Both
tools read the switches through the `ChildTypeSwitches` trait. Readers' and
bookkeeping tables (Comment, LikeDislike, Suggestion, EntryCodeReservation,
RecordChange) count as used once they hold anything, since no site means to
have them on every entry. A short `ChildRecordStats` does not: the engine
keeps one per entry, so it is reported as stale. `--gaps` leaves out what no
model should write: bookkeeping, readers' tables, Price and availability
dates.

It reads only, and takes about three seconds for three sites on Fumiko.

#### `add_child_table.php`

A child table hangs off an entry -- `Tag`, `Price`, `Publication` -- and the
engine names each one in twenty-three files across the two repositories: the
reference schema, its hardcoded description, the ORM's lists, the cache tools'
lists, the child-type switches in both `clonefrom` trees, and eight steps of
`modify.php`'s save pipeline. `WordPiece` and `WordForm` went in by hand on
13 November 2026, and this is the rote part of that, done by one command.

```bash
add_child_table.php --table=WordPiece --columns="Language:varchar(32),Position:int,Piece:varchar(255)"
add_child_table.php --table=WordForm --columns="BuiltFromEntryid:int,Language:varchar(32),BaseWord:varchar(255)" --apply
```

Give only the data columns, as `Name:type`, with `:key` after one that wants an
index. `id`, `Entryid` and the two dates are added, and a column ending
`Entryid` is a foreign key: it goes straight after `Entryid` and is indexed
unasked, which is the order [Database.md](Database.md) asks for. The types are
`int`, `tinyint(1)`, `varchar(N)` and `text`; anything else is added by hand.
`--primary=Column` names the column that says what a record is, for the change
log, and is the first `varchar` that is not `Language` unless given.

Nothing is written without `--apply`, and it is all or nothing. It finds each
place by how `Publication` is named there, and the new type follows
`Publication` in the same form. A file that already names the table, or one no
longer shaped as expected, stops the run with the file named and none of the
twenty-three written. Each file keeps its own line endings, including the one
that mixes them.

It runs from a checkout with `GGCMS_CONFIG_REPO` set, edits both, and touches
no database. What it leaves to a person it prints:

1. the `CREATE TABLE` to run on `clonefrom`, on each host;
2. `clonefrom_push.php --table=Name --apply`, to give the table to every site;
3. the site's own switch, `Name_enabled()` returning `TRUE` in the private
   repository's `etc/ggcms/com.<site>/child_types/enabled.php` -- after 1 and 2
   on that host, because a site with the switch on reads the table at once;
4. the Edit form. `modify.php` saves the new type but shows no fields for it,
   so until a form module is written the importer is the only writer.

#### `clonefrom_push.php`

A new table is made once, in `clonefrom`, and pushed out from there: every
site gets `CREATE TABLE site.Table LIKE clonefrom.Table`, so the same columns
and indexes, empty. It is the pipeline the sites have always used, done by
hand until 27 October 2026.

```bash
clonefrom_push.php --table=UserHiddenHouseAd           # what it would create
clonefrom_push.php --table=UserHiddenHouseAd --apply   # create it
clonefrom_push.php --database=sortwords --apply        # one site, every missing table
```

Nothing is written without `--apply`. It only ever creates: a table a site
already has is left alone however it differs, because a column that disagrees
is `check_schema.php`'s to report and a person's to settle. A site is a
database with an `Entry` table and a `com.<database>.php` configuration, which
keeps out the shared dictionaries and the archived copies kept beside a site
(`revoltlib_live`, `masereelgroup_old`); those it passes over are named in the
report. Runs from a checkout too, with `GGCMS_CONFIG_REPO` and
`GGCMS_WORK_DIR` set, against whatever MySQL that PHP is configured for.

A new column goes the same way since 3 November 2026: one `ALTER TABLE` by
hand on `clonefrom`, then the push, one named column at a time.

```bash
mysql -e "ALTER TABLE clonefrom.TextBody ADD COLUMN SpellCheckImmune tinyint(1) NOT NULL DEFAULT '0' AFTER CharacterCount"
clonefrom_push.php --column=TextBody.SpellCheckImmune           # which sites lack it
clonefrom_push.php --column=TextBody.SpellCheckImmune --apply   # add it
```

The definition is read from `clonefrom`'s `information_schema` -- type,
character set, nullability, default -- and the column goes after the one it
follows there, or at the end when a site lacks that neighbour too. It only
adds, to a site that has the table and lacks the column. There is deliberately
no "every missing column" sweep: `check_schema.php` reports drift that is
explained history as well as drift that is a mistake, and telling them apart
is a person's job. An auto-increment or generated column is refused; add one
of those by hand.

#### `syncdown.php`

A workstation that renders pages or tests changes is only as good as its copy
of the data, and the copy drifts -- content changes, and so does the schema.
On 13 September 2026 a warm on a workstation failed on thirteen pages for a
column its four-day-old copy lacked; the live host lacked it too, but nobody
could tell that without comparing. This refreshes the copy from the host on
demand and compares the schemas as it goes.

It runs on the workstation, from a checkout, and needs no installation and no
configuration repository: ssh access to the host and a local MySQL.

```bash
php syncdown.php --host=***YOUR_SSH_USER***@***YOUR_PRODUCTION_HOST_HERE*** \
    --dumps=/path/to/dumps --mysql=/path/to/mysql --local-port=3306
php syncdown.php ... --database=alldictionaries --apply
php syncdown.php ... --database=masereelgroup --tables=Entry,Description --apply
```

Dry by default: it lists every database on the host with its size and what it
would do. With `--apply`, for each database:

1. `mysqldump` runs on the host with the settings `backup_all_databases.php`
   uses, streamed over ssh into `<dumps>/<db>.sql.gz.partial`
2. the dump must end with mysqldump's `Dump completed` footer, or it is
   thrown away and the previous dump and the local copy are left alone
3. only then is it renamed to `<db>.sql.gz`, one dump kept per database
4. it is imported, which replaces every table the dump carries; a table that
   exists only locally is left in place
5. the host's and the copy's column lists are compared, table names folded to
   lower case because a Windows MySQL lowercases them, and any drift is printed

`alldictionaries` has no site configuration and is synced like any other
database; without it a copy cannot render a definition.

**`--tables` syncs a few tables rather than the database.** A test on a
workstation that mangled `Entry` and `Description` is repaired by syncing those
two; every other local table is left exactly as it was. The dump goes to its own
file, `<db>--tables--Entry-Description.sql.gz`, so the one full dump kept per
database is never replaced by a partial one, and routines and events -- which
belong to the database, not to a table -- stay out of it. Names must be plain
identifiers and anything else is refused before a connection opens.

| Argument | Default | Does |
|---|---|---|
| `--host=` | `GGCMS_SYNC_HOST` | ssh destination |
| `--dumps=` | `GGCMS_SYNC_DUMPS` | where the one dump per database is kept |
| `--database=` | all | only databases whose name contains this |
| `--exact` | off | with `--database=`, only the database of exactly that name (J-417) |
| `--mysql=` | `mysql` | local client binary |
| `--local-host=` / `--local-port=` / `--local-user=` | `127.0.0.1` / `3306` / `root` | the local server |
| `--ssh=` | `ssh` | ssh binary |
| `--apply` | off | actually dump and import |

A local password comes from `MYSQL_PWD`, which the mysql client reads itself,
never from an argument visible in the process list. Every external command is
started with an argument array rather than a shell string: on Windows
`escapeshellarg()` replaces double quotes with spaces, which quietly mangles a
command meant for the remote shell.

### Errors and issues
 — `scripts/internal/errors/`, `scripts/internal/issues/`

| Script | Does |
|---|---|
| `server_errors.php` | Lists logged 500s |
| `server_error_counts.php` | Counts them, grouped |
| `server_error_detail.php` | Newest open 500s with ids and messages; `--id=N` prints one ticket's message and trace |
| `issues_404.php` | Lists logged 404s |
| `server_issue_counts.php` | Counts logged issues |
| `clear_server_errors.php` | Clears the error log |
| `clear_server_error_by_url.php` | Clears errors for one URL |
| `scrub_server_errors.php` | Clears request data from ISE and ISI rows created before a date; dry unless `--apply` |
| `simulate_error.php` | Breaks a page on purpose, eleven ways, and says whether the engine answered it properly -- see below |
| `convert_ise_and_isi_tables.php` | One-off: rolls the ISE and ISI tables up into counted tickets |

Because `index.php` sets `error_reporting(0)`, these logs are frequently the
**only** evidence that anything is wrong. A silently broken page and a working
page look identical from outside.

Both queues are **counted tickets**, not journals. One defect is one row, with
an `IncidentCount` and a first-seen and last-seen date; the individual
occurrences are dates and URLs in `InternalServerErrorInstance` and
`InternalServerIssueInstance`. So a count of 4 tickets and 1,204,000 incidents
is the ordinary shape of a bad week, and the warroom's ticket page lists the
fifty most recent occurrences underneath the defect.

`convert_ise_and_isi_tables.php` converts a host that predates that. It renames
the old table aside, builds the new one beside it and imports the roll-up, so
nothing is destroyed and the conversion is reversible by a rename until you
drop the old table yourself -- it prints the command. Takes one domain, or
`all`; do one small site and read the numbers before `all`.

#### `simulate_error.php`

Raises a real error on a site and checks the answer: the status, the page a
reader gets, and the ticket in the queue. It is for testing the error pages
and the two tables without waiting for something to break.

```bash
simulate_error.php --domain=revoltlib.com --type=all              # every type, nothing written
simulate_error.php --domain=revoltlib.com --type=database --show  # and print the page
simulate_error.php --domain=revoltlib.com --type=404 --record     # write the ticket
```

| Type | Should be | Queue |
|---|---|---|
| `exception`, `error`, `parse` | 500 | `InternalServerError` |
| `compile`, `memory`, `timeout` (fatals no `catch` sees) | 500 | `InternalServerError` |
| `database` (a query on a table that isn't there) | 500 | `InternalServerError` |
| `connection` (the database link is lost) | 500 | none can be written, and PHP's own log says so |
| `404` | 404 | `InternalServerIssue` |
| `user-error`, `warning` | the page carries on | none |

**Nothing is written without `--record`.** With it, the tickets go into the
site's real queue under the script name `simulate_error`, their numbers are
printed, and they are left there. An error that comes back wrong is marked
`WRONG`, and the exit code is 1.

**It refuses on production** unless the site is named a second time,
`--on-production=revoltlib.com`. It is a shell script outside the document
root, so no reader can run it.

Each type runs in its own process, since a fatal ends the one it is in. Two
can't be tested everywhere, and say `not tested`: WSL 1 never enforces PHP's
time limit, and int's PHP 8.1 ends outright when memory runs out. On int, use
the PHP the hosts run, naming it again for the processes it starts:

```bash
GGCMS_PHP=/opt/php85/bin/php /opt/php85/bin/php simulate_error.php --domain=revoltlib.com --type=all
```

`tests/cli/integration/error_simulator.php --local-fixture` runs all of it on
a throwaway site with its own database.

### Database file cache — `scripts/internal/db_cache/`

| Script | Does |
|---|---|
| `enable_db_cache.php` | Enables row-level file caching for a record type |
| `clear_db_cache.php` | Flushes it |
| `check_db_blanks_cache.php` | Checks the blanks file |
| `clear_db_blanks_cache.php` | Clears blanks |
| `clear_db_blanks_file_cache.php` | Clears the blanks file cache |

This is the pre-existing **row-level** cache (`classes/Database/DBFileCache.php`),
gated on `$globals->useDBFileCache()`, distinct from the whole-page cache in
[PageCache.md](PageCache.md). The two are complementary: the page cache stops
requests reaching PHP, the row cache speeds up the ones that do.

### Source — `scripts/internal/source/`

| Script | Does |
|---|---|
| `backup_code.php` | Tars the codebase — all, basics, dependencies, or root |
| `check_drift.php` | What on the host differs from git: changed, missing and extra files, and uncommitted changes in the checkouts |
| `find_test_files.php` | Test, experiment and scratch files left among the code |
| `list_credits.php` | The open-source code GGCMS ships, with versions and licences |

Note `backup_code.php` is a tarball, not a git operation. The host's code
comes from git checkouts at `/opt/ggcms` and `/opt/ggcms-config`; see
[Deployment.md](Deployment.md).

All three new tools are read only: they report and never change or delete a
file.

**Drift**

~~~bash
check_drift.php                          # the host, every group
check_drift.php --group=changed,extra
check_drift.php --limit=0                # every path, not the first 50 a group
check_drift.php --json
~~~

The files the host should hold under `/usr/lib/ggcms`, `/etc/ggcms` and
`/var/www/html` are the two checkouts' tracked files, the configuration
repository's laid over the engine's, as `bin/deploy.sh` copies them. Each
deployed file is compared by git's blob hash, so nothing in the checkouts is
read. The groups are:

* **changed:** in git, but different on the host.
* **missing:** in git, not on the host.
* **extra:** on the host and in neither repository. The page cache, the
  stylesheet builds, the data-volume link and secrets don't count
  (`SourceDrift::extraAllowed()`).
* **local:** uncommitted changes inside a checkout, which `git pull
  --ff-only` would refuse to go past.

`--root=`, `--checkout=` and `--config-checkout=` point it elsewhere: on int,
`--checkout=/mnt/e/GGCMS --config-checkout=/mnt/e/GreenGluonCMS_Unhireable`.
It exits 1 when anything differs.

**Leftover files**

`find_test_files.php` reads the deployed trees on a host, or both repositories
from a checkout (`--root=a,b` for others). It names a code file whose name
holds a word such as test, experiment, beta, scratch, old, tmp or draft, or
says "working copy" or "copy of". It also names a `.bak`, `.orig` or `~`
copy, and a file whose first lines say experimental, scratch, throwaway or
"do not deploy". Words are whole words, so `holdoffhunger` isn't "old".
`tests/`, `vendor/` and generated trees aren't read, and
`LeftoverFiles::knownFiles()` lists real files that only sound like
leftovers. It exits 1 when it names any.

**Credits**

`list_credits.php` lists what ships, from four sources:

* every `composer.lock`;
* the banner comments of each `dep/` library composer doesn't manage;
* JavaScript under the document root whose opening comment names a
  copyright, licence or version;
* the `OFL-*.txt` files beside the web fonts.

`--all` adds the test tooling. A version or licence the code doesn't state is
shown as `-`, not guessed.

### Entries — `scripts/internal/entries/`

| Script | Does |
|---|---|
| `apply_translation_review.php` | Applies reviewed translation corrections to `EntryTranslation` |
| `apply_spellcheck_fixes.php` | Applies reviewed AI Workers spellcheck fixes to `TextBody` |
| `check_titles.php` | Titles, list titles and codes that look wrong, each with why; reads only |
| `modify_entry.php` | Drives `modify.php` from a shell — creates and edits entries |
| `add_code_reservations.php` | Adds `EntryCodeReservation` rows from a file, so old addresses that never passed through the belt lead to their entries |
| `import_academic_references.php` | Imports the reference worker's citations into `AcademicReference` |
| `import_entries.php` | Drives `importer.php` from a shell -- new entries, changes and deletions from a file, with a report of every row |
| `transfer_entry.php` | Drives `transfer.php` from a shell -- moves one entry, with everything beneath it, and reserves its old paths |

Except for `check_titles.php`, these write content, and none of them may ever
be scheduled. They change what visitors read.

`check_empty_fields.php DOMAIN` reads Entry and the site's enabled child
tables. It reports entry coverage and filled and blank row counts for content
columns, with a short preview of the most frequent nonblank value. It treats
a repeated constant as a candidate for review. Filter by `--table`,
`--field`, or `--min` missing entries or rows. Use `--all` to include fully
used rows.

**Chapter candidates**

~~~bash
find_chapter_candidates.php example.com --limit=50
find_chapter_candidates.php --all --limit=50 --json
~~~

Read only. Scans one configured domain or every configured site, streaming
one text body at a time. Excludes entries with any assigned child, even
non-chapter children, to avoid proposing another split. Each body of at least
40,000 characters after markup removal and whitespace normalisation scores
one point per 10,000 characters (up to 60), two per distinct heading (up to
20), three more per numbered marker (up to 15), and five for a contents
label or five page references in the first 8,000 bytes. Heading evidence
includes h1 to h4, numbered chapters, parts and books, and standalone upper
case Roman numerals. Page references can be mistaken for dates.

Ten results per site by default. Ties favour longer bodies then lower body
IDs. The console previews headings. JSON emits one object per site with
the full heading list and possible contents entries separately. Confirm
each boundary by reading the text before using chapterify.php separately.
No writes, splits or automatic recommendations to publish.

`check_orphan_entries.php DOMAIN [--summary]` reports entries without an
assignment, entries with a nonzero missing parent, and broken `Entryid`
references by child table. The full report lists the entry ID, title and code.
Both modes read the database without changing it.

`check_associations.php` reports unhealthy `Association` rows, on one site or
all. Nothing checked them before: the Edit page offers as choices whatever
Types and SubTypes are already in the table, so a blank or a misspelling, once
saved, is offered back to every editor after it.

```bash
check_associations.php --site=examplelib             # one site (or --site=a,b)
check_associations.php --all --summary               # counts per site per problem
check_associations.php --all --json                  # one object per site
```

With neither `--site` nor `--all` it prints its usage. For each site it
reports a blank Type; a blank SubType where the Type needs one; an unknown
pair, naming the known pair it resembles when it differs only by case or
surrounding spaces; an `Entryid` that names no entry; and an exact duplicate
(same `Entryid`, `ChosenEntryid`, Type and SubType as an earlier row). Each
finding gives the association id, the pair, and both entries' ids, titles and
codes. Sites with no associations share one line. A `ChosenEntryid` that
names no entry is `check_orphan_entries.php`'s to report, not this tool's.

The good pairs are configuration: `AssociationPairs()` in
`etc/ggcms/clonefrom/associations/pairs.php`, a map from each Type to the
SubTypes it takes, where an empty string means the Type is complete without
one (its rows are counted as `healthy with no SubType`, not flagged). A site
adds its own pairs at `etc/ggcms/<reverse-dns>/associations/pairs.php`, in
`AbstractGlobals_Associations_pairs_override`. Each site's list is read in its
own php process, because every override declares the same class name.

Read-only: it runs `SELECT` and never fixes. A repair is a file for
`import_entries.php`, applied separately.

```bash
apply_translation_review.php earthfluent.com --lang=es --limit=20
apply_translation_review.php earthfluent.com --lang=es --limit=20 --apply
```

**Dry by default.** Without `--apply` it prints the corrections it would make
and touches nothing. Run it dry, read the list, then run it again.

| Argument | Default | Does |
|---|---|---|
| *(first)* | asked for | The domain, as every tool here takes it |
| `--lang=` | `es` | Which language file to read |
| `--limit=` | `20` | How many records to attempt |
| `--store=` | `Development/TranslationReview/<lang>.txt` | Where the review file is |
| `--apply` | off | Actually write |

`--store` exists because `Development/` is in the repository and not in the
deployed tree — deployment copies `usr/`, `etc/` and `var/` to `/`, and the
review files never travel. Point it at a checkout, or at a file you have copied
across.

Two things it refuses to do. A record whose `current` value no longer matches
the live row is **skipped and reported**, never overwritten — that row was
edited after it was reviewed, and the edit is newer evidence than the review.
And a record already marked `shipped` is skipped, so running it twice is safe.

After a successful `--apply` it marks those records `shipped` in the store, and
flushes the page cache for the domain. It passes the domain to `FlushDomain()`
explicitly, because the engine's own path reads `$_SERVER['HTTP_HOST']`, which
does not exist in a shell — see [PageCache.md](PageCache.md).

#### `check_titles.php`

~~~bash
check_titles.php --site=revoltlib                  # every check, ten lines each
check_titles.php --site=revoltlib --check=lost-letters,code-length --all
check_titles.php --all-sites                       # counts only, every site
~~~

Read only: every query is a `SELECT`. It lists the entries whose title, list
title or code looks wrong, each with why. A finding is a suspicion, and a
person decides; a fix goes in as an import file.

| Check | Names |
|---|---|
| `trailing-article` | "Hemp Report, The", with or without a bracket or a colon after it, and a title that ends in "the" or "an". List titles aren't read: there it is right |
| `subtitle-in-title` | A colon, or a full stop between sentences, that should split the title. Titles whose subtitle is filled are counted, and listed with `--with-subtitle` |
| `title-in-body` | A text whose first line or lines are its own title, with its subtitle or its "by" line or neither. A first sentence that starts with the title's words isn't one |
| `numbered-chapter` | "Chapter 01". `audit_number_padding.php` plans the fix |
| `curly-quotes` | Curly quote marks and apostrophes in list titles |
| `empty-list-title` | List titles left blank |
| `code-length` | Codes longer than `MaxEntryCodeLength()`, blank, or holding anything but small letters, digits and single hyphens between words. The site's first entry, whose code is the domain, is let by |
| `author-in-title` | A title that holds its own author's name, or the part of it their list title files them under: "Kropotkin to Lenin" |
| `lost-letters` | Letters an old character set conversion lost: "Le?n", or a title cut off at the letter, "Ricardo Flores Mag" |

Titles, list titles, subtitles and texts are read as a page shows them, their
HTML entities decoded once: `&ldquo;`, `&#8220;` and `&#147;` are curly quotes,
`&quot;` is a straight one, and `&nbsp;` alone is blank. Codes are read as
stored.

`MaxEntryCodeLength()` is in `clonefrom.php`, 80, and a site's own globals can
override it. 80 is the most the code generator writes: 70, and a birth and
death year. `--max-code-length=N` tries another. Nothing refuses a longer code.

**`lost-letters` and real questions.** A question's "?" follows a word and
stands before a space or the end, so a "?" anywhere else is reported. After a
word it is reported only when the code has the letter: "Jos?" with `jose`. A
title counts as cut short when its list title or its code goes on where it
stops, or when a bracket never closes. A title whose list title and code were
cut in the same place can't be seen here.

`--published` leaves out unpublished entries. It exits 1 when something wanted
couldn't be read, not when it finds anything.

#### `apply_spellcheck_fixes.php`

```bash
apply_spellcheck_fixes.php revoltlib.com --store=/mnt/e/AIWorkers/data/tasks/task-2.review/fixes.tsv
apply_spellcheck_fixes.php revoltlib.com --store=/mnt/e/AIWorkers/data/tasks/task-2.review/fixes.tsv --limit=100000 --apply
```

The store is the `fixes.tsv` that the AI Workers' `ggcms_spellcheck/export_fixes.py`
writes from a reviewed task: one line per approved fix, with the letters either
side of the typo in the sentence it was judged in. Dry by default, `--limit`
20, `--apply` to write, exactly as `apply_translation_review.php`.

The dump the spellcheck read is older than the site, so `SpellcheckFix` changes
an occurrence only when it stands alone, sits outside every tag, and the letters
around it (tags stripped, entities decoded, a–z and 0–9 only) still match the
reviewed sentence. Exactly one occurrence may match; none or several and the fix
is **skipped and reported**. A text marked Spell Check Immune is never touched.
The fix takes the case the word had in the text unless the reviewer wrote a
capital, so a slip that opens a sentence stays capitalized.

Each text is written once, with `WordCount` and `CharacterCount` set the way
`modify.php` sets them. After `--apply` every line attempted is marked `shipped
<date>` or `skipped: <reason>` in the store, and the page cache is flushed for
both hostnames, as above.

#### `add_code_reservations.php`

```bash
add_code_reservations.php revoltlib.com --reservations=reservations-revoltlib.tsv --limit=0
add_code_reservations.php revoltlib.com --reservations=reservations-revoltlib.tsv --limit=0 --apply --keep-cache
```

Dry by default, twenty rows by default (`--limit=0` for every row). The belt
writes a reservation only as a side effect of changing an entry's code: its old
code, and the old path of it and each child. An old address that never passed
through the belt (RevoltLib's old URL style, or a chapter whose book was renamed
before children were reserved too) has nothing to lead it anywhere, so it 404s.
This writes the row the belt would have written: `Entryid`, `Assignmentid`,
`Code`, with both dates stamped.

The file is tab-separated with a header naming `Entryid` and `Code`, and
optionally `Assignmentid` (needed only when the entry has more than one place).
A code is the old path decoded and without its leading slash,
`anarchism/notes-[feb-1887]`; a script on the end is dropped. Each row is one of:

| Outcome | Means |
|---|---|
| `insert` | written with `--apply` |
| `same` | already reserved for this entry; a second run is all `same` |
| `taken` | reserved for another entry; never moved |
| `live` | a bare code that is some entry's current code, which the matching-code redirect already answers |
| `repeated`, `bad id`, `bad code`, `no entry`, `no assignment`, `which assignment` | refused, and said |

No page changes, so the page cache is never flushed, and `--keep-cache` is
accepted but does nothing. Every id written is printed, so a run can be undone row
for row. J-249 made it for RevoltLib's old addresses.

#### `import_academic_references.php`

```bash
import_academic_references.php earthfluent.com --citations=task-47.results.citations.jsonl --limit=5000
import_academic_references.php earthfluent.com --citations=task-47.results.citations.jsonl --limit=5000 --apply
```

Dry by default. Reads a citations file the reference worker writes beside its
results (`E:\AIWorkers\data\tasks\task-<id>.results.citations.jsonl`), one
JSON line per citation in `AcademicReference`'s field names, and writes one row
per entry and book: new citations inserted, changed ones updated, identical ones
left alone, so a second run changes nothing.

The book is named by its entry's `Code` under the Reference branch, the child
coded `reference` of the site's root. It makes citations, never books: the book
entries are made first, through `modify.php`. A citation whose entry or book is
not on the site is skipped and listed.

A historical citation (J-952) is the same record with a `Heading`, a `WriteUp`
and a `Quote`, and it names its source by entry id: `"ReferenceEntryid": 1560`
in place of `ReferenceCode`, because the text that discusses a work is an entry
anywhere in the site's own library. That entry must be on the site already and
can't be the entry the citation is about. A site with no Reference branch can
take only these.

It may also give a `Priority`: 1 shows first on the entry's page, 2 next, and
0 or none given is no priority, shown after those that have one. The page
shows eight and `citations.php` the rest, so the priorities choose the eight.

```bash
import_academic_references.php revoltlib.com --citations=batch-1.jsonl --verdicts=mentions --limit=100
```

| Argument | Default | Does |
|---|---|---|
| *(first)* | asked for | The domain |
| `--citations=` | none | The JSON lines file |
| `--verdicts=` | `supports` | Which verdicts to take, comma-separated; a book that disagrees is review material |
| `--limit=` | `20` | How many citations to attempt |
| `--apply` | off | Actually write, then flush the site's page cache and purge Cloudflare's |
| `--keep-cache` | off | With `--apply`, leave the page cache and Cloudflare's alone |

Applying flushes the whole site's page cache, as `apply_translation_review.php`
does. On a big site that is a cold cache, so on production import on Fumiko,
warm there, and ship the tables and pages together (see `E:\AIWorkers\ship\`).

#### `import_reference_books.php`

```
import_reference_books.php revoltlib.com --books=books.jsonl
import_reference_books.php revoltlib.com --books=books.jsonl --limit=200 --apply
```

Dry by default. Makes the books of the Reference branch, the child coded
`reference` of the site's root, from a file of JSON lines: `Code`, `Title`,
`Subtitle`, `Authors`, `Editors`, `Translators`, `Publisher`, `Edition`, `Year`
and `ISBN`. Each book is one entry and one `Publication` row, a catalog card for
a book the site cites and does not hold; it never carries the book's text. A
site with no Reference branch gets one on the first applied run. A book is known
by its code under the branch: new ones are inserted, changed ones updated,
identical ones left alone. `import_academic_references.php` then cites a book by
that code, as `"ReferenceCode"`.

#### `modify_entry.php`

```bash
modify_entry.php earthfluent.com --path=/ --field=Title=Updates --field=Code=updates
modify_entry.php earthfluent.com --path=/ --field=Title=Updates --field=Code=updates --apply
```

Dry by default, like everything else here.

It reimplements nothing. `modify.php`'s belt -- `traits/scripts/ChangeRecords/`,
shared since November 2026 with `importer.php` -- is the set of rules that exist in no
other place — how an entry and its assignment are created together, how child
records attach, and how a date before the year 1000 is stored at all when MySQL
`DATETIME` cannot hold one. That encoding lives in `ChangeRecordsPrepare`'s
`PrepareRecordForSaving_EventDate()` and is decoded in `traits/GGCMSDateFormat.php`; a second implementation of it would go
wrong eventually, and silently.

So this makes the shell look like a request instead. It populates `$_SERVER` and
`$_POST`, constructs a `Handler` the way `index.php` does, and calls
`HandleRequest()`. The ordinary path runs, and every quirk comes with it.

`--path` is the entry, exactly as it is in a browser. The last segment of a URL
names the script and everything before it is the entry graph, so `--path=/a/b/c/`
edits the entry at `/a/b/c/` and needs nothing else to identify it.

**On authentication.** `modify.php` is `IsSecure` and `RequiresLogin`, so
`Authenticate()` wants a session this process does not have. Rather than store a
password on the host, the tool sets `access` directly — see
`EntryModifier::grantAccess()`, which carries the reasoning. In short: whoever
runs this already has a shell, and a shell is more power than any web login. The
login gate stops remote visitors; it is not a second lock on someone already
inside.

| Argument | Default | Does |
|---|---|---|
| *(first)* | asked for | The domain, as every tool here takes it |
| `--path=` | asked for | The entry, or for a creation its **parent** |
| `--user=` | none | `ADMIN`, or a user id. Required to save |
| `--field=` | none | `Name=Value`, repeatable. `Name[]=` for array fields |
| `--fields-json=` | none | A file of fields, files and clears, for a program to post |
| `--file=` | none | `Image[]=/path/to/picture.jpg`, repeatable. Uploads an image |
| `--clear=` | none | Drop a record type before applying fields |
| `--action=` | `Save` | The verb posted to `modify.php` |
| `--dump-form` | off | Print the entry's form as JSON and stop |
| `--apply` | off | Actually write |

**Run it under plain `php`.** Since the 22.04 upgrade that is Ubuntu's own 8.1,
with `intl`, `zip`, `mysqli` and, from 21 September 2026, `imagick`. The tool
loads the whole engine, so a missing extension is a fatal rather than a warning
-- or worse: without `imagick` a Save wrote the Entry row, died part-way through
the image fields, and left an entry with no Assignment and so no path.
`/usr/bin/php8.0` is a leftover of the old PPA that nothing updates; do not
use it.

**Saving needs somebody to save as.** Pass `--user=ADMIN` for the administrator
account or `--user=<id>` for a particular one. Without it the tool refuses,
because `modify.php` will not save for nobody — and that is correct.

`ADMIN` is refused on a site with more than one administrator, rather than
guessing which of them the work belongs to; yallhearingthis has two. Name one
with `--user=<id>`. Until 18 October 2026 that failed on every site: the lookup
joined `UserAdmin` and asked for a bare `id`, which MySQL refused as ambiguous,
and the dump came back as an empty form.

##### Creating an entry

`--path` names the **parent**. A `Save` reads back the parent's **Add** form --
"Add Child to Current Entry", empty but for its defaults -- and an `Update`
reads the **Edit** form, filled with the entry as it stands. Reading the Edit
form for a Save once copied the parent's quote, description and picture into
every new child, so the two are kept apart. The new child is filed beneath the
parent, and the parent is left alone:

```bash
php modify_entry.php masereelgroup.com --path=/books/ --user=ADMIN \
  --field='Title=Arc Lamps' --field='Code=arc-lamps' --field='Publish=1'
```

That adds `/books/arc-lamps/` beneath `/books/` and does not touch the Books
entry itself. It is worth confirming that afterwards rather than assuming it:
the parent's `LastModificationDate` should be exactly what it was.

A checkbox the form ticks by default, such as `subtitle-smart-title-case`, is
switched off by posting it empty (`--field='subtitle-smart-title-case='`), which
is what a browser does by leaving it out.

##### Array fields need their brackets

A name ending in `[]` is an array field, and most of the interesting ones are.
The textbody is `Text[]`, and `textbody_Source[]` and `textbody_Language[]`
carry the matching positions:

```bash
php modify_entry.php masereelgroup.com \
  --path=/books/arc-lamps/ --user=ADMIN \
  --field='Title=Original, French Scans' \
  --field='Code=original-french-scans' \
  --field='Publish=1' \
  --field='Text[]=<p>See https://archive.org/details/LampesAArc</p>' \
  --field='textbody_Source[]=' \
  --field='textbody_Language[]=en'
```

Write `Text=` instead of `Text[]=` and the field posts as a scalar, which
`modify.php` never reads. Nothing is written, and the tool still reports success
— because nothing went wrong, the field simply was not there.

**The dry run is how you catch it.** An array field prints as `[n value(s)]` and
a scalar prints its value bare. Read that list before adding `--apply`:

```
  Title                  Original, French Scans
  Text                   [1 value(s)] <p>See https://archive.org/details/...
```

A successful save clears the page cache for every page the change touches and
names the files it removed — see [PageCache.md](PageCache.md).

##### From a program: `--fields-json`

A transcript runs to thousands of characters, with newlines and both kinds of
quote, and every shell between a caller and PHP wants to reinterpret some of
them. A file carries it untouched:

```json
{"fields": {"Title": "Sonar", "Text": ["<p>...</p>"], "textbody_Language": ["en"]},
 "files": {"Image": ["/mnt/e/pictures/sonar.jpg"]},
 "clear": ["Image"]}
```

A list is an array field, so the brackets `--field` needs are implied. A
`--field` on the command line beats the same name in the file, so a person can
override one value without editing it. The YallHearingThis filler in
`E:\AIWorkers\yallhearingthis` posts every record this way, through
`wsl --exec`, which skips the shell altogether.

##### Images: `--file`

`--file=Image[]=/path/to/picture.jpg` uploads a picture, positionally: the nth
file belongs to the nth `image_Title[]`, and `--file=Image[]=` leaves a slot
without one. The file is copied into the temporary directory first and the
copy is what modify.php files away, so the original stays where it was.

modify.php stores an upload with `move_uploaded_file()`, which refuses anything
PHP did not receive in the request's POST -- the point of it, and why the shell
could not attach an image before. It now goes through `ChangeRecordsSave`'s
`MoveUploadedFile()`, which asks the handler `IsCLIUpload()` first. Handler
always answers no; CLIHandler answers yes for exactly the paths EntryModifier
staged, and those alone are moved with `rename()`. Every web request still
meets `move_uploaded_file()`. The method sits just above `DeleteFiles()`, inside
the stretch of `ChangeRecordsSave` the `image-upload-move` regression lifts out and runs.
Handler also answers yes for the images `importer.php` takes out of an uploaded
zip, which it vouches for by path with `VouchForUpload()`.

#### `transfer_entry.php`

```bash
transfer_entry.php earthfluent.com --path=/spanish/nouns-animals/ --to=75870 --user=ADMIN
transfer_entry.php earthfluent.com --path=/spanish/nouns-animals/ --to=75870 --user=ADMIN --apply
```

`transfer.php` from a shell: the entry at `--path` moved beneath the entry
`--to` names by id, with everything beneath it. Like `import_entries.php` it
reimplements nothing -- it posts the transfer form to the real
`transfer.php`, so the guards are the page's own (no missing parent, no
move under itself or its descendants, no parent that already has the code),
and the old paths of the entry and of everything filed directly beneath it
are reserved. `--user=ADMIN` stands in for a password: a shell on the host
can already do anything.

Without `--apply` it prints what it would do and posts nothing, since
`transfer.php` has no preview of its own. It exits 1 when the move is
refused. For many moves at once, use `import_entries.php` with `Entry_id`
and a parent column instead.

#### `import_entries.php`

```bash
import_entries.php earthfluent.com --file=es-fill.tsv --user=ADMIN
import_entries.php earthfluent.com --file=es-fill.tsv --user=ADMIN --limit=0 --apply
```

`importer.php` from a shell. The page is the manual -- every header, every
format, worked examples -- so read `/importer.php` on any site once; this is
how the same importer runs over a file too big to upload or under `nohup`.

Like `modify_entry.php`, it reimplements nothing: the file is staged as an
upload, a request to `importer.php` is made, and the report it builds is
printed. Every row is saved by the belt `modify.php` uses
(`traits/scripts/ChangeRecords/`), so an import gets the same cleansing,
validation, date encoding and code checks, and an update files every old value
in `RecordChange` exactly as an edit does. Imports through anything else have
left no history at all; EarthFluent's courses were made that way.

**Preview by default.** A preview runs every row through the belt and stops it
just before saving. `--apply` imports. Run it dry, read the report, then run it
again.

| Argument | Default | Does |
|---|---|---|
| *(first)* | asked for | The domain |
| `--file=` | none | `.tsv`, `.csv`, `.json`, `.jsonl`, `.xlsx`, or a `.zip` holding one of those and its images |
| `--images=` | none | A `.zip` of images, beside a file that is not already in one |
| `--table=` | `Entry` | What a row is, and what a header with no table in it belongs to |
| `--user=` | none | `ADMIN` or a user id. Required even for a preview: `importer.php` is admin-only |
| `--limit=` | `20` | How many rows to attempt; `0` for all |
| `--only=` | every row | Print only these outcomes, comma-separated: `--only=Error,Skipped` |
| `--report=` | none | Also write the whole report to this file |
| `--apply` | off | Actually write, then flush the site's page cache for both hostnames |
| `--keep-cache` | off | With `--apply`: leave the page cache alone. For a small change to a large site, where a cold cache costs more than a few stale pages; re-render each changed page afterwards with `warm_page_cache.php --url=` |

It exits 1 when the report holds an error, so a caller can tell.

**The report** says, for every row, exactly what it did: `New record`,
`Updated old record`, `Deleted old record`, `Unchanged`, `Skipped` (a twin
title, or a `Current_` guard the record no longer matches), `Error` (with every
reason the belt gave), or `Not attempted` (past `--limit`).

**The header** is `Table_Field` -- `Entry_Title`, `Tag_Tag`,
`EntryTranslation_Language` -- and every column is optional. A row with an id
(`Entry_id`, `Tag_id`) changes that record; without one it makes a new one; a
`Delete` of `Y` or `YES` deletes the record the row names by its id. Rows are
gathered into entries by `Entry_id`, then `Entry_Identifier` (a name of the
file's own, never stored), then title beneath the same parent, so five rows
with one identifier are one entry with five tags. A new entry is filed by
`Entry_ParentPath`, `Assignment_Parentid` or another row's
`Entry_ParentIdentifier`. `Current_<header>` guards an update with the value
the field must still have; `CurrentBlank_<header>` of `Y` guards it as still
empty. On a row adding a new child record (no `Description_id`), a
`CurrentBlank_` guard skips the row if the entry already has a record of
that kind with the field filled, so a description is never added beside one
already there, nor beside one any other row of the same file adds or
fills (that is an error, whichever row carries the guard); a `Current_` guard with a value is an error there,
since a new record has no current value. A header nobody knows refuses the whole
file, by name.

**Running it twice is safe.** A new entry whose parent already has one titled
alike is skipped and its twin named, and the twin then answers for the row's
`Entry_Identifier`, so the rows beneath it are checked against what is already
there. A second run finishes what a first one left undone.

**An update cannot damage what it does not name.** The entry's records are
read as the Edit form reads them and posted back with the file's changes laid
over them. Before writing, it is ridden once with the belt stopped at Prepare,
and if anything outside the tables the file named would change, the entry is
refused and the change listed. Then it is ridden for real.

On production, import on Fumiko first, warm there, and ship the tables and
pages together, as the other importers here do.

### Images — `scripts/internal/images/`

| Script | Does |
|---|---|
| `scan_images.php` | Reconciles the image tree against the `Image` table; changes nothing |
| `check_image_compression.php` | Runs the quality search and reports what re-encoding would save; writes nothing |
| `compress_images.php` | Re-encodes JPEGs in place |
| `shrink_images.php` | Scales named files down to a ceiling and rewrites their stored dimensions |
| `backup_images.php` | Copies the image tree to the mounted volume, with a manifest |
| `restore_images.php` | Puts back what differs from a backup |
| `repair_image_filenames.php` | Corrects rows that name a file under the wrong name |
| `check_orphan_images.php` | Classifies files no `Image` row names; reads only |
| `check_image_references.php` | Checks `Image::N` markup against the images each entry has |
| `check_image_files.php` | Opens the files: empty, not an image, cut short, GIFs, counts by type; and images without a title, description or tags; reads only |
| `export_image_candidates.php` | Packages the files worth compressing, for another machine |
| `compress_export_locally.php` | Compresses such a batch; runs anywhere with cores |
| `import_compressed_images.php` | Re-checks returned files and installs the ones that pass |
| `export_upscale_candidates.php` | Packages the originals too small to be worth looking at, for a machine with a GPU |
| `upscale_export_locally.php` | Upscales such a batch with Real-ESRGAN; runs anywhere with Vulkan |
| `import_upscaled_images.php` | Re-checks returned originals, remakes their standard and icon, rewrites the dimensions |

The images are the largest thing on this host and the only large thing with no
other copy of it. `/srv/ggcms` is 6.0 GB, of which revoltlib's image directory
is 5.3 GB, and 957 files hold 4.08 GB of that — one 38 MB Flickr original among
them. On 7 September 2026 those files served 4.6 GB of traffic in thirteen
hours, on one vCPU shared by seventeen sites.

**The database backups do not contain any images.** They contain `Image` rows,
which are filenames and dimensions. Every one of these tools is built around
that fact.

#### Three facts about the tree

**The path is derived, not stored.** `Image.FileDirectory` holds four
characters and the URL splits them into four directories, so `cmot` is
`/image/c/m/o/t/`. Nothing stores the full path, so a tool that wants to find a
file has to know the rule.

**One row is three files.** `FileName` is the original, `StandardFileName` the
mid-size, `IconFileName` the thumbnail, and on revoltlib all 2,496 rows carry
all three. Any count that treats a row as a file is wrong by a factor of three.

**The stored dimensions are the rendered dimensions.** `PixelWidth` and its
siblings are printed straight into the `img` tag. So these tools may re-encode
a file and may never resize one — a resize makes every stored dimension a lie
and the page keeps rendering at the old size against a smaller image. The
compressor measures the file it just wrote and throws the result away if the
dimensions moved.

#### `scan_images.php`

```bash
scan_images.php revoltlib.com                      # weight, orphans, missing
scan_images.php revoltlib.com --check=orphans      # one check
scan_images.php revoltlib.com --min-size=5M        # only the heavy files
scan_images.php revoltlib.com --check=dimensions --limit=200
```

| Check | Finds |
|---|---|
| `weight` | where the bytes are, by variant and by individual file |
| `orphans` | files on disk that no `Image` row names |
| `missing` | rows whose file is not on disk |
| `dimensions` | stored dimensions against the actual image |

`dimensions` is not in the default run because it shells out to `identify` once
per file against a tree of nine thousand. Ask for it by name and it honours
`--limit`, which defaults to the fifty largest.

The reconciliation is exact rather than heuristic: every filename the database
expects is derived from `FileDirectory` and the three filename columns, so a
file is an orphan because no row names it, not because its name failed to match
a pattern.

An orphan is not necessarily rubbish. Older sites have stage variants and
hand-placed files predating the `Image` table, so the tool counts them and says
nothing about what to do with them.

#### `check_image_compression.php` and the quality search

```bash
check_image_compression.php revoltlib.com --min-size=2M --limit=20
check_image_compression.php revoltlib.com --target=43     # stricter
```

The idea is the one `jpeg-recompress` uses: re-encode at several qualities,
measure each against the original, and keep the smallest file that still clears
a fidelity threshold. A flat woodcut settles far lower than a noisy photograph
and neither has to be guessed at. `jpeg-recompress` is not packaged for Ubuntu
20.04 and building it pulls in mozjpeg, so the search is implemented here on
ImageMagick, which is already installed.

**The metric is PSNR, and that was measured rather than assumed.** This
ImageMagick has no SSIM — 6.9.10 offers AE, Fuzz, MAE, MEPP, MSE, NCC, PAE,
PHASH, PSNR and RMSE. PHASH was tried first and is unusable: against a 38 MB
scan its distance ran 0.03 at quality 95, 1.43 at 90, 0.17 at 80, 4.36 at 75
and 0.33 at 60. Not merely noisy but non-monotonic, so a search would have
called quality 60 acceptable and quality 90 not. A perceptual hash answers "is
this the same picture", which is a different question.

**The comparison is a full-resolution crop, not a downscale**, and that was
also measured. `compare` holds both images decoded and this host has 2 GB; a
7360x4912 scan is 36 megapixels and the first calibration died with "cache
resources exhausted" on every quality step. Downscaling both sides fixed the
memory and ruined the signal — across quality 85 down to 65 the whole PSNR
range was 1.8 dB. Comparing a 1200px centre crop at full resolution separates
the same range by 3.4 dB, because it keeps every artifact at the size it will
actually be stored.

The crop is taken in the read specification — `convert 'file.jpg[1200x1200+X+Y]'`
— which never materialises the whole image. On the 36-megapixel scan that is
48 MB of peak RSS and 2.2 seconds, against a full decode that could not
complete at all.

Measured on one 3024x4032 scan, which is where the 41.0 dB default comes from:

| Quality | Bytes | PSNR |
|---|---|---|
| 95 | 2,925,161 | 52.88 |
| 90 | 2,313,263 | 43.34 |
| 85 | 1,838,903 | 41.88 |
| 80 | 1,521,203 | 41.20 |
| 75 | 1,315,074 | 40.30 |
| 70 | 1,207,991 | 39.95 |
| 65 | 1,108,977 | 39.42 |
| 60 | 1,017,026 | 38.75 |
| 50 | 901,415 | 37.94 |

**Some files are simply refused, and the tools say so.** ImageMagick's
`policy.xml` on this host caps area at 128 megapixels, with memory at 256 MiB,
map at 512 MiB and disk at 1 GiB. Two of masereelgroup's woodcut scans are 142
and 145 megapixels and come back instantly with `cache resources exhausted` and
11 MB of RSS — a refusal, not an exhaustion. A 109-megapixel scan clears the
area cap and then wants roughly 870 MB decoded, which exhausts the rest.

Those limits are not the enemy. They are what stops one `convert` claiming more
than a gigabyte on a box with two, while Apache serves seventeen sites. So the
tools report the file and leave it alone rather than raising the policy, and
they distinguish `over-imagemagick-area-policy`, `over-imagemagick-limits`,
`out-of-disk` and `encoder-failed`, because reporting all four as one status
sends somebody hunting a bug that is not there. Check with:

```bash
identify -list resource
```

The search is a binary search, about six encodes per file rather than the forty
a linear sweep would take. It never encodes above the source's own quality —
raising a quality-60 file to 82 makes a larger file that has recovered nothing
— and it discards a result that came out no smaller.

The checker and the compressor share one encode function, so the sizes reported
are the sizes that would be installed, not an estimate of them.

The projected total for files beyond the sample is labelled an extrapolation
because it is one. Files are tested largest first and large files compress
proportionally better, so the measured rate is the optimistic end.

#### `compress_images.php`

```bash
compress_images.php revoltlib.com --min-size=2M            # dry
compress_images.php revoltlib.com --min-size=2M --apply
```

The only tool here that changes what visitors are served. Dry by default, and
built around three refusals.

**It refuses to run without a backup.** `--apply` does nothing unless a backup
exists for the domain, because a bad run with no backup is a permanent loss of
somebody's archival scans. The message names the command that fixes it.

**It refuses to change dimensions.** Nothing passes `-resize`, but intent is
not a guarantee: the written file is measured before it replaces the original,
and a result whose dimensions moved is thrown away and reported.

**It refuses to compress the same file twice.** This is the one that would have
gone unnoticed. A second run over an already-compressed tree sees a quality-80
file, searches below it, finds 72 acceptable and re-encodes — and JPEG
generation loss is cumulative and invisible one step at a time. So every file
written is recorded in a ledger with the hash of what was written, and a file
whose hash still matches its entry is skipped. Restore or edit the file and the
hash stops matching and it becomes eligible again, which is right in both
directions. `--force` overrides this and should not be routine.

The ledger is `compressed.tsv` in the domain's backup directory.

Writes are atomic within the filesystem: the encode goes to a temporary file
beside the original and is renamed over it, never copied over it.

**Never schedule this one.** It changes what visitors see, like
`modify_entry.php`.

#### `shrink_images.php`

```bash
shrink_images.php masereelgroup.com                 # dry: every named file over 1000x1000
shrink_images.php masereelgroup.com --max=1000 --apply
```

The one image tool that resizes. A site that keeps its archival scans
elsewhere -- masereelgroup.com links every book to archive.org -- has no reason
to serve a 12,000-pixel original, and on 16 September 2026 fourteen of them were
46.7 MB of its 54.1 MB tree. They became 2.2 MB.

It scales every file an `Image` row names, in any variant, down to fit within
`--max` by `--max`, and writes that variant's two dimension columns from the file
as written. That is what the other tools refuse to do and why: the stored
dimensions are the rendered ones, so this tool owns both halves. A result still
over the ceiling, or whose aspect ratio drifted more than a percent, is thrown
away. Orphans are not touched.

`--apply` refuses without a backup, for a stronger reason than the compressor's:
a backup is the only full-resolution copy left on the host. Take one with
`backup_images.php DOMAIN --min-size=0 --apply` first.

The `UPDATE` bypasses the ORM, so it invalidates the `Image` row cache itself.
Flush the domain's pages after, not before.

#### `backup_images.php` and `restore_images.php`

```bash
backup_images.php revoltlib.com --min-size=1M --apply
restore_images.php revoltlib.com --list
restore_images.php revoltlib.com                      # what has changed
restore_images.php revoltlib.com --apply              # put it back
restore_images.php revoltlib.com --file=c/c/6/k/627-x.jpg --apply
```

A backup is a directory of files, not a tarball. A tarball is smaller and
tidier and it is the wrong choice: restoring one file out of a 5 GB tar means
reading most of the tar, and the overwhelmingly likely restore is the one file
that came out wrong, not all nine thousand.

Backups live on `/mnt/nyc01`, never the root disk. Root is 25 GB with about
8 GB free and revoltlib's images alone are 5.3 GB, so a backup written beside
them fills the disk that serves all seventeen sites. The tool checks free space
and refuses rather than half-filling the volume — a backup that stops two
thirds through is worse than none, because the compressor's check for "is there
a backup" would find the directory and believe it.

Every backup carries `manifest.tsv` — relative path, size, mtime and SHA-256.
The hash is computed from the bytes as they are copied, so it costs nothing
beyond a read that was happening anyway.

**Restore restores by comparison.** Every manifest entry is hashed where it now
sits and only the files that differ are copied back. Restoring nine thousand
identical files to fix four would touch every mtime on the tree and make the
log useless. Its dry run is the useful half most of the time: it answers "what
has changed since the backup", which is the question actually being asked after
a compression run.

Neither tool flushes the page cache. Pages already built hold the old image
sizes, so flush the domain after a restore or a compression run.

#### `repair_image_filenames.php`

```bash
repair_image_filenames.php revoltlib.com            # dry
repair_image_filenames.php revoltlib.com --apply
```

Found by `scan_images.php` on its first real run: 51 rows on revoltlib name
their three files without the `<Entryid>-` prefix the actual files carry. The
row says `m/f/i/5/6336636155_e89bdd7638_o.jpg`, the disk holds
`m/f/i/5/437-6336636155_e89bdd7638_o.jpg`, and `Entryid` is 437. Nothing is
lost — every picture is present — but the page builds the name from the row, so
the `img` tag points at nothing.

Live, that URL returns **200 with zero bytes of `text/html`**, which is the same
broken-image signature the malformed `/image//` fallback produced. They appear
twice in a scan: once as `missing` rows and again among the orphans.

It only ever prepends the row's own `Entryid` to the row's own filename. It
never composes a name from a directory listing and never guesses between
candidates.

Two conditions before it writes. **Every variant must agree** — bare name absent
and prefixed name present for original, standard and icon alike; a row that
fits only partly is reported and left alone, because a half-repaired row renders
two images and a hole, which is harder to notice and no better. And **the file's
dimensions must match the ones already on the row**, which is what separates
"the same picture under its proper name" from "some other picture that sorts
nearby". Rows with zero stored dimensions skip that comparison, since absence is
not disagreement.

On revoltlib all 51 passed both, with no partial fits.

**It invalidates the row cache, and the order matters.** The repair writes with
a prepared `UPDATE`, which reaches the database without passing through the ORM,
so none of the engine's own invalidation fires. `DBFileCache.php` describes what
happens next better than any note here could:

> the page cache correctly flushes, the page then re-renders, reads the STALE
> row, and writes a fresh page cache holding the old title. Caching faithfully
> preserves the mistake.

That is not hypothetical. On 7 September 2026 the page cache for revoltlib was
cleared first and the row cache not at all; the pages rebuilt from stale rows
and re-cached the same broken filenames, and it was caught only by fetching a
page afterwards and grepping it for the corrected name. **Rows first, pages
second.** The tool now does the rows itself and says so.

Only `ggcms_EntryChildRecords/Image/<Entryid>` carries these filenames -- the
other six cache types were searched for one of the repaired names and none held
it.

Finding which cached pages are affected needs care, and two attempts at it were
wrong. Every repaired name is a *suffix* of its corrected version --
`9482--Rosa-Luxemburg.jpg` contains `-Rosa-Luxemburg.jpg` -- so a plain
substring search matches the fixed pages as readily as the broken ones, and
reported 635 where the truth was 378. Anchoring the pattern on the path
separator distinguishes `/w/name.jpg` from `/w/424-name.jpg`. And the pattern
list must cover all three variants, not only `FileName`: `<img src>` uses
`StandardFileName`, and icons appear on every listing page, which is why the
real figure was 8,401 pages and not a few hundred.

Updates go one statement per row rather than one statement for the lot: these
are corrected on the evidence of files checked individually, and a single
`UPDATE` spanning fifty-one would land or fail on a `WHERE` clause that repeats
none of that checking.

#### `check_orphan_images.php`

```bash
check_orphan_images.php revoltlib.com
check_orphan_images.php revoltlib.com --class=unreferenced --all
```

`scan_images.php` counts orphans; this answers the question that comes after the
count, because the count alone invites the wrong conclusion. revoltlib has 1,680
files no `Image` row names, holding 396.7 MB, and most have an explanation:

| Class | Files | Bytes | Meaning |
|---|---|---|---|
| `prefix-twin` | 155 | 125.5 MB | the real file; its row names it wrongly |
| `variant-of-orphan` | 964 | 65.4 MB | icon or standard of another orphan |
| `text-referenced` | 0 | 0 B | named in body text; a page links it |
| `unreferenced` | 561 | 205.8 MB | nothing anywhere names it |

So of 1,680 "orphans", 155 are pictures that must not be touched and 964 are
variants that share their base's fate. Only the last class is worth looking at
by hand, and even that is not a delete instruction.

**It reads and reports. It deletes nothing and moves nothing.** These are scans
of artwork and photographs of the dead, there is no second copy anywhere, and no
classification here is confident enough to justify a delete flag.

`text-referenced` is the check that earns the tool its place: a file can be
linked from an article body with no `Image` row anywhere, and deleting it breaks
that page. The naive form is a `LIKE` for every orphan against every body of
text — 1,680 queries against a `mediumtext` column. Instead the text is narrowed
once by extension, which on revoltlib returns 110 rows, and matching happens in
PHP against those. Same answer, one query. (Those 110 all turned out to be
external URLs at theanarchistlibrary.org and Anarchy Archives, so revoltlib's
count is zero — but the check is the reason a delete could ever be considered.)

#### `check_image_references.php`

```bash
check_image_references.php revoltlib.com
check_image_references.php revoltlib.com --check=unreferenced --all
```

**`Image::3` is not an Image id.** `view.php:735` resolves it as a one-based
index into the entry's own image list:

```php
$number = (int)$dom_piece;
$image = $images[$number - 1];
```

So `Image::3` is the third image attached to *this* entry, and the same number
means a different picture on every page. `FullImage::` works the same way.

**A dangling reference is invisible.** The next line is:

```php
if($mobile_friendly || !$image) {
    $dom[$i] = '';
}
```

A reference past the end of the list becomes an empty string — no warning, no
ticket, no gap in the markup. The paragraph closes over where the picture should
have been and reads as though it was never meant to have one. With
`error_reporting(0)` set in `index.php`, a page missing its illustration and a
page never given one are identical from outside. Nothing but this will tell you.

On revoltlib, out of 1,470 entries carrying the markup:

| Entryid | Points at | Has | Title |
|---|---|---|---|
| 22 | 4, 5 | 2 | Peter Arshinov |
| 3792 | 4, 5 | 2 | Anonymous |

plus two entries carrying `Image::1` with no images at all (3091 *Practical
Socialism*, 3671 *Front Material*). Four broken illustrations in fourteen
hundred pages, and none of them reachable any other way.

One implementation note. The pattern is `(?:Full)?Image::([0-9]+)`, one
alternation rather than two passes, because `FullImage::1` contains `Image::1`
as a substring — a regex for `Image::` alone counts every full-size reference
twice and reports the second copy as a phantom. That is also the order
`view.php` runs its two replacements in, for the same reason.

`unreferenced` — images no marker places inline — is **not** in the default run,
because it is not a fault. Templates display an entry's images through the icon
and standard blocks without any markup; placing one in the prose is the
exception. It is reported when asked for, and labelled as information.

#### `check_image_files.php`

```bash
check_image_files.php revoltlib.com
check_image_files.php revoltlib.com --check=not-an-image,by-type
check_image_files.php revoltlib.com --check=undescribed --missing=title --all
check_image_files.php --all-sites                  # counts only, every site
```

`scan_images.php` reconciles names. The disk and the `Image` table can agree
perfectly about a file that is empty, or that holds the error page a download
returned in place of a picture. This one opens the files.

| Check | Finds |
|---|---|
| `zero-bytes` | empty files, anywhere under `/srv/ggcms/<domain>/` |
| `not-an-image` | files under `image/` whose contents aren't an image, whatever the name says, and images cut short |
| `gifs` | animated GIFs, and GIFs with no JPEG beside them |
| `by-type` | files by what they hold, for originals, standards, icons and files no row names; and files named as another type |
| `undescribed` | `Image` rows with no title or description, or whose entry has no tags |

All five run by default. Each prints one line of counts and up to `--limit`
(25) lines of list; `--summary` prints the counts alone and `--all` every line.
An argument it doesn't know stops it, because `--check=gif` ignored would print
nothing, and nothing reads as good news. It exits 1 when a folder, a file or a
database couldn't be read.

**It reads and reports. It deletes nothing and changes nothing.**

How each one decides:

* **The type comes from the contents**, never the extension: the first 4 KB of
  each file (64 KB for a file that opens with a tag, as an SVG does).
* **Cut short** means the format's own ending is missing, or there is no
  picture before it: a PNG of a signature and an end marker, say. JPEG, PNG, GIF
  and WebP are checked, by stepping from block to block without decoding. A picture
  with a whole structure and scrambled pixels passes; `scan_images.php
  --check=dimensions` asks ImageMagick instead. The ending of a BMP, TIFF, ICO,
  AVIF, HEIC or SVG isn't checked.
* **Animated** means more than one frame. A GIF whose frames are all the same,
  byte for byte, is counted and marked, since it is still to look at.
* **Beside** means the same picture: the same folder and name, less the
  extension and any `-icon` or `-standard`. The JPEG has to hold a JPEG.
* **An image shared by two entries** counts once as a file, with both entries
  named, and twice in `undescribed`, where each row has its own title.
* **Images have no tags of their own.** `Tag` belongs to the entry, so an
  untagged image is one on an untagged entry.
* **SVG is an image here and isn't served** from `/image/`:
  `Image::ServableImageTypes()` leaves it out because it can carry a script.

Two neighbours answer the questions either side of this: a row whose file is
gone is `scan_images.php --check=missing`, and markup pointing at an image the
entry doesn't have is `check_image_references.php`.

#### Compressing somewhere else — the export/import pipeline

The droplet is the wrong machine for this work. Measured on 7 September 2026:

| | |
|---|---|
| Compressing revoltlib's 491 large JPEGs *on the droplet* | ~16 hours of niced CPU, contending with Apache |
| Download from droplet | ~10 MB/s |
| Upload to droplet | ~8.7 MB/s |
| Moving all 3.2 GB down | ~5½ minutes |
| Sending results back | ~4 minutes |

Ten minutes of transfer against sixteen hours of contended CPU, on a box with
one vCPU serving seventeen sites.

```bash
# on the server
export_image_candidates.php revoltlib.com --to=/mnt/nyc01/batch1 --min-size=1M --apply

# fetch it, then on a machine with cores
compress_export_locally.php batch1 --jobs=16

# send it back, then on the server
import_compressed_images.php revoltlib.com --from=/mnt/nyc01/batch1
import_compressed_images.php revoltlib.com --from=/mnt/nyc01/batch1 --apply
```

**The desktop is a processor, not an authority.** It can be a different
machine, a different ImageMagick and a different metric, and the files cross a
network twice. So the import re-checks all five of these and refuses anything
that fails, rather than installing it:

| Check | Because |
|---|---|
| a backup exists | the images are on no other disk |
| the live file still matches the manifest hash | it changed while the batch was away, so the result answers a question about a file that no longer exists |
| the returned file matches its recorded hash | a truncated JPEG is frequently still a valid JPEG, of the top of the picture |
| dimensions match the manifest | a resize makes every stored `PixelWidth` a lie |
| it is actually smaller | a result that is not smaller spends a generation of quality for nothing |

Only then is it renamed into place, and only then does it enter the ledger.

**One implementation of the search, not two.** The whole value of this is that
the number `check_image_compression.php` reports is the number you get, so
`compress_export_locally.php` loads the same `ImageQualitySearch` trait and
passes it different settings. A second implementation written for the other
machine would drift, quietly, and the two would disagree about files nobody
re-tested.

**What the extra compute buys** is not only speed:

- `--regions=5` measures five windows per file and keeps the **worst**, instead
  of trusting the centre crop. Damage is not evenly spread — a portrait with a
  calm centre and detailed edges passes on one window and loses the edges.
  Averaging would let a calm sky pay for a ruined face. The server stays at 1.
- **SSIM**, where ImageMagick 7 offers it. It weighs structural damage, where
  PSNR only sums squared error and cannot tell a smeared face from an evenly
  noisy sky. The tools ask `compare -list metric` and prefer it automatically;
  ImageMagick 6 on the droplet has no SSIM and keeps PSNR.

Because the metric may differ from the server's, every result row records which
metric and threshold produced it, and the import prints both. **41 dB and 0.995
SSIM both mean "almost indistinguishable" and neither can be read as the
other.** Direction matters too — DSSIM is a distance and falls as fidelity
rises; getting that backwards would not error, it would quietly select the
worst quality that still encoded, on every file, with plausible-looking tables.

**On not upgrading ImageMagick on the droplet.** The engine uses the imagick
PHP extension (`modify.php:2774`, `SimpleImages.php:79`) and it is compiled
against the exact library that would be replaced — `ImageMagick 6.9.10-23`.
Ubuntu 20.04 offers no ImageMagick 7, so it is a source build, after which the
extension the image-upload path depends on is linked against a library that
arrived an hour ago. It also buys nothing: the server only needs `identify` for
export and import, and no metric ever runs there.

**Parallelism.** PHP has no `fork` on Windows, so `--jobs=N` re-runs the same
script as N child processes, each taking every Nth file, merging their result
files at the end. Each child is read to completion *before* being waited on — a
child that fills its stdout pipe blocks forever, and `proc_close` on a blocked
child never returns, which looks exactly like a slow encode and is not.

`compress_export_locally.php` is the one entry point here that does not read
`/var/www/ggcms_cli_directories.php`, because it is meant to run on a machine
with no GGCMS installation. It works its paths out from `__DIR__` instead, and
needs no database, no domain and no configuration.

### Upscaling small originals

The same export, work elsewhere, re-check and install shape, pointed the
other way: at originals too small rather than too large. The work is
Real-ESRGAN, a generative network in a portable ncnn-vulkan build — one
executable and a `models/` folder, from
<https://github.com/xinntao/Real-ESRGAN/releases>. It runs on any GPU with
Vulkan; a GTX 1070 Ti takes four to five seconds a file.

```bash
# on the server -- dry by default, lists what would go
export_upscale_candidates.php masereelgroup.com
export_upscale_candidates.php masereelgroup.com --to=/mnt/nyc01/upscale1 --apply

# fetch it, then on the machine with the card
upscale_export_locally.php upscale1 --upscaler=/path/to/realesrgan-ncnn-vulkan
#   or set GGCMS_UPSCALER once; --model=realesrgan-x4plus-anime for line art

# look at upscaled/ by eye, send it back, then on the server
import_upscaled_images.php masereelgroup.com --from=/mnt/nyc01/upscale1
import_upscaled_images.php masereelgroup.com --from=/mnt/nyc01/upscale1 --apply
```

**The detail is invented, not recovered.** On a woodcut or a poster that is
very nearly free. On a photograph of a real person it can return someone
subtly not quite them. So every installed file goes into
`upscaled.tsv` beside the compression ledger, with the model and the size it
came from, and the export reads that ledger so nothing is upscaled twice.

**What counts as too small.** The engine makes the standard image by fitting
the original inside 1000×1000 and never enlarges, so an original under 1000 on
its longer side is shown to the reader at its own size. That is `--below`'s
default. `--min-side=150` keeps out the ornaments and bullets that are small
on purpose.

**It touches three files, not one.** Replacing only the original would leave
the standard image — the one on the page — as small as it was. The import
remakes the standard and the icon from the new original with the engine's own
`makeStandardImage()` and `makeIcon()`, through `SimpleImages`, so it cannot
drift from what an upload would have produced. A variant that comes out at the
size it already is is left alone. All three files are staged first and renamed
only once they all exist, then every dimension column that moved is rewritten
in one `UPDATE`, and the row cache is invalidated before the page cache is
flushed — as `shrink_images.php` does.

The import refuses, rather than installs, anything where:

| Check | Because |
|---|---|
| no backup holds this original at its current size | it is the only copy of what the picture really looked like |
| the Image row is gone or names another file | there is nothing to correct, or the wrong thing would be |
| the live file no longer matches the manifest hash | the result answers a question about a file that no longer exists |
| the returned file does not match its recorded hash | a truncated JPEG is frequently still a valid JPEG |
| it is not larger, or not the same shape within 1% | the stored dimensions would describe a different picture |
| a JPEG came back as a PNG or the reverse | `FileName` is not changing, so the extension has to keep telling the truth |

The local half also refuses JPEGs carrying an EXIF rotation: the upscaler
neither reads nor keeps the tag, so its output would be the stored, sideways
picture. GIFs are not exported at all, since most worth upscaling are
animations and the upscaler keeps only the first frame.

Restoring an upscaled image from backup puts the files back but not the
dimensions. The original's old size is in the ledger's `from` column, and its
standard was the same size, since both were under 1000.

## Ben's database-health notes, answered

Each of the author's old notes on this, and where it stands (J-270, 22 December
2026):

| Note | Answer |
|---|---|
| "do any databases miss any table or field from the clonefrom database?" | Done: `check_schema.php --check=tables` and `--check=columns` |
| "add index to textbody, text for other hosts" | Done: every site has it. `check_schema.php --check=indexes` now watches every index |
| "critical dir checker" | Done: `check_install.php`, for the host and every site |
| "make data dirs a client setup" | Done: `install_domain.php` makes a new site's folders, and `check_install.php --site=` prints the commands for an old one |
| "move dbadmin to cli tools?" | Mostly here already, and proposed below |
| "simulate error script, with types" | Done: `simulate_error.php` |

**dbadmin** is `classes/Database/DBAdmin.php`, behind the administrator's
`dbstatus.php`, `warroom.php`, `userstatus.php` and `ping.php`. Its parts, and
the proposal for each:

| Part | Proposal |
|---|---|
| Listing sites, for the War Room and the status pages | Keep: web pages use it |
| The `SHOW` and `INFORMATION_SCHEMA` views | Keep: a browser is a good place to read them |
| Comparing a site's tables with `clonefrom`'s | Already `check_schema.php` |
| Making a new site: its database, administrator, files and folders | Already `install_domain.php`. Retire the web copy, `dbstatus.php?action=ClonePrimaryHostDatabase`, in a job of its own: creating databases and folders is not a web page's work |

## Notes for anyone adding a tool

* Keep the entry point thin. Paths, requires, one instantiation, one call.
* Put shared capability in a trait, not a base class. That is the existing
  pattern and the traits compose cleanly.
* **Filter aggressively and default to the narrowest useful scope.** These
  tools are read by people and by AI assistants; a full unfiltered sweep is
  tens of thousands of rows and useful to neither. Take plenty of arguments.
* Anything worth writing is worth scheduling. Add it to the crontab in
  [Operations.md](Operations.md) in the same change.

## Byte-exact TextBody imports

For a precise edit of an existing TextBody, supply `TextBody_id`,
`TextBody_ExactCurrentSHA256` (the hex SHA-256 of the existing stored UTF-8
body) and `TextBody_ExactTextBase64` (base64 of the complete desired body).
A `TextBody_Source` edit and its usual Source guard can accompany the
replacement. Use a preview before applying and inspect the entire report.

The ordinary importer still prepares and validates every body. This opt-in
mode keeps the submitted bytes only when preparation would change only line
endings, outer whitespace, paragraph padding or non-ASCII entity spelling.
A stale body is skipped. An image change, a move, an addition or deletion,
or other child-record change causes the exact edit to be refused. Ordinary
`TextBody_Text` retains its existing import behaviour.

Run the isolated fixture with `bash tests/cli/integration/exact_textbody.sh
--local-fixture` against a local test MySQL instance.

## Wrap legacy user password hashes

`wrap_legacy_passwords.php DOMAIN|--all [--apply]` previews by default. It
selects the remaining legacy SHA-256 values only when the modern hash column
is empty. On apply it stores a bcrypt hash of the old digest with the
`sha256-bcrypt$` prefix and clears the old column in the same guarded update.
A subsequent run skips completed rows. A concurrent credential change wins and
is counted without displaying user details or hashes.

Deploy the compatible authentication code first, then preview, review the
site counts and apply. Sign-in verifies the wrapper using the old password and
upgrades it to a normal password hash when bcrypt can preserve the entire
password. Longer legacy passwords stay wrapped. Use existing CLI database
configuration for access.
