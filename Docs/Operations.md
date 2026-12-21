# Operations

Routine maintenance for a live GGCMS host.

This document exists because on 30 August 2026 the production droplet was found
with a full disk, an HTTPS certificate that had been expired for thirteen
months, and eighteen sites serving browser security warnings. None of those
were hard problems. Every one of them was a problem nobody was told about.

## The failure that motivated this document

The chain, in order:

1. UFW logged every blocked packet to the kernel log. Port scans against a
   public IP are constant, so `kern.log` grew without limit. It reached 3.4 GB,
   with another 3.1 GB in the systemd journal and 6.6 GB in Apache's access
   logs — roughly 13.6 GB of logs on a 25 GB disk.
2. The disk filled.
3. `certbot renew` runs twice daily from a systemd timer. With no writable
   temp directory it could not even create its working directory, and died on
   `FileNotFoundError` before reaching any certificate. It had been failing
   this way, silently, every twelve hours for over two years.
4. The certificate expired on 19 July 2024. Every site began showing a
   full-page browser interstitial.
5. PHP could not write, MySQL could not spill temp tables, and page renders
   that should take milliseconds took eight to twenty seconds.

The tool that would have caught step 2 already existed —
`cli/scripts/public/storage/check_free_space.php` — and had existed since 2022.
It was never scheduled. **Diagnostics that are not on a timer do not exist.**

## Caps that must be in place

### Firewall logging

UFW's per-packet logging is the single largest source of kernel log growth and
its value on a public host is near zero.

```bash
ufw logging off
```

Use `ufw logging low` instead if you want blocked-packet records, but only with
the journald cap below in place.

### systemd journal

The journal has no size limit by default. In `/etc/systemd/journald.conf`:

```ini
[Journal]
SystemMaxUse=200M
SystemMaxFileSize=50M
MaxRetentionSec=1month
```

Then `systemctl restart systemd-journald`.

### Apache access and error logs

Apache's logs are the largest single directory on a busy host. Confirm
`/etc/logrotate.d/apache2` exists and is being run, and that rotation is
capped by size as well as by age:

```
/var/log/apache2/*.log {
        daily
        rotate 14
        maxsize 100M
        missingok
        notifempty
        compress
        delaycompress
        sharedscripts
        postrotate
                if invoke-rc.d apache2 status > /dev/null 2>&1; then
                        invoke-rc.d apache2 reload > /dev/null 2>&1
                fi
        endscript
}
```

Verify rotation is actually happening — a stale `logrotate` timer is invisible
until the disk is full:

```bash
systemctl status logrotate.timer && logrotate -d /etc/logrotate.conf 2>&1 | tail -30
```

### Kernel and auth logs

`kern.log`, `auth.log` and `btmp` are covered by `/etc/logrotate.d/rsyslog`.
`btmp` records failed logins and grows under SSH brute force; 71 MB of it was
present at the time of the incident.

## Recovering a full disk

Find the weight before deleting anything:

```bash
df -h /; df -i /; du -xh --max-depth=2 / 2>/dev/null | sort -h | tail -30
```

`df -i` matters as much as `df -h`. "No space left on device" is also what
Linux reports when inodes are exhausted, which needs the opposite fix — many
small files rather than a few large ones.

Safe to remove, in order of return:

```bash
journalctl --vacuum-size=200M
rm -f /var/log/kern.log.* /var/log/btmp.1 /var/log/ufw.log.*
truncate -s 0 /var/log/kern.log /var/log/btmp /var/log/ufw.log
apt-get clean
rm -rf /var/crash/* /root/.cache
```

Use `truncate -s 0` rather than `rm` on any file a running process still holds
open. Deleting such a file does not return its space until the process
restarts; truncating returns it immediately.

**Never** clear `/srv/ggcms/`. That is site content — uploaded images and
per-site payload — and it is not in the code repository.

## Refusing crawlers that ignore robots.txt

Measured on 31 August 2026, in the CLI, on the production host:

```
/Curve/                    0.09s   225,862 bytes   a real page
/w.php                     0.31s       334 bytes   a 404
/Post/Hoary/Prey/Armlet/   0.39s       334 bytes   a 404
```

The engine is not slow. A full page renders in ninety milliseconds. But this
host has **one core** and takes roughly **fourteen requests a second**, which at
~0.3 core-seconds each is about four times more work than it can do — so the
queue grows, and the same page that renders in 0.09s answers in fourteen.

Note that **a 404 costs three times a real page**, because the four redirect
handlers each walk the entry graph before giving up. Junk traffic is the most
expensive traffic here, and it cannot be cached: the page cache will not store
an error page, so every repeat is a fresh render.

`robots.php` asks the AI and SEO crawlers to leave. Bytespider and a share of
the generic `bot`/`spider` traffic ignore it. Refusing them at Apache costs
microseconds instead of 0.3 seconds:

```apache
#  /etc/apache2/conf-available/block-bots.conf

SetEnvIfNoCase User-Agent "(GPTBot|ClaudeBot|anthropic-ai|Claude-Web|Google-Extended|Applebot-Extended|meta-externalagent|Bytespider|CCBot|Diffbot|Omgilibot|ImagesiftBot|Amazonbot|AhrefsBot|SemrushBot|DataForSeoBot|MJ12bot|DotBot|BLEXBot|MathPicDatasetCrawler|Baiduspider|Sogou|msh-pdfmin)" ggcms_refused_bot

<Directory /var/www/html>
	<RequireAny>
		Require expr "%{THE_REQUEST} =~ m#^[A-Z]+ /robots[.]txt[? ]#"
		<RequireAll>
			Require all granted
			Require not env ggcms_refused_bot
		</RequireAll>
	</RequireAny>

	<If "reqenv('ggcms_refused_bot') != ''">
		LogLevel authz_core:crit
	</If>
</Directory>
```

The `<If>` block keeps the refusals out of `error.log`. Without it `authz_core`
logs every one as AH01630 at error level, and on a crawled host they drown
everything else -- 99.9% of the error log on 14 September 2026. They still
appear in `access.log` as 403s.

**robots.txt must stay readable to the refused**, because RFC 9309 reads a 4xx
there as "no restrictions". It is exempted by `THE_REQUEST`, not by a
`<LocationMatch>`: `robots.txt` is rewritten to `index.php` and the access check
runs again on that internal redirect, where a location match on the original
path no longer applies. That mistake answered 449 refused agents with 403 on
13 September 2026.

**Behind nginx, Apache alone is not enough.** nginx answers page-cache hits from
disk without reaching Apache, so the same list must also be refused in nginx: a
`map` on `$http_user_agent` that exempts `/robots.txt`, checked with a bare
`if (...) { return 403; }` at server level, ahead of the cache `try_files`.

```bash
a2enconf block-bots && apache2ctl configtest && systemctl reload apache2
```

The list is deliberately the same one `robots.php` names and the nginx map
refuses, so the polite refusal and the enforced ones never disagree. **Search
engines are absent from all three** — Googlebot, Bingbot, DuckDuckBot, PetalBot
and SeekportBot send readers. The list is AI crawlers and SEO-tool spiders only.

**The AI search crawlers are absent too, since 29 October 2026.**
OAI-SearchBot, ChatGPT-User, Claude-SearchBot, PerplexityBot and Amzn-SearchBot
fetch a page to quote and link it in an answer, so refusing them kept these
sites out of AI answers: 5 readers arrived from chatgpt.com in September and
October, against 13 from Gemini, which reads through Googlebot. What stays
refused is the training crawlers, the SEO-tool spiders, and agents that send no
readers at all (Baiduspider, msh-pdfmin). Allowing or refusing one means
changing all three lists in the same deploy.

On the sites behind Cloudflare, two more things can refuse a crawler before it
reaches nginx: the dashboard's AI-bot blocking, and its edge cache, which can
serve an old robots.txt for hours after a deploy. Purge `/robots.txt` there
after changing the lists.

To check it took, and to watch the effect:

```bash
curl -s -o /dev/null -w '%{http_code}\n' -A 'GPTBot' -H 'Host: revoltlib.com' http://127.0.0.1/
uptime
```

The first should print `403`; the same with `-A 'OAI-SearchBot'` should print
`200`. Load should fall over the following minutes.
Reverse it with `a2disconf block-bots && systemctl reload apache2`.

## Packages that quietly take a URL path

Installed 2023-10-29, found 2026-08-31. For nearly three years, **every
JavaScript file on all seventeen sites returned 404** — tooltips, clickable
rows, like/dislike and the audio controls were inert — and nothing in this
codebase was at fault.

The Debian package `javascript-common` ships an Apache configuration:

```apache
Alias /javascript /usr/share/javascript/
```

An `Alias` is resolved before `.htaccess`, before the front controller, before
anything here gets a say. Every request for `/javascript/anything.js` was sent
to Debian's own JavaScript tree, which does not contain these files, and
Apache returned its own 404 without the CMS ever being started. The files were
present, readable, and unreachable.

It arrives as a dependency of `libjs-jquery` and `libjs-jquery-ui`, and its
postinst runs `a2enconf`, so **it re-enables itself on every install and
upgrade**. Disabling the conf alone is not durable.

The durable form is three layers:

```bash
apt-get purge -y javascript-common
dpkg-divert --local --rename --add /etc/apache2/conf-available/javascript-common.conf
printf 'Package: javascript-common\nPin: release *\nPin-Priority: -1\n' > /etc/apt/preferences.d/no-javascript-common
```

The purge removes it, the divert claims the conf path so a forced reinstall
cannot put the file back where Apache reads it, and the pin makes apt refuse
the package outright — including as a dependency, which will look like a
broken install one day and is the intended behaviour.

The general lesson is worth more than the specific package. **A distribution
package can claim a URL path on this host, and it will do so silently.** When
static files that demonstrably exist return Apache's own 404 rather than the
CMS's, read `/etc/apache2/conf-enabled/` before reading any code. Note that
`grep -r` does not follow the symlinks in that directory; use `grep -rR` or
read `conf-available/` directly, or the offending line will not appear.

## Certificates

Certificates are issued by Let's Encrypt through certbot and last 90 days.
Renewal is automatic via `certbot.timer`; the timer is reliable, and every
observed failure has been an environmental one underneath it.

```bash
certbot certificates                       # expiry for every cert
systemctl status certbot.timer             # is renewal even scheduled
certbot renew                              # renew everything eligible
certbot renew --dry-run                     # rehearse without spending quota
```

`certbot renew` reuses the authenticator stored at issue time, so every
certificate must be **webroot**, answering from `/var/www/html`. nginx owns
port 80 and serves `/.well-known/acme-challenge/` from that folder for every
site; Apache listens only on 127.0.0.1:8443, so a certificate issued with
`--apache` or `--standalone` can never renew here. `DomainInstaller` issues new
certificates through the webroot, and there is no installer: nginx reads the
files under `live/` directly. `renewal-hooks/deploy/ggcms-reload-nginx.sh`
reloads nginx after each renewal so the new certificate is actually served.

On 25 November 2026 seventeen of nineteen certificates were six days from
expiry because they were still `--apache`. Every twelve-hourly attempt failed,
silently, and gracefully restarted Apache seventeen times in a minute.

```bash
check_certificates.php                        # every certificate: expiry, method, challenge probe
check_certificates.php --cert=revoltlib.com   # one
check_certificates.php --repair               # move apache/standalone to webroot, install the hook
```

`--repair` keeps each old renewal file under `/var/backups/ggcms/letsencrypt/`,
proves the new one with a staging dry run (restoring the old file if it
fails), and renews immediately when the certificate is inside 30 days. It runs
daily from cron, so a certificate added the old way fixes itself.

Renewal failures for a domain whose DNS no longer points at this host are
expected and harmless; certbot renews what it can and reports the rest.

## Where things live on disk

The root disk is small and holds what the machine runs; the attached volume
holds what the sites generate.  Anything that can be rebuilt belongs on the
volume.

| Volume | Size | Holds |
|---|---|---|
| `/` | 25 GB | OS, PHP, the engine, logs |
| `/mnt/nyc01` | 52 GB | `ggcms_cache/pages` (page cache), `ggcms_cache/documents` (generated PDF, RTF, TeX, SGML, EPUB), SQL and image backups, the stats archive |

Both caches are reached through symlinks, so no code knows where they are:
`/var/www/html/_cache` points at `ggcms_cache/pages`, and
`/usr/lib/ggcms/src/data` at `ggcms_cache/documents`.  The documents moved there
on 27 September 2026, taking the root disk from 13.6% free to 34.1%.
`bin/deploy.sh` excludes `src/data` without a trailing slash so that its
`--delete` pass leaves the link alone.

## Monitoring — what must be scheduled

GGCMS ships its own diagnostics under `usr/lib/ggcms/cli/`. They only help if
they run. Install as root's crontab:

```cron
# Installed on the live host 26 September 2026.  Each job logs under
# /var/log/ggcms/cron/ with a UTC timestamp per run; mail goes out only on
# exit 2.  Called through /usr/bin/php so a script's own line endings or
# execute bit can never stop it running.
15 3 * * *  backup_all_databases.php --all-databases --quiet   -> backup.log
30 6 * * *  confirm_database_backup.php --quiet                 -> confirm.log
0 6 * * *   check_free_space.php --path=/ --path=/mnt/nyc01 --quiet -> disk.log
45 6 * * *  check_certificates.php --repair --quiet             -> certificates.log
0 7 * * *   server_error_counts.php                            -> errors.log
0 6 * * 1   check_schema.php --check=columns                   -> schema.log
0 6 * * 2   scan_images.php revoltlib.com                      -> images.log
0 6 * * 3   check_image_references.php revoltlib.com           -> image-references.log
0 4 2 * *   archive_stats.php --apply                          -> stats-archive.log
15 * * * *  /opt/ggcms/bin/refresh_db_host.sh                  -> dbhost.log
```

One more line belongs in that crontab once J-267 ships; until it is added,
the search boxes simply offer the site's starting searches and nothing else:

```cron
30 7 * * *  build_search_suggestions.php --all                 -> search-suggestions.log
```

`issues_404.php` and `show_table_sizes.php` stop to ask for a domain, so they
cannot run unattended and are not scheduled.  `crontab -l` on the host is the
authority; the full lines, redirections and mail tests included, are there.

The 03:15 backup still runs, but since 4 November 2026 it dumps only the sites
whose `NightlyDatabaseBackup()` global is TRUE, and by default none are -- see
`etc/ggcms/clonefrom/site/backup.php`. Each site's newest dump is kept, and
`confirm_database_backup.php` does not call it stale. `--force` dumps every
site regardless.

Cron mails its output to root. `You have new mail` at login is a signal, not
decoration — it was present, unread, throughout the outage.

A crude external check is worth more than any of the above, because it survives
the host being wholly unresponsive. From any machine that is not this one:

```bash
curl -sS -o /dev/null -w '%{http_code} %{time_total}s\n' https://revoltlib.com/
```

Anything other than `200` in under a second wants investigating. An expired
certificate returns no HTTP code at all.

## Decommissioning a site

Removing a domain touches five places. Missing any one of them leaves either a
broken vhost, an orphaned renewal that fails forever, or content on disk that
nobody remembers paying for.

Using `abstractcon.com` as the worked example:

```bash
# 1. Take the vhost out of Apache and reload
a2dissite abstractcon.com.conf abstractcon.com-le-ssl.conf
systemctl reload apache2

# 2. Retire the certificate, so certbot stops trying to renew it forever
certbot delete --cert-name abstractcon.com

# 3. Archive the site's content before removing it
tar czf /root/abstractcon.com-content-$(date +%F).tar.gz /srv/ggcms/abstractcon.com/
# copy that archive off the host, verify it, and only then:
rm -rf /srv/ggcms/abstractcon.com/

# 4. Archive and remove logs and configuration
tar czf /root/abstractcon.com-logs-$(date +%F).tar.gz /var/log/ggcms/abstractcon.com/
rm -rf /var/log/ggcms/abstractcon.com/ /etc/ggcms/abstractcon.com/
rm -f /etc/apache2/sites-available/abstractcon.com*.conf

# 5. Dump and drop the database, if the site had its own
mysqldump -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p abstractcon > /root/abstractcon-$(date +%F).sql
```

Then remove the site's template directory from this repository
(`usr/lib/ggcms/src/templates/<site>/`) and delete the DNS records:

```bash
doctl compute domain records list abstractcon.com
doctl compute domain delete abstractcon.com
```

Archive first, verify the archive opens, and only then delete. There is no
undo on any of these steps.

## A reload is not always a reload

Verify a configuration change took effect. Do not assume it did because the
command exited zero.

On 3 September 2026 several `systemctl reload nginx` calls reported success,
`nginx -t` passed, and `nginx -T` showed the new configuration -- and the
running server went on using the old one. A rule that answered invented paths
with a 404 sat in the config for twenty minutes doing nothing while the
requests it was written for went on reaching the engine. It only took effect
after `systemctl restart nginx`.

`nginx -T` reads the files from disk. It tells you the configuration parses. It
does not tell you the running process is using it.

The same caution belongs on Apache: Ben's recollection is that a reload there
has needed doing twice to take, which was not written down anywhere before
this.

**How to check.** Change something observable and observe it, rather than
trusting the exit code:

```bash
curl -sk -o /dev/null -w "%{http_code} %{size_download}
" https://example.com/some/path
```

A 404 of 162 bytes is nginx answering. A 404 of 334 bytes is GGCMS answering,
which means the request reached Apache and whatever was supposed to stop it did
not.

## GGCMS HTTPS response headers

The private nginx configuration applies HSTS for one year on HTTPS without
subdomains or preload. HTTPS responses also send `nosniff`, the
`strict-origin-when-cross-origin` referrer policy, `SAMEORIGIN` frame protection
and a permissions policy disabling camera, microphone and geolocation.

The baseline page CSP is report-only. Browser violations can be inspected in
DevTools for the rollout. The existing restrictive tenant-SVG policy remains
enforced. The shared header include is repeated in locations declaring their
own `add_header` so that nginx also attaches the policy to cached pages, files
and errors.
