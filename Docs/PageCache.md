# Page Cache

A cached page is an ordinary file on disk. When one exists, Apache serves it
and **PHP never starts**.

That is the whole design, and it is worth being precise about why it is not
merely "a fast path through GGCMS". There is no path through GGCMS at all. No
`Handler`, no twenty-four `Construct_*` calls, no database connection, none of
the queries. Apache reads a file and returns it, the way it would return a
stylesheet.

## Why this, and why now

Measured on the production host, one page render:

```
sendto    1711 calls     MySQL queries out
recvfrom  1237 calls     results back
openat    4437 calls     DB file cache reads
CPU time  0.06 seconds
```

About 1,700 database round trips for a single page. The droplet is in `nyc1`;
the managed database is in `nyc3`. Each round trip costs roughly 5 ms, so the
page spends around nine seconds doing nothing but waiting. A worker sampled
mid-request was in state `S` with `wchan` `poll_schedule_timeout` for its
entire life, and burned 0.06 seconds of CPU.

The engine is not slow. It waits. The cache removes the waiting rather than
shortening it.

The existing `DBFileCache` (see [CommandLineTools.md](CommandLineTools.md)) is
a **row-level** cache and is already absorbing a great deal — those 4,437
`openat` calls are it working. The two are complementary: the page cache stops
requests reaching PHP, and the row cache speeds up the ones that do.

## No URLs change

The obvious implementation is to write `/a/b/c/page.html` and repoint every
link at it. Do not do that. It would mean editing generated links across
seventeen sites, and every inbound link and search result pointing at the old
URLs would die.

There is also a trap: you cannot write the cache file at the request path when
the request path ends in `.php`, because `mod_php` would see the extension and
**execute** the cached HTML as a PHP script.

So the cache is a parallel tree, consulted by two rewrite rules placed ahead of
the front controller:

```apache
RewriteCond %{REQUEST_METHOD} =GET
RewriteCond %{QUERY_STRING} ^$
RewriteCond %{HTTP_COOKIE} !(loggedin|AuthenticationToken) [NC]
RewriteCond %{DOCUMENT_ROOT}/_cache/%{HTTP_HOST}%{REQUEST_URI}.html -f
RewriteRule ^(.*)$ /_cache/%{HTTP_HOST}%{REQUEST_URI}.html [L]
```

Hit, and Apache serves the file. Miss, and it falls through to the existing
`!-f` rule, `index.php` renders as it always has, and the finished page is
written on the way out. Every URL the site has ever published keeps working.

## Where it lives

```
/mnt/nyc01/ggcms_cache/pages/<host>/<path>.html
/mnt/nyc01/ggcms_cache/pages/<host>/<path>/index.html    (paths ending in /)
```

On the mounted volume, not the root filesystem. Root has around 3 GB spare;
the volume has 44 GB. Roughly 60,000 unique URLs at ~26 KB each is about
1.6 GB, which root cannot take and the volume will not notice.

`/var/www/html/_cache` is a **symlink** to that directory. A symlink rather
than an Apache `Alias` because `Alias` is not permitted in `.htaccess` and
would otherwise mean editing seventeen vhosts.

`PageCache::CacheLocation()` and the two rewrite rules compute the same two
filename forms independently. **Change one and you must change the other**, or
pages will be written where nothing looks for them.

## What gets cached

Conservative by construction. Every condition must pass:

| Condition | Why |
|---|---|
| `GET` | Nothing with side effects |
| Empty query string, or a quiz's | A parameter makes the response specific; quizzes below |
| No `loggedin` / `AuthenticationToken` / `TrustedDeviceAuthenticationToken` cookie | Anonymous visitors only; the last is explained below |
| Not a 404 | The URL space is infinite; caching misses fills the disk |
| Format is `HTML`, `CSS`, `BRF` or `EPub` | Start narrow; the braille and EPUB renders are the slowest in the engine |
| HTML script is `view.php`, or root `/online-courses.php` `/careers.php` or `/company.php` (`RootOnlyScripts()`) | Only public views, the shared directory and the careers and company pages (J-459, J-460) |
| `isSecure()` is false | Those pages set no-store and re-authenticate |
| HTTP 200 | |
| No `Set-Cookie` or `Location` header | A cookie makes the response personal |
| Output ≥ 2048 bytes and contains `</html>` | See below |

A page wrongly served from cache is a correctness bug that can show one
visitor's view to another. A page wrongly *not* cached costs only what the site
costs today. When in doubt, do not cache.

### Trusted devices: a cookie named for the cache

"Trust this device" (J-244, `TrustedDevices`) signs a browser in again after its
session has lapsed, on whatever page it asks for. That only works if the request
reaches PHP, and by then the browser may hold no `AuthenticationToken` at all.
So its cookie is called `TrustedDeviceAuthenticationToken`: `.htaccess`, nginx
and Cloudflare each look for `authenticationtoken` anywhere in the Cookie
header, and all three pass it to PHP without a change. **Don't rename it** to
anything without that text in it. The page that signs the browser in sets two
cookies, so `IsCacheable_Response()` refuses it as well.

### Quizzes: the one query string cached

A quiz is a lesson at `view.php?quizmode=1`, with `previousquizzes=N` and
`futurequizzes=N` (1 to 10) to take in the lessons either side, in that order.
Since 17 November 2026 it is cached beside its lesson as
`view.php__quizmode=1&previousquizzes=3.html`. It can be because the page no
longer shuffles: it prints the quiz in one order, and
`language-lesson-and-quiz.js` shuffles the answers (a short list only) and the
questions each time Start is pressed. Crawlers had been asking EarthFluent for
quizzes at two a second, every one a render.

`PageCache::CacheableQueryString` and nginx's `$ggcms_cache_query` map hold the
same pattern; change both. Only `view.php`, because nginx tries
`<path>/index.html` first and would answer a quiz at a slash address with the
plain lesson. `.htaccess` still serves only query-free pages: a quiz that reaches
Apache is rendered, and nginx answers it before that once it is cached.
`FlushPage` does not remove a lesson's quizzes; a content write's `FlushDomain`
does. Quizzes that miss share a budget of twelve renders a minute
(`ggcms_quiz_rate`).

### Permalinks: the one hit PHP serves

A permalink, `website.com/?id=N` with N an Assignment id, has a query string,
so nginx never answers it from the tree, and it cannot: only the database knows
which page N is. `HandlerRedirects::handlePermalinkRedirect` repairs the request
to the entry's own path, which leaves no query string, and
`PageCache::ServeCachedPage` then answers it from that path's cached file under
the same conditions as writing. A permalink costs one Assignment lookup instead
of a render. One that misses renders the canonical page and writes its cache for
both addresses.

Until 8 November 2026 permalinks were resolved and then dropped: each one
rendered the front page, uncached, and crawlers asked for hundreds an hour.

**The minimum-length check earns its place.** earthfluent.com currently returns
a 334-byte stub with a `200` status. `error_reporting(0)` means it fails
silently and looks identical to a working page from outside. Without that
check, the cache would have frozen a transient failure into a permanent one.

## Writing

`index.php` wraps the request in `ob_start()`, because the render pipeline
prints as it goes and returns nothing — the buffer is the only place a complete
page exists.

The page is flushed to the visitor **before** the cache is written. Nobody
waits on a disk write they gain nothing from.

Writes go to a temporary filename and are then `rename()`d into place.
`rename()` is atomic within a filesystem, so a reader never sees a half-written
page — which matters with twenty workers writing concurrently.

Every failure path returns `FALSE`. A full volume, a lost `mkdir` race or a
read-only mount must make the site slow, never broken.

## Path safety

The cache key is the request URI, and the request URI is entirely
attacker-controlled.

`PageCache::SafePath()` **decodes the path once, then checks the decoded
string**. nginx's `try_files` looks for a file named after `$uri`, which is
already percent-decoded, so the file PHP writes has to be named the same way.
A browser may send `ø` as `%C3%B8`, and `'` as `%27` or as itself, and every
spelling has to reach the one file. Checking only after decoding is what keeps
`%2e%2e%2f` safe: it's refused as the `../` it becomes. Until 18 December 2026
a percent sign was refused outright, which kept 3,582 pages with an apostrophe,
an exclamation mark or a letter outside A–Z from ever being cached (J-553).

It rejects:

* a `%` still there after decoding (double encoding, `%252e`), and a path that
  isn't valid UTF-8 once decoded
* anything but letters, marks and numbers in any script, and `/_.,~()'!-`.
  Brackets came in on 4 Oct 2026 for revoltlink's 1,564 codes. Apostrophes,
  exclamation marks and other scripts' letters came in with J-553, for
  EarthFluent's phrase pages and names such as `støen`. None of them separates
  a path or means anything to the filesystem. Spaces, control characters,
  `\`, `"`, `<`, `>`, the backtick, `|`, `*`, `?`, `:`, `;`, `#` and anything
  not named stay refused.
* `..` and `//` anywhere
* null bytes
* paths over 512 bytes, and any one segment over 200 bytes. A letter outside
  ASCII is two to four bytes, and a name over 255 bytes breaks the filesystem.
* paths more than 24 segments deep

The Cloudflare purge (`EdgeCache::PageURLs()`) gets the decoded path and
percent-encodes every byte outside ASCII again, because Cloudflare keys its
cache by the address as browsers send it.

That last one is not paranoia. The URL path is a walk through the entry graph,
so its depth is unbounded *by design*, and a crawler wandering the graph would
otherwise create directories forever.

`RemoveDirectory()` deletes recursively, so it `realpath`s its target and
refuses to act on anything that is not underneath the cache root. A bug in a
caller must not be able to turn recursive deletion loose on the filesystem.

## Invalidation

Any database write makes every cached page for that domain suspect.

The four methods in `DBAccess` that are the only places data changes —
`CreateRecord`, `UpdateRecord`, `DeleteRecords`, `DeleteOtherRecords` — each
call `MarkPageCacheDirty()`. The mark is cheap and idempotent; the actual flush
runs **once, at shutdown**, via `register_shutdown_function`.

Two reasons it works that way. One save in `modify.php` performs dozens of
writes, and flushing a domain tree dozens of times would be absurd. And
flushing *before* the writes land would leave a window in which a concurrent
read could re-cache the pre-write page and make the stale copy permanent.

The whole domain is flushed rather than individual pages. Per-page dependency
tracking would be more efficient and can be subtly wrong for years without
anyone noticing. The content database changes rarely; a full flush costs one
cold cache and cannot be wrong.

### Both hostnames are cached, and a flush clears one

The cache key is `HTTP_HOST` verbatim, and both `example.com` and
`www.example.com` reach every site. So each page is stored **twice**, under two
directory names — thirty-four directories for seventeen sites on the live host,
measured 1 September 2026.

`FlushDomain()` with no argument resolves the domain through `SafeHost()`, which
reads `$_SERVER['HTTP_HOST']`. So a write arriving on `www.` clears the `www.`
tree and leaves the bare-domain tree holding pages older than the write. Nothing
clears it afterwards, because nothing knows it is stale.

Anything flushing on purpose should do both:

```bash
rm -rf /mnt/nyc01/ggcms_cache/pages/example.com
rm -rf /mnt/nyc01/ggcms_cache/pages/www.example.com
```

`cli/classes/Entries/TranslationWriter::flushPageCache()` does. The engine's own
shutdown flush does not, and fixing that means passing a domain down through
`MarkPageCacheDirty()` — or making one hostname redirect to the other so only
one tree ever exists, which is the better answer and the larger change.

## Operating it

```bash
du -sh /mnt/nyc01/ggcms_cache/pages/*              # size per domain
find /mnt/nyc01/ggcms_cache/pages -type f | wc -l  # pages cached
rm -rf /mnt/nyc01/ggcms_cache/pages/revoltlib.com  # flush one domain
rm -rf /mnt/nyc01/ggcms_cache/pages/*              # flush everything
```

`bin/deploy.sh` does **not** flush this cache, whatever an earlier version of
this page said; it purges only Cloudflare's (below). Flush by hand after a
deploy that changes what a page renders.

To confirm a page is being served from cache rather than rendered, time it
twice. A miss takes seconds; a hit takes milliseconds.

```bash
curl -s -o /dev/null -w '%{time_total}s\n' https://revoltlib.com/
```

## Cloudflare's edge cache

Since 4 November 2026 every site is behind Cloudflare, and each zone has one
Cache Rule (phase `http_request_cache_settings`):

```
(http.request.method in {"GET" "HEAD"}
  and not lower(http.cookie) contains "loggedin"
  and not lower(http.cookie) contains "authenticationtoken")
→ eligible for cache; edge TTL "use cache-control if present, bypass if not";
  browser TTL respects origin
```

So the edge keeps exactly what the origin marks `Cache-Control: public` —
`PageCache::BrowserCacheHeader` and nginx's `location /` blocks — and
nothing else. **Never switch the edge TTL to "respect origin"** or to a fixed
TTL: a response with no Cache-Control would then be cached for Cloudflare's
default two hours, and signed-in, query-string and error pages send none.

`cf-cache-status: HIT` means the request never reached the droplet.

`EdgeCache` purges the edge over the same scope the origin flush clears, from
`DBAccess::FlushPageCacheNow()` at shutdown, after the origin flush: the whole
zone for a content write, one page under both hostnames for a like.
`TranslationWriter` purges its domain, and `bin/deploy.sh` runs
`purge_edge_cache.php --all` last. All of it reads the API token from
`ggcms.cloudflare_token` in `/etc/php/8.5/{apache2,cli}/conf.d/99-ggcms-cloudflare.ini`,
never committed. Without the token every purge is a silent no-op, and the
edge serves a changed page up to four hours late. By hand:

```bash
php /usr/lib/ggcms/cli/scripts/public/cache/purge_edge_cache.php --domain=revoltlib.com
php /usr/lib/ggcms/cli/scripts/public/cache/purge_edge_cache.php --all
```

To turn the edge cache off on a zone, set the rule's `enabled` to false, or
PUT an empty rules list to
`/zones/<id>/rulesets/phases/http_request_cache_settings/entrypoint`.

## Known gaps

* **`RecordUserStatistics` never runs on a cache hit.** Traffic served from
  cache is invisible to GGCMS's own statistics, and Apache's access log becomes
  the only record. This is a real trade and it is not yet resolved.
* **Only `view.php` in HTML, and three other formats.** Stylesheets, braille
  (since 4 Sep 2026) and EPUB (J-558, 18 Dec 2026) are cached. A crawl asked
  RevoltLib for 5,924 EPUBs in 35 minutes on 11 Dec, each built from every
  chapter, and held the database at 100%. A cached EPUB is `view.epub.epub`.
  It gets **no `.gz`**: it's already a zip, and gzip_static would send it with
  `Content-Encoding: gzip` on top (`AlreadyCompressedFormats()`; PDF would
  join it). nginx gives the cached book `application/epub+zip` and the
  engine's `Content-Disposition`, from the folder it sits in. It sits under
  the site's cache directory, so a flush takes it with the pages. RSS, ATOM,
  PDF and the other formats are cacheable in principle and not cached yet.
* **Warming happens on int, not on the host.** A page nobody has asked for
  since its cache cleared still pays full price on production. Pages are
  warmed by rendering them on int from a fresh copy of production's data and
  laying them over production's cache (the WarmingPages skill in the App
  Hub's GGCMS skills); production's own cache is never flushed to make room
  ([Environments.md](Environments.md), rule 7).
