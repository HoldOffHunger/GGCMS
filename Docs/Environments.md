# Environments: int and production

GGCMS runs in two places, and every assistant working on it must know which one a command is about to touch. **Int** is the development copy on Fumiko, the author's desktop. **Production** (prod) is the live host the public reads. Work happens on int. Production changes only with the author's yes, given in the conversation for that change.

Checked against both machines on 18 December 2026, read-only.

## The two, side by side

| | **Int** | **Production** |
|---|---|---|
| What it is | A copy of every site, for building and testing | The live sites |
| Where | WSL 1 (Ubuntu) on Fumiko | One DigitalOcean droplet, one core |
| Reach it | `wsl.exe -u root -e bash -lc '...'` from Windows | `ssh` from Git Bash on Fumiko, as root, by key; never from WSL, which has no key. The host's address is in a local file and is never written in a doc, a commit or a chat: see "Reaching production" below |
| Web | `https://localhost:8443/` with a `Host: <site>` header (Apache, self-signed, so `curl -k`), or `http://localhost:8000/?domain=<site>` (nginx, as production's front) | `https://<site>/` |
| Database | MySQL 8 in WSL, one database per site, named after the site; PHP connects to `localhost` | A DigitalOcean **managed** MySQL cluster, not on the droplet, one database per site; root's `mysql` and `mysqldump` on the droplet have stored credentials |
| Extra databases | `<site>_j<n>`, a job's own copy, which the morning refresh doesn't touch | None. Ship backups are `<site>_before_<n>`, made by a ship |
| Engine | `/usr/lib/ggcms`, `/etc/ggcms`, `/var/www/html`: a **copy**, laid out by `bin/local_sync.sh`. Rerun it after every edit; the checkout isn't served directly | The same paths, laid out by `bin/deploy.sh` from `/opt/ggcms` and `/opt/ggcms-config`, pulled from Codeberg |
| Page cache | `/mnt/nyc01/ggcms_cache/pages/<host>/` (the same path as production, inside WSL) | `/mnt/nyc01/ggcms_cache/pages/<host>/`, which nginx serves straight from |
| Row cache | `/mnt/nyc01/ggcms_cache/mysql_db_file_cache/` | `/mnt/nyc01/ggcms_cache/mysql_db_file_cache/` |
| PHP | `php` is 8.1 (`modify_entry.php`, `import_entries.php`, the warm); `/opt/php85/bin/php` is 8.5 (newer CLI tools, `--filter` test runs); `php8.4` for the lint and full test suites | 8.5 |
| Services | Not started by Windows: after a reboot run `service mysql start` and `service apache2 start` (no systemd under WSL 1) | systemd: `apache2` and `nginx` |
| Disks | Fumiko's `D:` for scratch (`/mnt/d`), `E:` for what's kept (`/mnt/e`) | Root disk 25 GB (58% used on 18 Dec 2026); `/mnt/nyc01`, 88 GB, for the caches, backups and ship folders |

## How int stays current

- **Data:** every morning at 6, int's databases are replaced by fresh copies of production's (`syncdown.php`, run by the App Hub's Chron Jobs). Each site's row cache is set aside after its import. Anything done to int's database by hand is gone the next morning, unless it's kept as a file (below).
- **Work in progress comes back on top:** after the copy, every unfinished job's database patch runs again on the fresh data, in job order. A site held for a ship in flight is left alone.
- **Code:** int runs whatever `bin/local_sync.sh` last laid out from the working checkouts. It pulls nothing from git.

So **int is this morning's production plus every unshipped job**. That's why it's never copied over production: it's hours out of date, and carries work that isn't approved.

## The rules

1. **Int first.** Build, test and check on int. A page is right when it's right on `localhost`, checked by looking, not by the absence of an error (`error_reporting(0)` hides them).
2. **Production is read-only** except for a deploy or a ship the author has okayed in the conversation, for that change. A yes for one isn't a yes for the next. Reading production (logs, the scheduled checks in `AGENTS.md`, `SELECT`s) needs no yes.
3. **Every database change is a file.** A schema change is the job's patch, replayed on int every morning. Content goes through the belt (`modify_entry.php`, `import_entries.php`) from a file the job keeps. The file lives in the job's branch and is listed in the review's **Database** part. Never only in int's database.
4. **Work that must last between sessions goes in its own database,** `<site>_j<n>`, which the refresh doesn't touch.
5. **Ids differ.** An entry's id on int may not be its id on production. A file that updates or deletes looks each record up on the database it runs against.
6. **A ship starts from a fresh copy of production,** never from int as it stands: this morning's dump, or a new one.
7. **Never flush production's page cache.** Warm it.
8. **Never write production's address, a database password or a key** into the repository, a doc or a chat.

## Reaching production

The how-to (finding the host without printing it, the read-only check, deploying through Codeberg, the database, what each SSH error means) is the *ReachingProduction* skill in the author's shared skills, `AIWorkers\Skills\GGCMS\ReachingProduction\SKILL.md`. The deploy itself is [Deployment.md](Deployment.md). The host's layout, logs and scheduled checks are [Operations.md](Operations.md).

## Which am I on?

| You see | You're on |
|---|---|
| A prompt from `wsl.exe`, paths under `/mnt/c`, `/mnt/d`, `/mnt/e` | Int |
| `localhost:8443` or `localhost:8000` | Int |
| `nproc` says 1, `/opt/ggcms` exists, a managed-MySQL host in PHP's `mysqli.default_host` | Production |
| A Git Bash prompt (`MINGW64`) on Fumiko | Neither: Windows. Int is through `wsl.exe`, production through `ssh` |
| A red **INT · Fumiko** strip across the top of a page | Int |
| `cat /etc/ggcms-environment` says `int` | Int; no such file is production |

When in doubt, run `hostname` and say which you're on before doing anything that writes.

## Asking which one, from code (J-419)

The answer comes from the machine, never from a database or a site's globals: int's databases are production's every morning, so anything kept there would say production on int.

- **`GGCMS_ENVIRONMENT`**, if set, wins: `int` or `production`.
- Otherwise **`/etc/ggcms-environment`**, which `bin/local_sync.sh` writes on int with the word `int`. Production has no such file. It sits beside `/etc/ggcms`, not in it, because `/etc/ggcms` is laid out from the repositories, and a copy there could reach production.
- **Anything else is production**: a missing file, an empty one, a word other than `int`. A step that must only run on int then refuses wherever it isn't sure.

From PHP: `ggreq('classes/System/Environment.php');` then `Environment::Name()` (`'int'` or `'production'`), `Environment::IsInt()`, `Environment::IsProduction()`. From a shell:

```bash
if [ "${GGCMS_ENVIRONMENT:-$(cat /etc/ggcms-environment 2>/dev/null)}" = int ]; then echo int; else echo production; fi
```

## The INT strip

Every HTML page int serves carries a thin red **INT · Fumiko** strip across the top (`#ggcms-int-banner`), so no screenshot of int passes for the live site. It's drawn by int's web servers on the way out, never by PHP:

- **nginx** (`:8000`) adds it with `sub_filter` to every HTML page it sends, cached or rendered. For that, int's nginx leaves the cached pages' `.gz` copies unused (`gzip_static off`) and asks Apache for plain text; its own gzip still compresses the result.
- **Apache** (`:8443`) adds it with `mod_substitute` to a page it answers directly, and not when nginx asked (nginx sends `X-Forwarded-Proto`), so a page never gets two. Error pages get it too: `AddOutputFilterByType` runs through `mod_filter`, which filters only 200s unless `filter-errordocs` is set, so the block sets it. It's by type on purpose: `SetOutputFilter` would also rewrite a stylesheet or script that holds the text of a closing body tag. Apache's own built-in error page (a request that never reaches the engine) still goes without.

Both are in the configuration `bin/local_sync.sh` writes on int only. Production's configuration comes from the private repository and has neither. PHP writes the page cache from its own buffer before any output filter runs, and the warm (`warm_page_cache.php`) renders in a PHP process without the web servers, so **no cached page holds the strip**: warmed pages shipped to production are clean. `EnvironmentTest` checks that nothing in the repository but `local_sync.sh` draws the strip or writes the file.
