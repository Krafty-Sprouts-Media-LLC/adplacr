# Ad Placr

Places your ad code inside your articles, at the paragraph or heading you choose, with rules for where and when each ad shows.

**This is an early version.** Its tests run on a real Teme site with made-up ad code. It hasn't been tried with a live ad network yet, so start with one ad and check it on an article.

## Features

- **As many ads as you like,** each on a page of its own, in a list you can search, filter and switch on or off.
- **Inside articles:** before or after a paragraph, heading, picture, list, table or quote, every few paragraphs, near the end, and before or after the whole article.
- **Around the site:** between articles in lists, bars and side rails that stay in view, the top and bottom of every page, and next to your theme's regions.
- **By hand:** an **Ad** card for your theme's ad spaces, and for one exact spot in an article.
- **Rules:** content types, languages, dates, devices, and categories, tags and addresses to show in or stay out of.
- **Versions:** try up to eight against each other, each shown as often as you say.
- **Separate code for phones,** swapped by screen width, so cached pages stay right for everyone.
- **Statistics,** if you turn them on: views, clicks and click rate for the site and for each ad.
- **For connected AI apps:** list your ads, and turn one on or off after a preview. They never see the ad code.
- **Off for one article:** Teme's own **No inserted content** field keeps automatic ads out of it.

## Install

Ad Placr needs Teme 5. A site on Teme 4.3 or later gets version 0.4.0.

1. Open **Plugins › Add plugin**, find Ad Placr in the directory and install it.
2. Turn it on and agree to what it asks for: to place ads in your articles and pages, to count views and clicks with a public address and a small script of its own in visitors' browsers, to run background jobs, to draw the sketch and preview on an ad's page, and to offer two tools to the apps you connect.

**Ad Placr** is then in your menu.

## Usage

1. Open **Ad Placr › Ads** and choose **Add ad**.
2. Give it a name and paste the ad code from your ad network.
3. Under **Where it appears**, choose a place, then the exact spot.
4. Tick **On** and save.
5. Under the ad code, allow the websites the ad loads from, and approve any script written inside the code. You need permission to change site code, and Teme asks for your password.
6. Open an article and check that the ad shows.

**Until you do step 5, browsers may block the ad.** Teme lets an ad load only from websites you have allowed, and removes any script nobody has approved. If you change a script, even by one character, approve it again. An ad that is on and still waits says **Needs approval** in the **Ads** list and on its own page, with what it waits for.

### Put an ad in one of your theme's spaces

**Ad Placr › Places** lists the spaces your theme has for ads, and which are empty. To fill one, open **Structure › Regions**, add an **Ad** card to it and choose the ad. The ones that fit the space's size come first. A theme can limit which cards a space takes; if **Ad** isn't offered there, the theme has to allow `adplacr:ad`.

### Put an ad at one exact spot in an article

In the editor, add an **Ad** card where you want it and choose the ad. It shows there whatever the ad's own rules say.

### Let an AI app work with your ads

Connect the app under **Settings › Apps and AI assistants**, and tick **Run your plugins' tools** for it. The person it works as needs the **Manage ads** permission. It can then list your ads, and turn one on or off after a preview. Everything else about an ad, its code included, stays with people.

### If an ad stays blank

Many ads load more from other websites than their code names. Your browser's console names each website that was blocked; add it in the same box under the ad code. Some networks, AdSense among them, keep changing the websites they use, so some of their ads can stay blocked.

## Configuration

These settings are for all ads:

| Setting | What it does | At first |
|---|---|---|
| Phones, up to | Screens this wide or narrower get the code for phones | 782 px |
| Tablets, up to | Anything wider is a desktop | 1024 px |
| Count views and clicks | Turns statistics on | Off |
| Keep them for | How long counts are kept | 90 days |
| Words above each ad | Shown over every ad that isn't stuck to the screen, which Teme labels itself | Advertisement |

- **Versions:** Teme keeps a drawn page for everyone, so the version changes when a page is drawn again, not for each visitor.
- **Dates:** an ad starts and ends within about fifteen minutes of its time.
- **An ad wider than its place is cut off at the side**, so it never makes the page slide sideways. Choose sizes that fit a phone, such as 300x250 or 320x100. A theme can give ads in an article the phone's whole width with negative side margins on `.adplacr`.
- **Your theme decides** whether ads can go between articles in lists, under a title, or stuck to the screen.

## Privacy

With counting off, which is how it starts, Ad Placr collects nothing. With it on, your own site keeps a daily total for each ad: no cookies, no visitor's address and nothing about who saw the ad.

The ads themselves come from your ad network, which may set cookies and collect data. Say so in your privacy policy, and ask for consent where the law requires it.

## Coming from WordPress

Ad Placr is also a WordPress plugin. This one is written for Teme and doesn't import its ads: copy each ad's code across.

## Support

Questions and faults: [the plugin's issues](https://github.com/Krafty-Sprouts-Media-LLC/adplacr/issues). What changed in each version is in the [changelog](CHANGELOG.md).

Want to fix something or add to it? See [CONTRIBUTING.md](https://github.com/Krafty-Sprouts-Media-LLC/adplacr/blob/main/CONTRIBUTING.md).

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).
