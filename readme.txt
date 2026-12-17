=== Dark Mode Stats ===
Contributors: kalaganov5
Tags: dark mode, prefers-color-scheme, analytics, statistics, privacy
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See how many of your visitors prefer a dark color scheme. No cookies, no IP addresses, no third-party services.

== Description ==

Thinking about a dark theme for your site? Dark Mode Stats tells you how many of your visitors actually use one.

A tiny script (under 1 KB) checks the browser's `prefers-color-scheme` setting and reports it to your site at most once a day: dark, light or no preference. You get the numbers under **Dashboard → Dark Mode**.

* Periods: 7, 30 or 90 days, a year, all time, or your own dates.
* Totals, shares and a day-by-day table.
* Only daily counters are stored. No cookies, no IP addresses, no personal data, nothing sent to third parties.
* One browser is counted at most once a day (the date of the last report is kept in the browser's localStorage).
* Visits by logged-in users who can edit posts are not counted.
* Works with page caching and on multisite.
* Deleting the plugin removes all its data on every site of the network. Deactivating keeps the data.

== Installation ==

1. In the admin, go to Plugins → Add New, search for "Dark Mode Stats" and click Install Now. Or upload the `dark-mode-stats` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Open Dashboard → Dark Mode. Numbers appear as visitors arrive.

== Frequently Asked Questions ==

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

1. Statistics page: totals, shares and the daily breakdown.

== Changelog ==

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

= 0.2.0 =
Translatable interface, protection against cross-site hits, one less database query per page.
