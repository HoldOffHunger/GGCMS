#!/bin/bash
#
#  GGCMS on a development machine.
#
#  Lays both checkouts out the way bin/deploy.sh does on the live host --
#  same paths, same Apache and nginx configuration -- so a production fault
#  can be reproduced locally.  Nothing is pulled from git, and nothing public
#  is served:
#
#    nginx   :8000  (production: 80/443)  the site blocks become one localhost block
#    Apache  :8443  (as production)       one local vhost, self-signed certificate
#
#  Browse to http://localhost:8000/?domain=<site>; Handler's LocalHostHandler
#  picks the site.  Run as root.  Rerun after every edit.
#
#  Written for Ubuntu under WSL, where Windows' own web service holds port 80
#  and there is no systemd, hence `service` rather than `systemctl`.
#
#      GGCMS_REPO=/path/to/GGCMS GGCMS_CONFIG_REPO=/path/to/GGCMS_Unhireable bin/local_sync.sh

set -e

REPO="${GGCMS_REPO:-/mnt/e/GGCMS}"
CONFIG="${GGCMS_CONFIG_REPO:-/mnt/e/GreenGluonCMS_Unhireable}"

mkdir -p --mode=755 /etc/ggcms /usr/lib/ggcms /var/log/ggcms /srv/ggcms /var/www/html

echo "==> engine, templates, config, docroot"
rsync -a --delete --exclude 'src/data' --exclude 'src/templates/' --exclude 'src/modules/private/' "$REPO/usr/lib/ggcms/" /usr/lib/ggcms/
mkdir -p /usr/lib/ggcms/src/templates/default
rsync -a --delete "$REPO/usr/lib/ggcms/src/templates/default/" /usr/lib/ggcms/src/templates/default/
rsync -a "$REPO/etc/ggcms/" /etc/ggcms/
rsync -a "$REPO/var/www/html/" /var/www/html/
cp -a "$REPO/var/www/ggcms_install_directories.php" /var/www/
cp -a "$REPO/var/www/ggcms_cli_directories.php" /var/www/
# A machine-wide setting for both the local vhost and installed CLI.
touch /etc/ggcms/save-belt-keep-stages
rsync -a "$CONFIG/etc/ggcms/" /etc/ggcms/
rsync -a "$CONFIG/usr/lib/ggcms/src/templates/" /usr/lib/ggcms/src/templates/
		#  as deploy.sh does: the private repository's own modules
if [ -d "$CONFIG/usr/lib/ggcms/src/modules/private" ]; then
	mkdir -p /usr/lib/ggcms/src/modules/private
	rsync -a --delete "$CONFIG/usr/lib/ggcms/src/modules/private/" /usr/lib/ggcms/src/modules/private/
fi
		#  as deploy.sh does: the network's house ads, served as files
if [ -d "$CONFIG/var/www/html/houseads" ]; then
	mkdir -p /var/www/html/houseads
	rsync -a --delete "$CONFIG/var/www/html/houseads/" /var/www/html/houseads/
fi

echo "==> environment"
		#  This machine is int (J-419, Docs/Environments.md).  Beside /etc/ggcms,
		#  not in it: /etc/ggcms is laid out from the repositories above, and
		#  nothing from there must ever say "int" on production.  Production
		#  has no such file, and Environment::Name() reads its absence as
		#  production.
echo int > /etc/ggcms-environment
chmod 644 /etc/ggcms-environment

echo "==> apache"
		#  Production's top-level files, confs and module settings.  Not its
		#  sites: every one names a Let's Encrypt certificate this box has not
		#  got.  mods-available is copied but only what is enabled below loads.
rsync -a "$CONFIG/etc/apache2/apache2.conf" "$CONFIG/etc/apache2/ports.conf" /etc/apache2/
rsync -a "$CONFIG/etc/apache2/conf-available/" /etc/apache2/conf-available/
rsync -a "$CONFIG/etc/apache2/mods-available/" /etc/apache2/mods-available/
		#  One vhost in their place, on production's 8443, with Ubuntu's
		#  self-signed snakeoil certificate.  nginx does not verify it, as it
		#  does not in production.
cat > /etc/apache2/sites-available/fumiko-local.conf <<'EOF'
<VirtualHost *:8443>
	ServerName localhost
	DocumentRoot /var/www/html
	SSLEngine on
	SSLCertificateFile    /etc/ssl/certs/ssl-cert-snakeoil.pem
	SSLCertificateKeyFile /etc/ssl/private/ssl-cert-snakeoil.key
	ErrorLog  ${APACHE_LOG_DIR}/error.log
	CustomLog ${APACHE_LOG_DIR}/access.log combined
	#  J-419: the INT strip, on a page Apache answers to a visit straight to
	#  8443.  An output filter, so it runs after PHP has written the page
	#  cache: no cached file carries it.  nginx sends X-Forwarded-Proto and
	#  adds the strip itself, so not on what it asks for.  filter-errordocs:
	#  AddOutputFilterByType runs through mod_filter, which skips every
	#  response but a 200 without it, so a 404 or a 500 had no strip.  By
	#  type, never SetOutputFilter, which would rewrite a script holding the
	#  text of a closing body tag.
	<If "-z req('X-Forwarded-Proto')">
		SetEnv filter-errordocs 1
		AddOutputFilterByType SUBSTITUTE text/html
		Substitute "s|</body>|<div id='ggcms-int-banner' style='position:fixed;top:0;left:0;right:0;z-index:2147483647;height:16px;background:#b3261e;color:#fff;font:bold 11px/16px system-ui,sans-serif;text-align:center;letter-spacing:.08em;pointer-events:none;opacity:.92'>INT &middot; Fumiko</div></body>|i"
	</If>
</VirtualHost>
EOF
a2enmod -q rewrite ssl headers substitute php8.1 >/dev/null
a2ensite -q fumiko-local >/dev/null
a2dissite -q 000-default default-ssl >/dev/null 2>&1 || true

		#  Production's Apache also listens on 8080, and so would nginx on a
		#  host without Windows' own service holding port 80.  Only 8443 here.
sed -i 's/^Listen 8080$/# Listen 8080  (local_sync: unused)/' /etc/apache2/ports.conf

echo "==> nginx"
[ -f "$CONFIG/etc/nginx/nginx.conf" ] && rsync -a "$CONFIG/etc/nginx/nginx.conf" /etc/nginx/nginx.conf
		#  Snippets the site blocks include, such as the security headers
		#  (J-253), go across as they are; only ggcms.conf is rewritten below.
for inc in "$CONFIG"/etc/nginx/sites-available/*.inc; do
	if [ -f "$inc" ]; then rsync -a "$inc" /etc/nginx/sites-available/; fi
done

		#  Everything above the first server block -- the cache maps, the bot
		#  rules, the rate limits, the upstream -- verbatim.  Then the first
		#  real site block, made plain-HTTP on 8000 and named localhost.
awk '
	/^server \{/ && !head_done { head_done = 1 }
	!head_done { print; next }
	/^server \{/ { block = ""; inside = 1 }
	inside { block = block $0 "\n" }
	inside && /^\}/ {
		inside = 0
		if (block ~ /location @engine/ && !printed) { printf "%s", block; printed = 1 }
	}
' "$CONFIG/etc/nginx/sites-available/ggcms.conf" > /tmp/ggcms-local.conf

site=$(grep -m1 -oP '^\s*proxy_ssl_name\s+\K[^;]+' /tmp/ggcms-local.conf)
		#  J-705: the visitor's own scheme and port, for addresses built on a
		#  <site>.localhost:8000 page.  Production's block passes the host
		#  without its port and says https, and Apache here is https, so the
		#  engine built https://<site>.localhost/, where nothing listens.  The
		#  engine reads these two only on a .localhost name.  nginx's own
		#  redirects keep the port the same way.
sed -i \
	-e 's/^\(\s*\)proxy_set_header X-Forwarded-Proto https;/\1proxy_set_header X-Forwarded-Proto $scheme;\n\1proxy_set_header X-Forwarded-Port  $server_port;/' \
	-e 's/\$scheme:\/\/\$host/$scheme:\/\/$http_host/g' \
	/tmp/ggcms-local.conf
sed -i \
	-e '/^\s*listen /d' \
	-e 's/^\(\s*\)server_name .*;/\1listen 8000 default_server;\n\1server_name localhost;/' \
	-e '/ssl_certificate/d' \
	-e "s/$site/localhost/g" \
	/tmp/ggcms-local.conf
		#  J-419: the INT strip, on every HTML page nginx sends, cached or
		#  rendered.  nginx adds it on the way out, so the cache files on disk
		#  never hold it.  sub_filter can't read compressed text, so the .gz
		#  copies of cached pages are left unused here, and Apache is asked
		#  for plain text; nginx's own gzip still compresses the result.
cat > /tmp/ggcms-int-banner.conf <<'EOF'
	sub_filter '</body>' "<div id='ggcms-int-banner' style='position:fixed;top:0;left:0;right:0;z-index:2147483647;height:16px;background:#b3261e;color:#fff;font:bold 11px/16px system-ui,sans-serif;text-align:center;letter-spacing:.08em;pointer-events:none;opacity:.92'>INT &middot; Fumiko</div></body>";
	sub_filter_once on;
EOF
sed -i \
	-e 's/^gzip_static on;/gzip_static off;  # local_sync: so the INT strip can be added (J-419)/' \
	-e '/^\s*server_name localhost;/r /tmp/ggcms-int-banner.conf' \
	-e '0,/^\s*proxy_set_header Host /s//\tproxy_set_header Accept-Encoding "";\n&/' \
	/tmp/ggcms-local.conf
rm -f /tmp/ggcms-int-banner.conf
mv /tmp/ggcms-local.conf /etc/nginx/sites-available/ggcms-local.conf
ln -sf /etc/nginx/sites-available/ggcms-local.conf /etc/nginx/sites-enabled/ggcms-local.conf
rm -f /etc/nginx/sites-enabled/default /etc/nginx/sites-enabled/ggcms.conf

echo "==> stylesheets"
		#  as deploy.sh does: see Docs/Styling.md
		#  Built from the installed copy, so not as a checkout: GGCMS_CONFIG_REPO,
		#  set to run this script, would send the build to RepoDirectories.php,
		#  which then wants GGCMS_WORK_DIR and stops -- leaving every site on
		#  the default stylesheet.
env -u GGCMS_CONFIG_REPO -u GGCMS_WORK_DIR php /usr/lib/ggcms/cli/scripts/internal/style/build_stylesheets.php --quiet || echo "local_sync: stylesheet build failed" >&2

echo "==> permissions"
mkdir -p /usr/lib/ggcms/src/data
chmod +x /usr/lib/ggcms/cli/scripts/*/*/*.php
chown -R www-data /usr/lib/ggcms /etc/ggcms /var/log/ggcms /srv/ggcms /var/www
chmod 755 /var/www /var/log/ggcms

echo "==> restarting"
		#  restart, not reload: see deploy.sh on opcache.
apache2ctl configtest
service apache2 restart
nginx -t
service nginx restart
service mysql status >/dev/null 2>&1 || service mysql start
echo "==> done"
