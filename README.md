# Ad Placr

Places your ad code inside your articles, at the paragraph or heading you choose, with rules for where and when each ad shows.

**This is an early version.** Before you use it, know that:

- it places ads inside articles only, not in the header, footer, sidebar or lists of articles;
- it has five ad slots;
- it can count impressions and clicks, but has no screen to show the counts yet;
- its tests run on a real Teme site with made-up ad code. It hasn't been tried with a live ad network yet, so start with one ad and check it on an article.

## Features

- **Eight places in an article:** before or after a paragraph, every few paragraphs, before or after a heading, near the end, and before or after the whole article.
- **Separate code for phones,** swapped by screen width, so cached pages stay right for everyone.
- **Choice of devices:** desktop, tablet, mobile, or any mix.
- **Two versions of an ad,** each with a weight. Teme keeps a drawn page in its cache, so the version changes when the page is drawn again, not for each visitor.
- **Rules:** content types, categories and tags, languages, and a start and end time.
- **Alignment:** left, center, right, or as the ad code sets it.
- **Off for one article:** Teme's own **No inserted content** field hides every ad there.
- **Optional counts** of impressions and clicks, as daily totals.

## Install

Ad Placr needs Teme 3.1 or later (plugin kit 1.36).

1. Open **Plugins › Add plugin**, find Ad Placr in the directory and install it.
2. Turn it on under **Plugins** and agree to what it asks for:
   - to place content in your articles, for the ads;
   - to answer public addresses, for counting impressions and clicks;
   - to run background jobs, for removing old counts.

## Usage

1. Under **Plugins**, open Ad Placr and choose **Settings**.
2. For **Ad 1**, set the status to **Active**, choose where it appears, and paste the ad code from your ad network.
3. Save.
4. Under the ad code, allow the websites the ad loads from, and approve any script written inside the code. You need permission to change site code, and Teme asks for your password.
5. Open an article and check that the ad shows.

**Until you do step 4, browsers may block the ad.** Teme lets an ad load only from websites you have allowed, and removes any script nobody has approved. If you change a script, even by one character, approve it again.

### If an ad stays blank

Many ads load more from other websites than their code names. Your browser's console names each website that was blocked; add it in the same box under the ad code. Some networks, AdSense among them, keep changing the websites they use, so some of their ads can stay blocked.

## Configuration

These settings are for all ads:

| Setting | What it does | At first |
|---|---|---|
| Mobile breakpoint | Screens up to this width get the mobile ad code | 782 px |
| Tablet breakpoint | Screens between the two widths count as tablets | 1024 px |
| Count impressions and clicks | Turns the counts on | Off |
| Keep statistics for | Days before old counts are removed | 90 days |

**Statistics key** can stay empty. Teme asks for one, and Ad Placr doesn't use it.

Each ad has its own rules. Leave a rule empty and it limits nothing:

| Rule | What to write |
|---|---|
| Content types | `post, page` |
| Categories and tags | `category:` or `tag:` and the term's ID, separated by commas |
| Languages | `en, fr` |
| Start and end | `2026-12-01 09:00`, in your site's time zone |

A page already in Teme's cache can keep an ad a little past its end time, until the page is drawn again.

## Privacy

With counting off, which is how it starts, Ad Placr collects nothing. With it on, your own site keeps a daily total for each ad: no cookies, no visitor's address and nothing about who saw the ad.

The ads themselves come from your ad network, which may set cookies and collect data. Say so in your privacy policy, and ask for consent where the law requires it.

## Coming from WordPress

Ad Placr is also a WordPress plugin. This version is written for Teme and doesn't import its ads: copy each ad's code across. [FEATURES.md](FEATURES.md) compares the two, feature by feature.

## Support

Questions and faults: [the plugin's issues](https://github.com/Krafty-Sprouts-Media-LLC/adplacr/issues). What changed in each version is in the [changelog](CHANGELOG.md).

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).
