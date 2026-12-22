# Deployment

Historically there was no deployment process. The production host had no git
checkout of any kind; `cli/scripts/internal/source/backup_code.php` built a
tarball, and code reached the server by being copied there. This document
replaces that with a pull from Codeberg.

## The model

The repository tree mirrors a deployed host's filesystem, so deployment is a
copy to `/`. That property is worth preserving — it makes "what is on the
server" answerable by reading the repo.

The host keeps a checkout at `/opt/ggcms`, well away from the paths it serves
from. `bin/deploy.sh` pulls that checkout and syncs it into place.

```
Codeberg  --git pull-->  /opt/ggcms  --rsync-->  /usr/lib/ggcms
                                                 /etc/ggcms
                                                 /var/www/html
```

Nothing is served from `/opt/ggcms`, so a half-finished pull cannot be
executed by a visitor, and `.git` never sits inside a document root.

## First-time setup

If the Codeberg repository is public, the host needs no credentials at all —
an anonymous HTTPS clone can pull forever:

```bash
git clone https://codeberg.org/holdoffhunger/GreenGluonCMS.git /opt/ggcms
chmod +x /opt/ggcms/bin/deploy.sh
```

If it is private, generate a key on the host and register it on Codeberg as a
**deploy key with write access disabled**, so a compromised web server cannot
push:

```bash
ssh-keygen -t ed25519 -C "lamp-s-1vcpu-1gb-nyc1-01 deploy" -f /root/.ssh/id_ed25519_codeberg
cat /root/.ssh/id_ed25519_codeberg.pub    # paste into Codeberg → Settings → Deploy Keys
git clone git@codeberg.org:holdoffhunger/GreenGluonCMS.git /opt/ggcms
```

The checkout is roughly 200 MB with history. Confirm the disk can take it
before cloning — see [Operations.md](Operations.md).

## Deploying

The host pulls from **Codeberg**, which is the canonical repository, for both
`/opt/ggcms` and `/opt/ggcms-config`. Work merged on GitHub is not deployable
until GitHub `main` has been pushed to Codeberg `main`. That is always a plain
fast-forward; never force it. Before deploying, check the commit is there:

```bash
git -C /opt/ggcms fetch && git -C /opt/ggcms log origin/main -1
git -C /opt/ggcms-config fetch && git -C /opt/ggcms-config log origin/main -1
```

```bash
/opt/ggcms/bin/deploy.sh
```

It will:

1. **Refuse to run on a full disk.** Under 512 MB free, it stops. A
   half-written sync is worse than no sync, and this host has been there. If
   `df`'s answer can't be read as a number, it stops too.
2. `git pull --ff-only`. A divergent local state fails loudly instead of
   producing a merge commit nobody asked for. On a detached HEAD, a rollback
   (see "Rolling back"), it deploys the checked-out commit without pulling.
3. rsync the engine to `/usr/lib/ggcms/` **with `--delete`**, so a file removed
   from the repository disappears from the host.
4. rsync `/etc/ggcms/` and `/var/www/html/` **without `--delete`**, because
   sites may hold untracked local configuration and the page cache lives under
   the document root.
5. `chmod +x` the CLI entry points. Git will not restore an execute bit that
   was never committed, and without one **even root cannot run them** — root
   bypasses read and write permission checks but not execute. This is the cause
   of `Permission denied` followed by `sudo: command not found`.
6. `chown -R www-data` and reset `/var/www` to 755.
7. `apache2ctl configtest`, then **restart** Apache, not reload. A reload
   keeps opcache, and on 3 September 2026 that left a new file compiled against
   an old one on live pages. The restart costs about a second of connections
   that nginx holds anyway.
8. Sync nginx's config from the configuration repository, and reload nginx only
   if `nginx -t` passes.

From the configuration repository, when the host has its checkout at
`/opt/ggcms-config`, the same run also syncs, all **without `--delete`**:

- `etc/ggcms/` into `/etc/ggcms/`, **before** the engine (new engine code can
  call configuration methods that must already be there);
- Apache's `conf-available`, `sites-available` and `mods-available`, and its
  `apache2.conf` and `ports.conf`, before the restart;
- the site templates, and with `--delete` scoped to each, the private modules
  and the house ads;
- nginx's `sites-available` and, if the repository has one, `nginx.conf`.

It then builds every site's stylesheet, and last, once Apache serves the new
code, purges Cloudflare's cache.

**The vhosts are the repository's.** certbot wrote each site's TLS vhost on
the host (`<site>-le-ssl.conf` in `sites-available`), and the configuration
repository holds a copy of every one. A certificate renewal doesn't touch them, but
`certbot --apache` for a new site or a changed list of names edits the host's
copy in place, and the next deploy puts the repository's copy back over it.
After running certbot that way, copy the changed vhost into the configuration
repository before the next deploy.

The page cache is **not** flushed. It lives under the document root, which is
synced without `--delete`, and a deploy leaves it alone. Never flush it on
production ([Environments.md](Environments.md), rule 7). When a change alters
what pages render, they are warmed on int, which renders every page from a
fresh copy of production's data, and the rendered pages are laid over
production's cache: the WarmingPages skill in the App Hub's GGCMS skills has
the steps.

## What deployment does not touch

| | Why |
|---|---|
| `php.ini` | Holds the database credentials in `mysqli.default_*`. Not in the repository. |
| `/srv/ggcms/<domain>/` | Site content and uploaded images, gigabytes of it. Backed up separately. |
| `/etc/hosts` | Pins the managed database's address. Maintained by `bin/refresh_db_host.sh`, not by deployment. See below. |
| `/var/log/` | Logs. |
| `/etc/apache2/sites-enabled`, `conf-enabled`, `mods-enabled` | Symlink farms made by `a2ensite`, `a2enconf` and `a2enmod`. Enabling or disabling anything stays a deliberate act on the host. |
| Let's Encrypt anything | Managed by certbot and its timer. |
| The database | No migrations run automatically. |

## The database host is pinned

The database is not on the droplet. It is a DigitalOcean managed MySQL,
reached over the network at `mysqli.default_host`, and PHP under prefork has
no connection pool — so every request resolves that hostname before it can do
anything at all.

DigitalOcean publishes it with a **30 second TTL**. On 5 September 2026
`systemd-resolved` had served 33,691 lookups from cache against 1,042,019
misses: a 3% hit rate, meaning effectively every page view went out to the
network for DNS. And this droplet's DNS is lossy. Measured the same morning,
bypassing the cache entirely:

```
dig @67.207.67.3   6 of 10 succeeded
dig @1.1.1.1       2 of 10 succeeded
```

A dropped packet means `DBStart()` cannot connect, `IsLinkOpen()` returns
false, and `DBAccess.php` rethrows an uncaught fatal. That was **4,672 five
hundreds served to real visitors in thirteen hours**, along with the 504s, and
it is why `check_domain.php` occasionally reports a CAA record that does not
exist.

So the address is written into `/etc/hosts`, which glibc consults before DNS.
mysqli still connects *by hostname*, so when `ggcms.database_ca` turns TLS on
(see Installation.md), the certificate is verified against that name, not
against the pinned address. Until 12 Oct 2026 the engine didn't use TLS at all,
whatever this line used to say.

**This is a pin, not a fact.** DigitalOcean can move the address on failover
or during maintenance, and a stale pin takes all seventeen sites down. That is
what `bin/refresh_db_host.sh` is for:

```bash
15 * * * * /opt/ggcms/bin/refresh_db_host.sh
```

It reads the hostname and port from `php.ini` rather than holding its own
copy, resolves with `dig` against named DNS servers (DigitalOcean's two, then
1.1.1.1 and 8.8.8.8, taking turns; `GGCMS_DNS_SERVERS` overrides them), and
**requires four of eight lookups to agree**
before it will believe a new address — because a script that rewrote the pin
on a single answer would inherit exactly the unreliability the pin was added
to escape. Before writing, it opens a socket to the new address on the
database port; an address nothing is listening on is a failed lookup wearing a
plausible costume. Every rewrite leaves a timestamped backup beside the file
and a line in syslog.

If every lookup fails, it changes nothing and says so. That is the weather
here, and it is precisely when the pin is doing its job. If DNS agrees with
the pin but nothing answers on the database port, it says the database is
down and exits 1, rather than calling the pin correct.

**Never let it ask the local resolver.** `getent` reads `/etc/hosts`, and so
does a plain `dig`: it asks systemd-resolved's stub on 127.0.0.53, which
answers from `/etc/hosts` too. Until 29 November 2026 the script used a plain
`dig`, read its own pin back every hour, and logged "still correct". At the
Saturday maintenance window on 28 November, DigitalOcean moved the database
from 10.116.0.3 to 10.116.0.4. From 21:01 UTC every page not already in the
page cache timed out on every site, for 21 hours, until the pin was moved by
hand and Apache restarted to clear its stuck workers.

## Rolling back

```bash
cd /opt/ggcms
git log --oneline -10
git checkout <sha>
./bin/deploy.sh
```

`deploy.sh` sees the detached HEAD, says `not pulling`, and deploys that
commit as it is. Then `git checkout main` once the cause is understood, so the host is not left
detached and quietly diverging from what everyone believes is deployed.

## Verifying

```bash
php /usr/lib/ggcms/cli/scripts/internal/domain/check_domain.php
curl -sS -o /dev/null -w '%{http_code} %{time_total}s\n' https://revoltlib.com/
```

Run the check from a machine that is *not* the server as well. A host that is
wholly unresponsive cannot tell you it is unresponsive.

## Why not push-to-deploy

A Codeberg webhook or a bare repo with a `post-receive` hook would deploy on
every push, which sounds convenient and removes the moment where a human
decides that now is a good time to change production. On a single 1 GB droplet
running seventeen live sites with no staging environment, that moment is worth
keeping. Pull deliberately.
