# Changelog

Each version's changes, newest first.

## 0.6.1 — 2027-01-02

- **Empty statistics say how to start counting.** The old words read as if counting was already on.

## 0.6.0 — 2027-01-02

- **AI apps connected to your site can work with your ads,** as far as you let them: list them, with where each goes and whether it is on, and turn one on or off. Turning one on or off shows what would change first. An app never gets an ad's code and can't change it (#8). The update asks you to agree to this.

## 0.5.0 — 2027-01-01

Needs Teme 5. A site on Teme 4 keeps 0.4.0.

- **Places lists every space in your theme that takes an ad,** with its size and the ads in it, so you can see which are empty.
- **An ad that is on but can stay blank says so.** The Ads list, the ad's own page and Places show **Needs approval** and name what nobody has allowed yet, or what was refused. The Ads list can show only the ones that wait.

## 0.4.0 — 2027-01-01

- **Ready for Teme 5,** and still at home on Teme 4.3 and later.
- **Teme now serves the small script that counts views and clicks,** as it does for other plugins, so the update asks you to let Ad Placr run its own code in visitors' browsers. It is the same script, and it does nothing while counting is off.

## 0.3.7 — 2026-12-31

- **Responsive ads load with an alignment set.** Left, Center and Right, and the code for phones, gave the ad's box no width before an ad was in it, so code that measures its space first, such as Ad.Plus and other responsive units, found no size that fits and showed nothing.
- Text in an ad follows the alignment you choose for it.

## 0.3.6 — 2026-12-28

- **An ad wider than an article's text no longer makes the page slide sideways** on small phones, on any theme (#4).

## 0.3.5 — 2026-12-28

- **An ad stuck to the screen gets no extra space above or below,** which made its bar taller and could cut the ad off. Ads you already have lose it too. The two boxes no longer show for it.

## 0.3.4 — 2026-12-27

- The form says, right at **Place**, that an ad for a theme’s ad space shows only after you add its card. It was in small text under the sketch.
- **A question mark beside the boxes that are hard to guess,** such as Place, Spot, Counted from, Skip paragraphs shorter than and Try other versions, opens an explanation.

## 0.3.3 — 2026-12-27

- **Long articles:** a paragraph, heading, picture or other block can be any number up to 10,000. It stopped at 100 for paragraphs and 50 for the rest.
- The sketch always shows the ad, also when its spot is further along than the sketch has room for.
- The form says what **Counted from** does.

## 0.3.2 — 2026-12-27

- **The Ads list says on or off once,** with the switch. The Status column is gone; an ad that has ended, hasn't started or has no code yet says so beside its place.
- The list shows each ad's click rate.

## 0.3.1 — 2026-12-27

- **An ad starts with one box for its code.** Other versions, and how often each shows, appear only when you tick **Try other versions of this ad**. Ads you already have keep their code and versions.
- What to do with the ad code is said above its box, no longer under Teme's list of websites.

## 0.3.0 — 2026-12-27

Ads have screens of their own, in place of one long page of settings. Needs Teme 4.3 or later.

### Added

- **Ad Placr has its own line in the menu,** with Overview, Ads, Places and Settings.
- **Ads:** as many as you like, in a list you can search and filter, with a switch to turn each on or off, Duplicate, and actions on several at once.
- **A page for each ad:** its code, where it goes, dates, devices, spacing and a private note. Only the boxes its place needs show, beside a sketch of the page and a preview of the ad.
- **More places:** between articles in lists, bars and side rails that stay in view, the top and bottom of every page, under an article's title, next to a theme's region, and the page's head. Inside articles: before or after a picture, list, table or quote, counted from either end, passing over short paragraphs.
- **An Ad card** for your theme's regions and for one exact spot in an article. Ads that fit a region's size come first.
- **Rules both ways:** only in, or never in, some categories, tags and addresses.
- **Statistics:** views, clicks and click rate for the site and for each ad, with a chart and any period.
- Up to eight versions of an ad, words above each ad, and a warning when another ad has the same place.
- Ads travel with Teme's **Export settings** and **Import settings**.

### Changed

- An ad starts and ends within about fifteen minutes of its time, also on pages Teme has cached.
- Teme asks you to agree again: the plugin now adds content to every page and runs its own screens in the admin.

### After updating

- Ads made with 0.2.0 are brought over by themselves within a few minutes, with their counts. Turn the plugin's update on in **Plugins** first.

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
