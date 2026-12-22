#!/bin/sh
#
#  GGCMS deployment.
#
#  Pulls the current main branch and syncs it into place on a live host.
#  Run as root on the server:
#
#      /opt/ggcms/bin/deploy.sh
#
#  See Docs/Deployment.md for first-time setup and for what this does not do.
#

set -e

REPO="${GGCMS_REPO:-/opt/ggcms}"

if [ ! -d "$REPO/.git" ]; then
	echo "deploy: $REPO is not a git checkout.  See Docs/Deployment.md." >&2
	exit 1
fi

if [ "$(id -u)" -ne 0 ]; then
	echo "deploy: must run as root (it writes to /usr/lib, /etc and /var/www)." >&2
	exit 1
fi

		#  Refuse to deploy on a full disk.  A half-written sync is worse
		#  than no sync, and this host has been here before.

		#  An answer that is not a number refuses too.  Compared as one, the
		#  test fails, the if reads the failure as "enough", and the deploy
		#  goes on blind (J-727).

available_kb=$(df -Pk / | awk 'NR==2 {print $4}') || available_kb=""

case "$available_kb" in
	""|*[!0-9]*)
		echo "deploy: could not read the free space on / (df said '$available_kb').  Refusing." >&2
		exit 1
		;;
esac

if [ "$available_kb" -lt 524288 ]; then
	echo "deploy: less than 512MB free on /.  Refusing.  See Docs/Operations.md." >&2
	df -h /
	exit 1
fi

		#  Fetch.  --ff-only so a divergent local state fails loudly
		#  rather than producing a merge commit nobody asked for.

		#  A detached HEAD is a rollback (Docs/Deployment.md, "Rolling
		#  back"): the commit was chosen by hand, so it is deployed as it is.
		#  Pulled, git refused with "You are not currently on a branch" and
		#  the rollback stopped before it copied anything (J-727).

		#  Only symbolic-ref's own "not a branch" answer, exit 1, means
		#  detached.  Git's fatal errors (a broken or unreadable checkout,
		#  exit 128) used to land in the same else and deploy whatever was
		#  on disk as if it were a rollback, so they refuse, and so does a
		#  detached HEAD that names no commit git can read.  HEAD^{commit}
		#  makes git open the object and check it is a commit: a bare
		#  --short only shortened the name, and forty 1s deployed as
		#  "rollback 1111111" (Lola, 20 Dec 2026).

cd "$REPO"

head_status=0
git symbolic-ref -q HEAD >/dev/null || head_status=$?

if [ "$head_status" -eq 0 ]; then
	echo "==> pulling"
	git pull --ff-only
elif [ "$head_status" -eq 1 ] && rollback=$(git rev-parse -q --verify --short 'HEAD^{commit}'); then
	echo "==> detached at $rollback, a rollback: not pulling"
else
	echo "deploy: git could not read the checkout in $REPO (symbolic-ref said $head_status).  Refusing." >&2
	exit 1
fi

		#  Both repositories are pulled before anything is copied, and the
		#  configuration goes in ahead of the engine.  The configuration
		#  checkout used to be pulled halfway through, after the engine was
		#  already in place: on 18 October 2026 a new entry-child.php landed
		#  at 23:05:15, the clonefrom.php that defines AssociationSectionCode()
		#  for it at 23:05:18 after a network round trip, and two RevoltLib
		#  pages in between died on "Call to undefined method
		#  globals::AssociationSectionCode()".  Configuration only adds
		#  methods that new engine code calls, so copied first it is merely
		#  early; copied second it is missing.

CONFIG="${GGCMS_CONFIG_REPO:-/opt/ggcms-config}"

if [ -d "$CONFIG/.git" ]; then
	( cd "$CONFIG" && git pull --ff-only )
fi

echo "==> config    -> /etc/ggcms/"

		#  No --delete.  Sites may hold local configuration that is not
		#  tracked, and losing it silently would be unrecoverable.

rsync -a "$REPO/etc/ggcms/" /etc/ggcms/

		#  Site configuration, from the second repository -- see below for
		#  what that repository is.  No --delete: a host may carry a domain
		#  this checkout does not know about, and deleting a site's config
		#  would take that site down with nothing to restore from but this
		#  repository's history.

if [ -d "$CONFIG/etc/ggcms" ]; then
	echo "==> site config   -> /etc/ggcms/"
	rsync -a "$CONFIG/etc/ggcms/" /etc/ggcms/
fi

echo "==> engine    -> /usr/lib/ggcms/"

		#  --delete here is deliberate: /usr/lib/ggcms is pure code, and a
		#  file removed from the repository must disappear from the host.
		#
		#  Except that it is not quite pure code.  src/data/ holds generated
		#  documents -- the RTF, TEX, SGML, OPDS and PDF renderings the format
		#  classes cache to disk -- and it is not in the repository.  The first
		#  deploy of this script deleted it, and every document-format request
		#  afterwards failed on fopen() returning false.  Excluded, and
		#  recreated below in case it is missing.
		#
		#  Excluded as src/data, with no trailing slash.  On the live host it
		#  is a symlink to the data volume -- see Operations.md -- and rsync
		#  reads a trailing slash as "directories only", so src/data/ would
		#  stop matching the link and --delete would remove it.

		#  src/templates/ is excluded from the --delete pass and synced
		#  below instead.  The engine repository carries only the default
		#  template set; every site's own templates live in the private
		#  configuration repository, and a --delete here would remove them
		#  from the host on the first deploy after they moved.
		#
		#  Excluding rather than resyncing afterwards is deliberate.  It
		#  means a host with no configuration checkout leaves the templates
		#  it already has alone, instead of deleting them and restoring
		#  them a moment later -- or, if the checkout is missing, deleting
		#  them and stopping there.
		#
		#  src/modules/private/ is excluded for the same reason: it holds
		#  the modules that belong to the private repository, synced below
		#  with the site templates.

rsync -a --delete --exclude 'src/data' --exclude 'src/templates/' --exclude 'src/modules/private/' "$REPO/usr/lib/ggcms/" /usr/lib/ggcms/

echo "==> templates -> /usr/lib/ggcms/src/templates/"

		#  The default set is wholly the engine's, so it gets --delete
		#  scoped to itself.

rsync -a --delete "$REPO/usr/lib/ggcms/src/templates/default/" /usr/lib/ggcms/src/templates/default/

echo "==> docroot   -> /var/www/html/"

		#  No --delete.  The page cache lives under the document root and
		#  is not in the repository; deleting it here would be merely
		#  wasteful, but user-dropped files would be gone for good.

rsync -a "$REPO/var/www/html/" /var/www/html/
cp -a "$REPO/var/www/ggcms_install_directories.php" /var/www/
cp -a "$REPO/var/www/ggcms_cli_directories.php" /var/www/

		#  Server configuration, from the second repository.
		#
		#  GreenGluonCMS_Unhireable holds what lives outside the engine --
		#  Apache's vhosts and confs, and anything else the host needs that is
		#  not GGCMS itself.  It is separate because it is private: this
		#  repository is public and server configuration is not.
		#
		#  Skipped rather than fatal when the checkout is absent, so a host
		#  that has not got it yet still deploys the engine.  Clone it with
		#
		#      cd /opt && git clone <url> ggcms-config
		#
		#  No --delete, ever, anywhere under /etc/apache2.  That tree holds
		#  Apache's own shipped configuration, the certbot-managed vhosts, and
		#  everything not yet copied into the repository.  Deleting what is not
		#  in the repo would take the sites off the internet.
		#
		#  Only the -available directories are synced.  The -enabled ones are
		#  symlink farms managed by a2enconf and a2ensite; a symlink through
		#  rsync-from-git fails quietly and leaves Apache reading nothing.
		#  Enabling stays a deliberate one-time act on the host.

if [ -d "$CONFIG/.git" ]; then
	echo "==> server config -> /etc/apache2/"

	for available in conf-available sites-available mods-available; do
		if [ -d "$CONFIG/etc/apache2/$available" ]; then
			rsync -a "$CONFIG/etc/apache2/$available/" "/etc/apache2/$available/"
		fi
	done

		#  The two top-level files, which are configuration in their own
		#  right rather than directories of it.  Without this the repository
		#  can hold an edit to apache2.conf that never reaches the host --
		#  which is exactly what happened to the global ServerName.
		#
		#  Named one at a time rather than syncing etc/apache2/ wholesale.
		#  That directory also contains the -enabled symlink farms, and
		#  rsyncing symlinks out of a git checkout leaves Apache reading
		#  nothing.  Adding a file here should be a deliberate act.
		#
		#  envvars and magic are captured in the repository for reference
		#  but deliberately not synced.  envvars is sourced by apache2ctl
		#  itself and sets the user Apache runs as; getting it wrong stops
		#  the server rather than misconfiguring it, and it has never needed
		#  to change.

	for toplevel in apache2.conf ports.conf; do
		if [ -f "$CONFIG/etc/apache2/$toplevel" ]; then
			rsync -a "$CONFIG/etc/apache2/$toplevel" "/etc/apache2/$toplevel"
		fi
	done

		#  Site templates, which live here rather than in the public engine
		#  repository because they describe real sites.  Site configuration
		#  -- per-domain overrides, and the com.<site>.php files that hold
		#  database credentials -- went in before the engine, above.
		#
		#  No --delete.  A host may carry a domain this checkout does not
		#  know about, and deleting a site's templates would take that site
		#  down with nothing to restore from but this repository's history.

	if [ -d "$CONFIG/usr/lib/ggcms/src/templates" ]; then
		echo "==> site templates -> /usr/lib/ggcms/src/templates/"
		rsync -a "$CONFIG/usr/lib/ggcms/src/templates/" /usr/lib/ggcms/src/templates/
	fi

		#  Private modules: the modules that, like the site templates, hold
		#  what is particular to real sites, loaded as any other with
		#  ggreq('modules/private/...').  The folder belongs wholly to this
		#  repository, so it gets --delete scoped to itself, as the default
		#  templates do in the engine's.

	if [ -d "$CONFIG/usr/lib/ggcms/src/modules/private" ]; then
		echo "==> private modules -> /usr/lib/ggcms/src/modules/private/"
		mkdir -p /usr/lib/ggcms/src/modules/private
		rsync -a --delete "$CONFIG/usr/lib/ggcms/src/modules/private/" /usr/lib/ggcms/src/modules/private/
	fi

		#  House ads: the network's sites advertising one another, which
		#  name real sites and so live in this repository.  Into the docroot
		#  rather than beside the engine so that nginx serves them as files
		#  and an ad never wakes Apache.  The folder is wholly this
		#  repository's, so --delete scoped to it takes a retired ad off
		#  every site.  See javascript/house-ads.js.

	if [ -d "$CONFIG/var/www/html/houseads" ]; then
		echo "==> house ads -> /var/www/html/houseads/"
		mkdir -p /var/www/html/houseads
		rsync -a --delete "$CONFIG/var/www/html/houseads/" /var/www/html/houseads/
	fi
else
	echo "==> server config -- no checkout at $CONFIG, skipping"
fi

		#  Generated-document cache.  Created if absent; never deleted.  A
		#  symlink to the data volume counts as present.

echo "==> generated document cache"
mkdir -p /usr/lib/ggcms/src/data
chown www-data /usr/lib/ggcms/src/data

		#  Every site's stylesheet, built from the engine's layers and the
		#  site's theme.css -- see Docs/Styling.md.  Before the permissions
		#  step, so www-data owns what it writes.  A failed build leaves the
		#  previous stylesheets and their manifest in place, and pages keep
		#  linking them; it is reported, not fatal.

echo "==> stylesheets"
php /usr/lib/ggcms/cli/scripts/internal/style/build_stylesheets.php --quiet || echo "deploy: stylesheet build failed; the previous build is still being served" >&2

		#  git does not preserve an execute bit that was never committed,
		#  and without one even root cannot run these.

echo "==> permissions"
chmod +x /usr/lib/ggcms/cli/scripts/*/*/*.php
chown -R www-data /usr/lib/ggcms /etc/ggcms /var/www
chmod 755 /var/www

		#  restart, not reload.  opcache revalidates each file independently
		#  every two seconds, and rsync writes them one at a time, so for a
		#  moment after a deploy a new file can be compiled against an old one.
		#  On 3 September 2026 that was a new entry-navigation.php calling a
		#  method that only existed in the new SimpleORM.php, which was still
		#  the old one in the cache: "Call to undefined method
		#  view::EntrySiblingURL()", on live pages, after a deploy that
		#  reported success.
		#
		#  A reload does not clear opcache.  A restart does, and it costs a
		#  second of connections that nginx is holding anyway.

echo "==> restarting apache"
apache2ctl configtest
systemctl restart apache2

		#  nginx sits in front of Apache and owns 80 and 443; Apache serves
		#  every render on 8443, unchanged but for its port number.  The
		#  header of ggcms.conf says why.
		#
		#  This runs AFTER the Apache restart deliberately.  Reloaded first,
		#  nginx would try to bind 80 and 443 while Apache still held them.
		#
		#  sites-available only, as with Apache -- the -enabled symlink is
		#  made once by hand, so a deploy can never silently enable or
		#  disable a front end.

if [ -d "$CONFIG/etc/nginx/sites-available" ]; then
	echo "==> nginx config -> /etc/nginx/"

	rsync -a "$CONFIG/etc/nginx/sites-available/" "/etc/nginx/sites-available/"

		#  nginx.conf too, when the configuration repository carries one.
		#
		#  It did not, until 5 September 2026, and that cost a full front-end
		#  outage: open_file_cache was raised past the 1024 descriptors a
		#  worker is given, accept4() began failing with "Too many open files",
		#  and nginx stopped answering on every site while systemd still
		#  reported it active.  The fix -- worker_rlimit_nofile -- belongs in
		#  the main context, which no file under sites-available can reach, so
		#  it was applied by hand to a file nothing tracked.  A package upgrade
		#  would have reverted it silently and returned the outage with no diff
		#  anywhere to explain it.
		#
		#  Optional on purpose: an installation that has not adopted the file
		#  keeps whatever its distribution shipped, and this stays a no-op.

	if [ -f "$CONFIG/etc/nginx/nginx.conf" ]; then
		rsync -a "$CONFIG/etc/nginx/nginx.conf" "/etc/nginx/nginx.conf"
	fi

		#  Never reload a front end that would not start.  nginx -t validates
		#  without touching the running server, so a failed test here leaves
		#  the previous configuration serving rather than nothing at all.

	if nginx -t 2>/dev/null; then
		systemctl reload nginx
	else
		echo "deploy: nginx config did not validate; left the running one alone" >&2
		nginx -t
		exit 1
	fi
fi


		#  Cloudflare keeps every public page for four hours and cannot see a
		#  deploy, so changed code would reach readers on the edge hours late.
		#  Last, once Apache serves the new code: purged earlier, the edge
		#  could refill from the old.  A failed purge warns and goes on -- the
		#  deploy itself has worked, and the pages age out on their own.

echo "==> purging Cloudflare's cache"
purge_status=0
php /usr/lib/ggcms/cli/scripts/public/cache/purge_edge_cache.php --all --quiet || purge_status=$?
case $purge_status in
	0|1) ;;
	*) echo "deploy: Cloudflare purge failed for the zones above; they will age out within four hours" >&2 ;;
esac

echo "==> deployed $(git rev-parse --short HEAD)"
