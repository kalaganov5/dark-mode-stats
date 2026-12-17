=== Dark Mode Stats ===
Contributors: kalaganov5
Tags: dark mode, dark theme, prefers-color-scheme, analytics, statistics
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Do your visitors need a dark theme? Find out before you build one. Counts dark-mode users and gives a clear verdict. No cookies, no IP addresses.

== Description ==

**Should you build a dark theme for your site?** It takes design and development time, and the answer depends on your audience, not on trends. Dark Mode Stats gives you that answer from your own visitors.

Install it on a site that doesn't have a dark theme yet. A tiny script (under 1 KB) checks each visitor's system setting (`prefers-color-scheme`) and reports it at most once a day: dark, light or no preference. Under **Dashboard → Dark Mode** you get a verdict and the numbers behind it.

= The verdict =

* **A dark theme is worth it**: 30% of visitors or more have dark mode on.
* **Worth considering**: 15–30%.
* **A low priority**: under 15%.
* **Not enough data yet**: shown until at least 100 visitors are counted in the chosen period, so you don't decide on noise.

Each verdict shows the dark share with its likely range (95% confidence interval), so you can see how solid the number is, and how many visitors would see your site in the colors they chose. The thresholds are a rough guide; the numbers are yours to judge.

= The numbers =

* Periods: 7, 30 or 90 days, a year, all time, or your own dates.
* Totals and shares for dark, light and no preference, plus a day-by-day table to see trends.

= Privacy first =

* Only daily counters are stored. No cookies, no IP addresses, no personal data, nothing sent to third parties.
* One browser is counted at most once a day (the date of the last report is kept in the browser's localStorage).
* Visits by logged-in users who can edit posts are not counted.
* Works with page caching and on multisite.
* Deleting the plugin removes all its data on every site of the network. Deactivating keeps the data.

== Installation ==

1. In the admin, go to Plugins → Add New, search for "Dark Mode Stats" and click Install Now. Or upload the `dark-mode-stats` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Open Dashboard → Dark Mode. Give it a week or two: the verdict appears once at least 100 visitors are counted.

== Frequently Asked Questions ==

= My site already has a dark theme. Is this still useful? =

Yes: it shows how many visitors actually get it through their system setting. But the main purpose is to decide whether to build one.

= Where do the 15% and 30% thresholds come from? =

They are a practical rule of thumb, not a standard. If a dark theme matters more or less for your audience (for example, a developer tool vs. a recipe blog), read the share and its range directly. The minimum sample can be changed with the `dark_mode_stats_min_sample` filter.

= Do I need a cookie banner or consent for this plugin? =

The plugin sets no cookies and stores no personal data on the server. It does store one date in the visitor's localStorage. Whether that needs consent depends on your jurisdiction; a suggested text for your privacy policy is added under Settings → Privacy.

= Why don't I see my own visits? =

Users who can edit posts (authors, editors, administrators) are not counted, so your own browsing doesn't skew the numbers. Check in a private window while logged out.

= Can someone inflate the numbers? =

The counter endpoint is public, as any visitor counter must be. Requests from other sites and requests without an Origin or Referer header are rejected. You can also cap hits per IP address per day; only a salted hash of the IP is kept, in a transient that expires within a day:

`add_filter( 'dark_mode_stats_hits_per_ip', function () { return 20; } );`

The cap is off by default, because on sites behind a proxy or CDN every visitor may appear with the same IP address.

= My site is served on several domains. =

Allow the extra hosts with the `dark_mode_stats_allowed_hosts` filter:

`add_filter( 'dark_mode_stats_allowed_hosts', function ( $hosts ) { $hosts[] = 'example.de'; return $hosts; } );`

== Screenshots ==

1. Statistics page: the verdict, totals, shares and the daily breakdown.

== Changelog ==

= 0.4.0 =
* Release packaging: one build for WordPress.org, one for direct installs from GitHub. No changes to how the plugin works.

= 0.3.0 =
* Verdict on the stats page: is a dark theme worth it for your visitors, with the share's 95% confidence range.

= 0.2.0 =
* All strings translatable; English source strings, Russian translation bundled.
* Hits from other sites are rejected; optional per-IP daily cap.
* No extra database query on every page load; the stats page reads the table once instead of twice.
* Network activation on large networks no longer loops over every site.
* The table is dropped when a network site is deleted.
* "Statistics" link on the Plugins screen; suggested privacy policy text.

= 0.1.0 =
* First version.

== Upgrade Notice ==

= 0.4.0 =
Packaging only; nothing changes on your site.

= 0.3.0 =
The stats page now tells you whether a dark theme is worth building.

= 0.2.0 =
Translatable interface, protection against cross-site hits, one less database query per page.
