# Database

The schema, the constraints it runs under, and what to do when adding to it.

The base schema for a new site is `usr/lib/ggcms/cli/sql/clonefrom.sql` — 45
tables, InnoDB, dumped from the live `clonefrom` database. Every live site is a
clone of it, and
`DomainChecker::checkClonefrom()` compares each host's field descriptions back
against the live `clonefrom` database, so drift between a site and the base
schema is detectable rather than theoretical.

## `clonefrom` is a live database, not just a file

The live database is the reference; the file is a dump of it. They drifted
once: the file was dumped in September 2022 and missed `Entry.ChildAction`,
`PrimaryHostRecord` and five other tables the code relies on, while carrying
three image-search tables no database ever had. It was regenerated from the
live database on 19 October 2026. When the schema changes, change `clonefrom`
first and dump it again, with the host line redacted.

There is a real `clonefrom` database on the host alongside the seventeen sites,
and it exists so that a missing table can be restored from it in one statement:

```sql
CREATE TABLE earthfluent.EntryCodeReservation LIKE clonefrom.EntryCodeReservation;
```

`LIKE` copies the column definitions and every index, and creates the table
empty. That is what you want for a table a site never had — no rows to
reconcile, and no chance of typing the schema out slightly differently from the
one `check_schema.php` will compare it against.

This is the repair for anything `check_schema.php` reports as *missing —
present in clonefrom*, and `clonefrom_push.php` does it for every site at once.
A new child table is named in the code by `add_child_table.php`, which prints
the `CREATE TABLE` for the step that follows.

A new table is made in `clonefrom` first and pushed from there, and so is a new
column (`clonefrom_push.php --column=Table.Column`). Measured 1 September 2026, that was
`EntryCodeReservation` on earthfluent, `PrimaryHostRecord` on sortwords and
wordweight, and `Form` and `FormQuestion` across nine sites.

It is not the repair for the other two things that report catches. A column
order that disagrees with `clonefrom`, and a `child_types` flag that leaves rows
unfetched, are both judgements rather than omissions. See
[CommandLineTools.md](CommandLineTools.md).

For the tools that operate on databases — backup, purge, table sizes,
connection test, file cache — see
[CommandLineTools.md](CommandLineTools.md), which documents them all. This
document is about the schema itself.

## Every table has the same spine

```sql
CREATE TABLE `Entry` (
  `id` int NOT NULL AUTO_INCREMENT,
  ...
  `OriginalCreationDate` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `LastModificationDate` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`id`),
  KEY `Title` (`Title`),
  KEY `Code` (`Code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
```

Four things are invariant across the tables, and new tables match them.
`Form` and `FormQuestion` are the exception that predates the rule: their two
dates are `FirstModified` and `LastModified`, which `check_schema.php` reports
as a spine finding on every site that has them.

* **`id int NOT NULL AUTO_INCREMENT`, `PRIMARY KEY (id)`.** No exceptions, no
  composite primary keys, no natural keys. A relational row has its own unique
  key by definition, and the ORM assumes `id` everywhere.
* **`OriginalCreationDate` and `LastModificationDate`, both `datetime`,** as the
  last two columns. One field for date-and-time, never a date column plus a time
  column — a `datetime` indexes better for the range comparisons these actually
  get used for.
* **`NOT NULL DEFAULT` on effectively everything.** No column in the schema is
  nullable. The default is `''` for strings, `'0'` for flags, and
  `'0000-00-00 00:00:00'` for dates. This is deliberate and it interacts with
  the SQL mode below — read that before you add a nullable column.
* **A `KEY` on every column joined or filtered on,** which in practice means
  every `*id` foreign key and every column the ORM sorts by.

## The SQL mode is set per session, and it is load-bearing

`DBAccess::DBStart()` runs, when `SetSQLModePerSession()` is on:

```sql
SET SESSION sql_mode = 'ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'
```

That clears MySQL's defaults, and the two exclusions are annotated in the source
with the reasons:

* **Never enable `STRICT_TRANS_TABLES`.** `TEXT` columns cannot carry a
  `DEFAULT`, so under strict mode every insert touching a `TEXT` column fails.
  There are 18 such columns, counting `mediumtext` and `longtext`.
* **Never enable `ONLY_FULL_GROUP_BY`.** The ORM's generated `GROUP BY` clauses
  do not name every selected column.

Clearing the mode also drops `NO_ZERO_DATE` and `NO_ZERO_IN_DATE`, which is what
keeps the `'0000-00-00 00:00:00'` defaults legal. All three effects are load
bearing together: **the schema and the session mode are one design, and neither
half survives being changed alone.**

The fragility worth knowing: this is a *session* setting applied by application
code. A managed host that overrides `sql_mode` globally, or a code path that
opens a connection without going through `DBStart()`, gets MySQL's defaults and
starts failing inserts. On DigitalOcean the `cnf` files are emulated and do not
reach the database — the mode is set with `doctl databases sql-mode set <UUID> ""`,
and the UUID comes from `doctl databases list`.

## Types

What the schema uses now:

| | count | |
|---|---|---|
| `int` | 120 | ids, foreign keys, counts, anything summed |
| `datetime` | 96 | all dates |
| `varchar(255)` | 67 | the default string |
| `varchar(32)` | 18 | language codes |
| `tinyint(1)` | 13 | booleans |
| `mediumtext` | 16 | body content; what `text` became when the tables went to utf8mb4 |
| `text` | 1 | `InternalServerErrorInstance.UserReport` |
| `varchar(39)` | 2 | IP addresses — exactly the IPv6 maximum |
| `longtext` | 1 | `TextBody.Text` |
| `binary(32)` | 1 | a token |
| `enum(...)` | 3 | a short fixed list: `EntryPermission.Permission`, `Price.Currency`, `AcademicReference.Verdict` |
| `decimal(10,2)` | 1 | money: `Price.PriceValue` |

Guidance for new columns, consistent with the above:

* **Ids and anything you will `SUM()`, `MAX()` or `COUNT()`: `int`.** Aggregate
  functions do not work on `VARCHAR`, and an index over integers is the fastest
  thing MySQL does.
* **Money: `decimal(10,2)`, never `float` or `double`.** A float cannot hold
  0.10 exactly, and a price that is a cent out is wrong. The currency goes
  beside it as an `enum` of ISO 4217 codes; `modify.php` reads that list from
  the table description, so a currency is added in the schema and the
  description and nowhere else.
* **Booleans: `tinyint(1)`.** Note this is what `BOOLEAN` is an alias for, and
  that it really stores 0–255 — validate rather than trusting the type.
* **Anything security-bearing: `binary(x)`.** Read it with `SELECT HEX(field)`
  and match it with `WHERE field = UNHEX('...')`. `RecordSelect` already wraps
  `binary` columns in `HEX()` automatically when building a full select, so a
  new `binary` column becomes readable without further work.
* **Text over 1,000 characters: `text`; over 65,535: `mediumtext`; over
  16,777,215: `longtext`.** Remember the strict-mode constraint above — a `TEXT`
  column is why the session mode is what it is.
* **Names, if ever added: `varchar(255)`, called `GivenName` and `FamilyName`.**
  Not first/last. UTF-8 takes up to four bytes a character, and not every
  culture orders names the same way or splits them at all.
* **URLs: `varchar(2000)`.** Standards permit far longer; browsers do not.
* **Email addresses: `varchar(256)`** — the RFC 2821 / RFC 5321 path limit.
  Note that an address may legitimately contain more than one `@` (quoted
  strings under RFC 2822, backslash quoting under RFC 5321), so never validate
  on "exactly one at-sign".

String widths in the schema have drifted — `varchar(510)`, `512`, `1023`,
`1024`, `2048` all appear once or twice. Prefer `255` unless there is a reason,
and if there is a reason, prefer the next power of two.

**`int(11)` and `tinyint(1)`: the number in parentheses is display width, not
storage size.** It has no bearing on the range stored. `tinyint` is one byte
(−128…127 signed, 0…255 unsigned) regardless of what is in the brackets.

## Column order matters

Not stylistically — physically. Rows chain across memory blocks, and a column in
the second block costs an extra fetch that a column in the first does not. The
ordering that follows from that:

1. Primary key
2. Foreign keys
3. Frequently searched columns
4. Frequently updated columns
5. Nullable columns last, least-used of those last of all
6. Blobs in their own table with few other columns

The existing tables broadly follow this, with the two date columns as a
deliberate tail. `Comment` is the clearest exception — its `text` body sits
mid-table.

## Every value is bound

Every value is bound; where MySQL won't bind, it's cast to int on the building
line. LIMIT won't take a bound string, and the `joins` of `GetRecords()` and a
`RAW` condition are SQL text with nowhere to carry a binding, so an id or a
count that goes into one of those is cast with `(int)` (or `array_map('intval', …)`
for a list) on the line that builds the SQL, with a comment saying why. Table
and column names come from the record description, never from a reader, and stay
as they are. `DeleteOtherRecords()` takes its extra condition as `extrafield`,
`extravalue` and `extrafieldtype`, and binds the value; the old `extrawhere`
fragment is refused (J-420).

## Joining

**Choose by cardinality, not by taste.**

* **One-to-one → `JOIN`.** One query, one row, correct.
* **One-to-many → separate `SELECT`s, assembled in PHP.**

The reason is that joining across two one-to-many relations multiplies rows
rather than adding them. One entry with 2 tags and 2 comments returns 4 rows;
4 tags and 4 comments returns 16, not 8. Every field of the parent is duplicated
into every row. That costs memory on the database server, memory in the PHP that
de-duplicates it, and bandwidth between the two — and this engine runs against a
database in another region, where round trips are already the dominant cost. See
[PageCache.md](PageCache.md) for what that latency does at 1,700 queries a page.

The pattern is `SELECT ... WHERE Parentid IN (1,2,3)`, then group the results by
parent in code.

## A vote is never deleted

`LikeDislike` keeps one row per reader per entry (unique key `UserEntry`).
Undoing a vote sets `Active` to 0 and voting again sets it back, so the row's
`OriginalCreationDate` is the first time that reader voted on that entry,
through every change of mind. Every count and list of votes reads
`Active = 1` only -- the page's counts, a user's likes, the export of their
data -- and a withdrawn vote never shows as pressed (J-254).

`User` has a unique key on `NULLIF(EmailAddress, '')`: one account per
address, ignoring case under the table's collation, while password accounts
with no address are free to repeat the blank. Google sign-in relies on it to
stop a double sign-in making two accounts. A site with duplicate addresses
cannot take the key until they are merged with `check_user_accounts.php`
(see [CommandLineTools.md](CommandLineTools.md)).

## Indexes cannot rescue a leading wildcard

`LIKE 'Patrick%'` uses an index. `LIKE '%consec%'` cannot, and adding one will
not help. If a query needs an infix match, the answer is a schema change — a
lookup table with an indexed type column — or `FULLTEXT`, not a new index on the
existing column.

Key lengths are counted in **bytes**, not characters: 1,536 for InnoDB on an
8 KB page, 768 on 4 KB. A multi-byte character eats several of those. Index a
prefix (`KEY sometextkey (SomeText(255))`) where a whole column will not fit.

## `SELECT *` is not used

`RecordSelect::GetRecordFullSelectStatement()` exists precisely to expand a
select into an explicit, aliased column list built from the record description —
partly so `binary` columns get their `HEX()` wrapper, partly because two joined
tables that both have `id` make `SELECT *` ambiguous and MySQL picks one. Name
the columns.

## Schema questions answer themselves

`INFORMATION_SCHEMA` holds collation, defaults, ordinal position and column
names, so most "what is this database actually doing?" questions are one query
rather than a guess:

```sql
SELECT COLLATION_NAME, COLUMN_DEFAULT, DATA_TYPE, ORDINAL_POSITION
FROM information_schema.columns
WHERE TABLE_SCHEMA = '<database>' AND TABLE_NAME = '<table>';
```

This is also how `DomainChecker` compares a host against `clonefrom`.

## Errors

`DBAccess::GetError()` and the `MySQLErrorCode` class exist to turn a bare error
number into something readable.

On PHP 8.1 and above mysqli throws. `FillArraysFromDB()` throws the same
`mysqli_sql_exception` on, code kept, with the number and the query added to its
message: `Unknown column 'Link' in 'where clause' (MySQL 1054, in: SELECT * FROM
Link WHERE Link = ?)`. The error ticket is keyed by that message, so a list of
ids is written `?...` and a page range `LIMIT ...`, and one faulty query stays
one ticket. Bound values are never in it.

Where a statement fails without throwing, the answer is `GetError()`'s array
instead of rows: `errornumber`, `errorname` (`ER_DUP_ENTRY`, from
`MySQLErrorCode`, whose list stops at MySQL 8.0.13), `error`, `query` and
`line`. Rows never have a `line`, so `!empty($results['line'])` tells the two
apart, and a caller that would be surprised by nothing should ask.
