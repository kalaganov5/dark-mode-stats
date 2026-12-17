# Dark Mode Stats

WordPress plugin that answers one question: **do your visitors need a dark theme?**

It counts how many visitors have dark mode turned on in their system (`prefers-color-scheme`) and shows a verdict under **Dashboard → Dark Mode**: worth it (30%+), worth considering (15–30%), low priority (under 15%), or not enough data yet (under 100 visitors). Each verdict comes with the dark share and its 95% confidence range.

No cookies, no IP addresses, no third-party services: only daily counters.

## Install on a site (with automatic updates)

1. Download **`dark-mode-stats.zip`** from the [latest release](https://github.com/kalaganov5/dark-mode-stats/releases/latest). Use this asset, not GitHub's "Source code" zip.
2. In WordPress: Plugins → Add New → Upload Plugin → choose the zip → Install → Activate.

That copy checks GitHub Releases twice a day and **updates itself automatically** (WordPress 5.9+). It shows up on Dashboard → Updates like any other plugin, with "View details" showing the release notes.

To keep updates manual on a particular site:

```php
add_filter( 'dark_mode_stats_auto_update', '__return_false' );
```

## Release a new version

1. Bump the version in three places: the `Version:` header and `DARK_MODE_STATS_VERSION` in `dark-mode-stats.php`, and `Stable tag:` in `readme.txt`.
2. Add a `= X.Y.Z =` entry under `== Changelog ==` in `readme.txt` (it becomes the release notes).
3. Commit, then tag and push:

```sh
git tag -a vX.Y.Z -m "Dark Mode Stats X.Y.Z"
git push origin main vX.Y.Z
```

The [Release workflow](.github/workflows/release.yml) checks that the versions match the tag, lints the PHP, and publishes a release with two zips:

| Asset | For | Updates from |
|---|---|---|
| `dark-mode-stats.zip` | Client sites, direct installs | GitHub Releases |
| `dark-mode-stats-wporg.zip` | Submitting to WordPress.org | WordPress.org |

The WordPress.org build leaves out the GitHub updater and the `Update URI` header, which the plugin directory does not allow. Build locally with `python bin/build.py github` or `python bin/build.py wporg` (output in `dist/`).

## Hooks

| Filter | Default | Purpose |
|---|---|---|
| `dark_mode_stats_min_sample` | `100` | Visitors needed before a verdict is shown |
| `dark_mode_stats_hits_per_ip` | `0` (off) | Cap on counted hits per IP per day (keeps only a salted hash, for a day) |
| `dark_mode_stats_allowed_hosts` | home URL host | Hosts whose pages may report hits |
| `dark_mode_stats_auto_update` | `true` | Auto-updates for the GitHub build |

## License

GPL-2.0-or-later
