# Sitemap and styling audit (J-165)

A crawl of every GGCMS site on int, 22 December 2026, looking for pages a visitor can reach that the site's `sitemap.xml` doesn't list, and pages that don't look like the rest of the site. Ben picks the fixes; each becomes a job.

## How it was done

`D:\jobs\J-165\crawl_check.py` (kept with the job, not in this repository) asks int at `https://localhost:8443/` with each site's `Host` header, from the home page and `sitemap.php`, following links on the same site. It reads `sitemap.xml` through its index. Query strings are compared by their keys alone, so `?page=2` and `?page=3` are one address. The other formats (`.txt`, `.pdf`, `.daisy` and the rest), the printer, inverted and mobile modes, and `?language=` versions are counted, not fetched. A page counts as styled when it loads the site's own built stylesheet (`/css/build/<site>.<hash>.css`) and has the masthead (`<header class="site-bar">`).

Each site stopped at 250 pages, one request at a time. The eight large sites (RevoltLib, RevoltLink, RevoltSource, EarthFluent, AutonomyBooks, CopyleftLicense, OurUprising, Y'all Hearing This) had more queued, 8,026 addresses in all, so for them this is a sample from the top of each site, not every page. 2,327 addresses were fetched; 2,313 were pages, and 549 of those aren't in their sitemap.

## Bugs

- **"Recently catalogued" linked every entry wrongly.** The home page's ledger wrote `feminism/a-dolls-house/act-3//act-3/`: the entry's code twice, with a doubled slash, and relative, so from any page but the home page it pointed somewhere else again. The parents list already ends with the entry, and the loop ran one past its end. **Fixed in this job** (`modules/html/entry-newest.php`, with `EntryNewestTest`). It's what put most of the doubled addresses in the crawl (ten each on RevoltLib, CopyleftLicense and OurUprising).
- **AbstractCon answers 500** on its home page and sitemap. Int has no `abstractcon` database.
- **"Download my data" is a 404.** Every site's privacy page links `/user-panel.php?action=mydata`, which doesn't exist (14 sites).
- **A CopyleftLicense person is a 404:** `/people/tex-users-group-(tug)/`, linked from the home page. The brackets in its code are the likely cause.

## Missing from the sitemaps

- **On every site:** `privacy.php` and `news.php` are reachable from every page and in no sitemap. `login.php` and `sitemap.php` aren't either, which is right for the first and a matter of taste for the second.
- **The landing pages of sections and books.** The sitemaps list the leaves but not the pages above them: RevoltLib's `/anarchism/`, `/feminism/` and `/people/`; RevoltLink's and RevoltSource's struggle sections (`/political-struggle/view.php` and its children); OurUprising's `/essays/view.php` and its topics; CopyleftLicense's `/licenses/view.php` and `/people/view.php`; Y'all Hearing This's show and artist indexes. Masereel is the clearest case: each book's own page (`/books/the-eternal-jew/view.php`, which is its canonical address) is missing, while its two sub-pages (`images-only/`, `original-german-scans/`) are listed. 68 such pages there.
- **WordWeight lists five pages.** Its sitemap holds the home, about, contact, languages and search pages, and none of its word pages (`/Routish/view.php` and so on); 60 were reached in this crawl.
- **EarthFluent's category pages.** 229 of the 250 pages reached aren't listed, nearly all of them `/<language>/<category>/view.php` (`/spanish/culture/view.php`), plus `/updates/view.php`. Its sitemap holds 80,764 addresses, so this is the same landing-page gap at scale.
- **AutonomyBooks:** `/books/`, `return-policy.php`, and some book pages (`/books/participatory-economy-by-robin-hahnel-2022-trade/`) that are on sale but not listed. 12 in this sample.
- **AnarchistCode:** its code of conduct, privacy policy, and terms pages.

## Not styled like the rest

- **HoldOffHunger.com runs on the default stylesheet** (`default.<hash>.css`) on all 24 pages reached, where every other site has its own. That may be on purpose; it's listed so it's a choice, not an accident.
- **No masthead on the about page** of EarthFluent, ListKeywords, SortWords and WordWeight, and on EarthFluent's `online-courses.php` and RevoltLib's `user-preferences.php`. Their other pages have it.
- The printer and inverted-colours modes have no masthead by design, and weren't counted.

## Proposed fixes (each a job, if Ben wants it)

1. The sitemap includes every entry that has children, not only the leaves, plus `privacy.php` and `news.php`.
2. WordWeight's word pages go into its sitemap.
3. Remove the "Download my data" link, or build `user-panel.php?action=mydata`.
4. The about pages, `online-courses.php` and `user-preferences.php` print the masthead.
5. AbstractCon gets a database on int, or comes out of the list of sites.
6. Codes with brackets: find them, and either allow them in the router or rename them with a reservation for the old address.
7. HoldOffHunger.com gets its own stylesheet, if it should have one.
8. A second crawl of the large sites with a higher cap, run on a quiet night, so the sample above becomes a full count.
