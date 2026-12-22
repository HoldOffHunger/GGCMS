# Footer audit: the footer's single scripts, their switches, and each site's choices

J-379, written 20 Dec 2026. Read only: nothing in GGCMS, GreenGluonCMS_Unhireable or any site was changed.

**What was read**

- The footer: `usr/lib/ggcms/src/modules/html/navigation.php`, `DisplayBottomNavigation_Links`.
- The defaults, in two copies that are not the same (see the second finding):
  - the engine's `etc/ggcms/clonefrom.php` (this job copy, `D:\jobs\GGCMS-j-379`, at `a69c3b13`);
  - the site configuration's `E:\GreenGluonCMS_Unhireable\etc\ggcms\clonefrom.php`.
  
  In both, `MainMenu()` and the `MainMenu_Enabled_*` and `MainMenu_URL_*` functions.
- Site identity defaults, `etc/ggcms/clonefrom/site/identity.php`, in both copies.
- Every site's globals, `E:\GreenGluonCMS_Unhireable\etc\ggcms\com.*.php`, with its `com.*/site/identity.php` and `com.*/scripts/*.php`.
- Every single script in `usr/lib/ggcms/src/scripts/` that the footer or the sitemap can reach, with its default template in `usr/lib/ggcms/src/templates/default/<script>/display.php`.
- The per-site template overrides in `E:\GreenGluonCMS_Unhireable\usr\lib\ggcms\src\templates\<site>\`, which the engine prefers over `templates/default` (`ClientSideIncludes.php` looks under the host first). Six sites have their own `about\display.php` (EarthFluent, ListKeywords, PronounceThat, RevoltLib, SortWords, WordWeight); five of them (all but RevoltLib) hand off to `modules\private\about-wordtool.php`. PronounceThat also has its own `contact` and `languages`.
- `sitemap.php`, `classes/Format/HTML.php`, `modules/html/entry-header.php` and `modules/html/site-bar.php`, where the page chrome comes from.
- `bin/deploy.sh` and `bin/local_sync.sh`, for which copy of `clonefrom.php` a server ends up with.
- Jobs J-354, J-269, J-165, J-279 and J-367 for context.
- The local install at `https://127.0.0.1:8443`, fetched with a `Host:` header per site. It answered, so each table below was checked against real pages as well as the code. Its `/etc/ggcms/clonefrom.php` (read in WSL) is the GreenGluonCMS_Unhireable copy, byte for byte the same size. Production and public websites were not fetched.

**How the sites were picked.** The folder holds 36 entries matching `com.*`: 18 `com.<site>.php` globals files and 18 folders. The engine loads a site's globals by reversing its domain (`AbstractGlobals::ReverseDomainName`), so a site is a `com.<site>.php` file. There are 18 of them: the 17 sites the README lists plus autonomybooks.com. These are not sites:

- `com.abstractcon/`, a folder with an empty `scripts` directory and no globals file;
- `holdoffhunger.com/`, which isn't named in reverse, so it's never loaded (it holds an older copy of HoldOffHunger's `about.php`);
- `clonefrom`, the defaults.

The job's "21" looks like it counted those three as well. J-367 says "seventeen sites", which is the README's list without autonomybooks. This report covers all 18 real sites.

---

## The footer's scripts, their switches and their defaults

`DisplayBottomNavigation_Links` draws the links in this order. "Live" means the GreenGluonCMS_Unhireable `clonefrom.php`, which is what servers run (see the second finding). "Engine" means GGCMS's own `etc/ggcms/clonefrom.php`.

| Link | Address | Switch the footer reads | Function behind it | Default | Notes |
|---|---|---|---|---|---|
| Home | `/` | `mainmenu['home']['enabled']` | `MainMenu_Enabled_Home()` | on | The address is hard-coded; `MainMenu_URL_Home()` isn't read. |
| About | `/about.php` | `mainmenu['about']['enabled']` | `MainMenu_Enabled_About()` | on | Hard-coded address. The site bar (`site-bar.php`) reads the same switch for its About link. |
| News | `/news.php` | none: calls `MainMenu_Enabled_News()` directly | `MainMenu_Enabled_News()` | off | No `news` key in `MainMenu()`. |
| Feeds | `/news.php?action=docs` | none: calls `MainMenu_Enabled_Feeds()` directly | `MainMenu_Enabled_Feeds()` | off | No `feeds` key in `MainMenu()`. |
| Updates | `mainmenu['updates']['url']` (`/updates/`) | `mainmenu['updates']['enabled']` | `MainMenu_Enabled_Updates()` | off | One of only three links that read their `url` key. |
| Search | `/search.php` | `mainmenu['search']['enabled']` | `MainMenu_Enabled_Search()` | off | Hard-coded address. The sitemap uses a different switch, `NotReadyForSearch()` in site identity, which is off everywhere, so search is listed on every site. |
| Contact | `/contact.php` | `mainmenu['contact']['enabled']` | `MainMenu_Enabled_Contact()` | on | Hard-coded address. |
| Languages | `/languages.php` | `mainmenu['languages']['enabled']` | `MainMenu_Enabled_Languages()` | off | Hard-coded address. The sitemap uses `NotReadyForLanguages()` instead, which is off everywhere. |
| Privacy Policy | `/privacy.php` | `mainmenu['privacypolicy']['enabled']` | `MainMenu_Enabled_PrivacyPolicy()` | on | Hard-coded address. |
| Return Policy | `mainmenu['returnpolicy']['url']` (`/return-policy.php`) | `!empty(mainmenu['returnpolicy']['enabled'])` | `MainMenu_Enabled_ReturnPolicy()` → `ReturnPolicyEnabled()` | off | **Engine copy only.** The live `MainMenu()` has no `returnpolicy` key and no `ReturnPolicyEnabled()`, so the link is never drawn on a server. |
| Preferences | `mainmenu['preferences']['url']` (`/user-preferences.php`) | `!empty(mainmenu['preferences']['enabled'])` | `MainMenu_Enabled_Preferences()` | off | **Live copy only.** The engine's `MainMenu()` has no `preferences` key. |
| Online courses | `/online-courses.php` (relative, not `$primary_url`) | not in `MainMenu()`: `abstractglobals->site->FooterLinksToOnlineCourses()`, checked with `is_callable` | `FooterLinksToOnlineCourses()` in `clonefrom/site/identity.php` | off | Live copy only; the engine's site identity has no such function. A third switch style. |
| (extra link) | `SiteLinks_ExtraURL()` | read, but the drawing lines are commented out | `SiteLinks_ExtraURL()` | `''` | Dead code: never drawn even when set. |

`MainMenu()` defines these three, each with a URL, text and an `enabled` switch, but the footer never draws them:

| Entry | Address | Function | Default | Drawn anywhere? |
|---|---|---|---|---|
| Terms and Conditions | `/terms.php` | `MainMenu_Enabled_Terms()` | **on** | No. Nothing in the engine links `terms.php`. |
| Code of Conduct | `/codeofconduct.php` | `MainMenu_Enabled_CodeOfConduct()` | off | No. The only caller is anarchistcode's own entry template, which embeds the text. |
| Login | `/login.php` | `MainMenu_Enabled_Login()` | off | Not by the footer. Sign-in links come from `modules/html/auth.php`. |

---

## The 18 sites and their footer links

On, off, and why. A **\*** marks a site's own override; every other cell is the default. The live footer shown in the last column was fetched from the local install's `privacy.php` for each site. It matches the code in every row except the autonomybooks return policy.

These are off on all 18 sites, and no site overrides them: News, Feeds, Updates, Terms (never drawn), Code of Conduct (never drawn), Login (never drawn).

| Site | Home | About | Search | Contact | Languages | Privacy | Return policy | Preferences | Online courses | Override is made in | Live footer (local) |
|---|---|---|---|---|---|---|---|---|---|---|---|
| anarchistcode.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| autonomybooks.com | on | on | off | on | off | on | **on\* but not drawn** | off | off | `com.autonomybooks.php`, `ReturnPolicyEnabled()` | Home, About, Contact, Privacy Policy |
| copyleftlicense.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| earthfluent.com | on | on | off | on | off | on | off | off | **on\*** | `com.earthfluent/site/identity.php`, `FooterLinksToOnlineCourses()` | Home, About, Contact, Privacy Policy, Online courses |
| holdoffhunger.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| listkeywords.com | on | on | off | on | **on\*** | on | off | off | off | `com.listkeywords.php`, `MainMenu_Enabled_Languages()` | Home, About, Contact, Languages, Privacy Policy |
| masereelgroup.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| ouruprising.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| pronouncethat.com | on | on | off | on | **on\*** | on | off | off | off | `com.pronouncethat.php`, `MainMenu_Enabled_Languages()` | Home, About, Contact, Languages, Privacy Policy |
| removeblanklines.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| removeduplicatelines.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| removespacing.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| revoltlib.com | on | on | **on\*** | on | off | on | off | **on\*** | off | `com.revoltlib.php`, `MainMenu_Enabled_Search()` and `MainMenu_Enabled_Preferences()` | Home, About, Search, Contact, Privacy Policy, Preferences |
| revoltlink.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| revoltsource.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| sortwords.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| wordweight.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |
| yallhearingthis.com | on | on | off | on | off | on | off | off | off | none | Home, About, Contact, Privacy Policy |

**Overrides the defaults can't explain.** You asked to have these written down rather than guessed at:

- **RevoltLib's `MainMenu_Enabled_Preferences()`** works only because the live `clonefrom.php` has a `preferences` key. Against the engine's own `MainMenu()` it is ignored, because there's no key for it to feed.
- **AutonomyBooks' `ReturnPolicyEnabled()`** turns the page on: `return-policy.php` checks it with `method_exists`. It can't turn the link on, because the live `MainMenu()` has no `returnpolicy` key. Commit 1b3536d, and the comment in `com.autonomybooks.php`, both say "turning this on also puts it in the menu". On a server that isn't true.
- **EarthFluent's online-courses link** isn't a `MainMenu()` switch at all. It's a site-identity function the footer looks up with `is_callable`.

---

## The single scripts

"Styled" is judged from the code, including each site's own template overrides, and confirmed on the local install: every site's `about`, `contact`, `privacy` and `languages` pages were checked for the site bar. The house chrome is:

- the site bar and page head from `module_entryindexheader` or `module_entryheader`;
- the footer from `DisplayBottomNavigation`;
- the site's CSS and night-reading theme from `classes/Format/HTML.php`. **Every** HTML script gets the CSS and theme, so the difference between scripts is the site bar and the footer.

"404 when unwanted" means the script checks a switch and answers 404 when it's off, as `return-policy.php` does. The 404s in `ValidateOrm()` that most scripts have are for a missing master record, not a switch.

| Script | Reached from | Has a switch? | Styled like the site? | 404 when unwanted? | Local install |
|---|---|---|---|---|---|
| `about.php` | footer, site bar, sitemap | link only: `MainMenu_Enabled_About()` | **no on 4 sites**: EarthFluent, ListKeywords, SortWords and WordWeight draw the old blue banner with no site bar (fourth finding); yes on the other 14 | no | 200 on all 18; no site bar on those 4 |
| `contact.php` | footer, sitemap | link only: `MainMenu_Enabled_Contact()` | yes | no | 200 on all 18 |
| `privacy.php` | footer (not in the sitemap) | link only: `MainMenu_Enabled_PrivacyPolicy()` | yes | no | 200 on all 18 |
| `terms.php` | nothing links it | link switch exists but is never read: `MainMenu_Enabled_Terms()` | **no**: old blue banner (`module_header`, hard-coded colour `6495ED`) with the `entryindexheader` call commented out, so no site bar; has the footer | no | 200 on all 18, no site bar |
| `codeofconduct.php` | nothing links it (anarchistcode embeds the text in its own entry) | link switch never read: `MainMenu_Enabled_CodeOfConduct()`, off | yes | **no**: answers although its switch is off everywhere | 200 on all 18 |
| `return-policy.php` | footer (engine copy only), not the sitemap | **yes**: `ReturnPolicyEnabled()` | yes | **yes** | 200 on autonomybooks, 404 on the other 17 |
| `languages.php` | footer (2 sites), sitemap (all 18) | link only: `MainMenu_Enabled_Languages()`; the sitemap uses `NotReadyForLanguages()` | yes | no | 200 on all 18 |
| `search.php` | footer (RevoltLib), sitemap (all 18), error pages | link only: `MainMenu_Enabled_Search()`; the sitemap uses `NotReadyForSearch()` | yes | no: `display()` checks no switch | 200 on all 18 |
| `news.php` and `?action=docs` | home page's "All additions" (`entry-newest.php`), RSS `<docs>`, footer if switched on | link only: `MainMenu_Enabled_News()` and `MainMenu_Enabled_Feeds()` | yes (`module_entryheader`, footer) | no; looks deliberate, since the home page links it | 200 on all 18 |
| `user-preferences.php` | footer (RevoltLib), user panel | link only: `MainMenu_Enabled_Preferences()` (live copy) | partly: own `<main>` and the footer, but no site bar or page head | no | 200 on all 18 |
| `online-courses.php` | footer (EarthFluent) | link only: `FooterLinksToOnlineCourses()`; the page needs `clonefrom/online-courses.json`, which only the live config has | partly: CSS component `93-course-directory.css`, but no site bar, no page head, no footer | no (404 only when the JSON file is missing) | 200 on all 18, no site bar, no footer |
| `sitemap.php` | robots.txt and crawlers | none | yes (HTML view) | no | 200 on all 18 |
| `users.php` | not footer or sitemap | none | yes | no; redirects to `login.php` when signed out | 302 on all 18 |
| `humans.php` | not footer or sitemap | none | **no**: the HTML view is one bare `<p>` with an engineering contact address, no site bar, no head, no footer | no | 200 on all 18 |
| `hackers.php` | not footer or sitemap | none | **no**: same shape as `humans.php` | no | 200 on all 18 |
| `security.php` | not footer or sitemap | `IsAccessible()` returns FALSE, so it never renders | n/a (no template) | always 404 | 404 on 17. EarthFluent answers 302 to an entry whose code is `security` (the URL-correction redirect, not this script). |

---

## Findings

Most important first. Each ends with a proposed fix you can turn into a job.

1. **The terms link is never drawn, on any site.** In `navigation.php`, `DisplayBottomNavigation_Links` has no block for `mainmenu['terms']`, though `MainMenu()` defines it and `MainMenu_Enabled_Terms()` defaults to on. No other template links `terms.php`, so on all 18 sites the terms page answers but nothing leads to it. Code of Conduct has the same gap: defined, off, never drawn.
   *Fix:* in `DisplayBottomNavigation_Links`, after Privacy, draw `terms` and `codeofconduct` from their `mainmenu` keys (text and url from the array). Terms would then appear on all 18 sites by its default.

2. **The two `clonefrom.php` copies have drifted apart, and the live one has lost the return policy.** `bin/deploy.sh` and `bin/local_sync.sh` rsync GGCMS's `etc/ggcms/` first and GreenGluonCMS_Unhireable's second, so GreenGluonCMS_Unhireable's `clonefrom.php` replaces the engine's whole. That copy's `MainMenu()` has `preferences` but no `returnpolicy`, and has no `ReturnPolicyEnabled()`, `MainMenu_URL_ReturnPolicy()` or `MainMenu_Enabled_ReturnPolicy()`. The engine's copy is the reverse. The result: AutonomyBooks' return policy answers at `/return-policy.php` (the script checks the site's own `ReturnPolicyEnabled()` with `method_exists`), but its footer has no Return Policy link. Confirmed on the local install.
   *Fix:* add the return-policy entry and its three functions to GreenGluonCMS_Unhireable's `clonefrom.php`, and the `preferences` entry with `MainMenu_Enabled_Preferences()` to GGCMS's. Then decide which copy is the source, so `MainMenu()` lives in one place.

3. **The terms page isn't styled like the rest of the site.** `templates/default/terms/display.php` still draws the old banner (`module_header`, fixed background colour `6495ED`), and its `module_entryindexheader` call is commented out, so it has no site bar. The privacy page, its twin, uses `entryindexheader`. Confirmed locally: no site bar on `terms.php`.
   *Fix:* swap the terms template's header block for the `entryindexheader` block `privacy/display.php` uses.

4. **The About page isn't styled like the rest of the site on four sites.** EarthFluent, ListKeywords, SortWords and WordWeight have their own `templates\<site>\about\display.php` in GreenGluonCMS_Unhireable, which the engine uses instead of `templates/default`. Each hands off to `modules\private\about-wordtool.php` (`module_aboutwordtool`), whose `DisplayHeader()` draws the old blue banner (`module_header`, fixed colour `6495ED`) unless the template passes `'entryindexheader'=>TRUE`. Only PronounceThat's does. So these four About pages have no site bar, the same defect as the terms page. Confirmed locally: `about.php` on sortwords, earthfluent, listkeywords and wordweight has no `site-bar` and one `background-color-6495ED`; on pronouncethat and revoltlib it has the site bar and no `6495ED`. Every other site's `about`, `contact`, `privacy` and `languages` page has the site bar.
   *Fix:* in `templates\earthfluent\about\display.php`, and the same file for `listkeywords`, `sortwords` and `wordweight`, pass `'entryindexheader'=>TRUE` to `module_aboutwordtool`, as `templates\pronouncethat\about\display.php` does.

5. **Search and languages are listed in every sitemap and answer on every site, though the footer has them off on 16 and 17 sites.** In `sitemap.php`, `SetSiteMap_GetEntries` and `SetSiteMap_GetEntryTitles` gate them on `NotReadyForSearch()` and `NotReadyForLanguages()` in site identity, which are off everywhere. Neither is the footer's `MainMenu_Enabled_Search()` or `MainMenu_Enabled_Languages()`, and neither `search.php`'s nor `languages.php`'s `display()` checks any switch. Confirmed: sortwords, removespacing and revoltlink all list `search.php` and `languages.php` in `sitemap.xml`. Search on a site without the FULLTEXT index (RevoltLib's comment says the index is needed) may be slow or poor.
   *Fix:* make the sitemap and both scripts read `MainMenu_Enabled_Search()` and `MainMenu_Enabled_Languages()`, answering 404 when off as the return policy does, and retire `NotReadyFor*`, or have them return the MainMenu value.

6. **Only one single script has a real on/off switch.** `return-policy.php` is the only one that 404s when unwanted. `terms`, `codeofconduct`, `search`, `languages`, `user-preferences`, `online-courses`, `news`, `humans` and `hackers` answer 200 on all 18 sites whatever the switches say. Code of Conduct is off everywhere yet answers everywhere.
   *Fix:* this is J-269's per-script switch (`ScriptSettings($script)` in `clonefrom.php`, read by `basicscript`). Take the `ReturnPolicyEnabled()` pattern as its model, and default each script to today's behaviour.

7. **Three switch styles, and two links missing from `MainMenu()`.** News and Feeds call `MainMenu_Enabled_News()` and `MainMenu_Enabled_Feeds()` directly and have no `MainMenu()` entry. Online courses is switched by `FooterLinksToOnlineCourses()` in site identity, looked up with `is_callable`. Everything else reads `mainmenu[...]['enabled']`.
   *Fix:* add `news`, `feeds` and `onlinecourses` keys to `MainMenu()`, with text and url, and have `DisplayBottomNavigation_Links` read only the array. This is the "every footer link switched in abstract globals" half of J-354.

8. **The footer ignores most of the `MainMenu_URL_*` functions.** `DisplayBottomNavigation_Links` hard-codes `/`, `/about.php`, `/search.php`, `/contact.php`, `/languages.php` and `/privacy.php`. Only Updates, Return Policy and Preferences read their `url` key. A site overriding `MainMenu_URL_About()` would change nothing.
   *Fix:* read `mainmenu[key]['url']` for every link.

9. **The online-courses link and page don't follow the house pattern.** In `DisplayBottomNavigation_Links` the link uses a relative `/online-courses.php` rather than `$primary_url`, and skips `$url_divider` (harmless today, since the divider is empty). `templates/default/online-courses/display.php` has no site bar, page head or footer. The script answers on all 18 sites, and needs `clonefrom/online-courses.json`, which only GreenGluonCMS_Unhireable has.
   *Fix:* build the URL from `$primary_url`, give the template the `entryindexheader` and `DisplayBottomNavigation` calls, and 404 the page where `FooterLinksToOnlineCourses()` is off.

10. **The preferences page has no site bar.** `templates/default/user-preferences/display.php` opens its own `<main>` and draws the footer, but never the page head. Confirmed locally.
   *Fix:* add the `entryindexheader` block at the top of the template.

11. **`humans.php` and `hackers.php` render a bare paragraph as HTML on every site.** Both templates print a single `<p>` with no site bar, head or footer, and `humans.php` carries a hard-coded contact address. Neither is linked from the footer or the sitemap, so they look like they're meant as plain-text files.
    *Fix:* either serve them only as `.txt` (404 for HTML) or give the HTML view the house header and footer. Ben's call which.

12. **Privacy and terms aren't in the sitemap.** `SetSiteMap_GetEntries` in `sitemap.php` lists home, about, contact, languages and search only.
    *Fix:* add `privacy.php` and `terms.php`, at a low priority, gated by their `MainMenu` switches.

13. **`SiteLinks_ExtraURL()` is read but never drawn.** In `DisplayBottomNavigation_Links` the two lines that would add it are commented out, and no site sets it.
    *Fix:* delete the call and `SiteLinks_ExtraURL()`, or restore the lines if Ben still wants an extra link.

14. **Login sits in `MainMenu()` but the footer never uses it.** `MainMenu_Enabled_Login()` is off, and sign-in links come from `modules/html/auth.php`.
    *Fix:* remove `login` from `MainMenu()`, or leave a comment saying the footer deliberately doesn't draw it.

15. **Two stray folders in the site configuration.** `com.abstractcon/` is empty except for an empty `scripts` directory. `holdoffhunger.com/` isn't named in reverse, so it's never loaded; it holds an older `about.php`.
    *Fix:* remove both from GreenGluonCMS_Unhireable once Ben confirms they're leftovers.

---

## The job's Background, checked

- **"The footer links ten things":** correct for the ten listed. The footer can now also draw Preferences and Online courses (twelve in all), plus a thirteenth, the extra link, which is commented out.
- **"Two switch styles side by side":** confirmed, and there's a third: online courses through site identity's `FooterLinksToOnlineCourses()`. The sitemap adds a fourth for search and languages, `NotReadyFor*`.
- **"Terms and code of conduct defined but never drawn":** confirmed (first finding). Login is in the same state.
- **"Return policy off everywhere except autonomybooks.com, which overrides `ReturnPolicyEnabled()`":** the page part is correct (200 on AutonomyBooks, 404 on the other 17). The link part isn't true on a server: the live `clonefrom.php` has no `returnpolicy` entry, so AutonomyBooks' footer doesn't show it (second finding).
- **"Single scripts with no switch: codeofconduct, security, humans, users, sitemap, news":** confirmed that none has a switch. Of those, `security.php` never renders (`IsAccessible()` is FALSE, so it's a 404 everywhere) and `users.php` redirects to sign-in. `terms`, `search`, `languages`, `user-preferences`, `online-courses` and `hackers` also answer on every site with no switch.
