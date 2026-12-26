# Changelog

Each version's changes, newest first.

## 0.2.0 — 2026-12-26

The first public release.

### Ad approvals

- Each ad code box now has Teme's own approval controls under it. A person who may change site code allows the websites an ad loads from, and approves scripts written inside the ad code, such as AdSense's.
- **After updating:** ads saved with 0.1.0 need approving once. Until then their inline scripts are removed, and browsers may block what they load from other websites.
- Needs Teme 3.1 or later, plugin kit 1.36 (it asked for Teme 1.0 before). Tested on Teme 4.0.0.

### Tests and developer scripts

- `dev/test.ps1` runs the tests from the Teme site this folder sits in, on a database of their own, `adplacr_test`. It stops if the site's configuration is cached or any other database would be used.
- The tests match today's Teme: they report Teme 4.0.0, and cover the approval of an ad's website and script.
- Removed the Docker database stack, the script that served a separate test site and the one that reset a test administrator's password.

### Repository and documentation

- The plugin's repository is now `Krafty-Sprouts-Media-LLC/adplacr`; it was `teme-adplacr`.
- The guides describe the new test setup, the approvals and the Teme versions the plugin works with.
- Added a README, the licence and this changelog. The download holds only what a site runs.

## 0.1.0 — 2026-11-16, never released

First version, from the WordPress plugin Ad Placr.

- Up to five ads inside articles: after or before a paragraph, before or after the article, every few paragraphs, beside a heading, or near the end.
- Separate mobile code, a choice of devices, and alignment.
- Two weighted versions of each ad.
- Rules by content type, language, category or tag, and start and end time.
- Optional daily counts of impressions and clicks, with no visitor data, removed after a set time.
