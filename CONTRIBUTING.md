# Contributing to Ad Placr

Bug reports, fixes and ideas are welcome.

## Report a problem

Open [an issue](https://github.com/Krafty-Sprouts-Media-LLC/adplacr/issues) with your Teme version, where the ad was meant to go, what you saw instead, and anything your browser's console says was blocked. Leave out your ad network's account numbers.

If Teme itself is at fault, or lacks something a plugin needs, report it at [temecms/teme](https://github.com/temecms/teme/issues). Ad Placr waits for the fix instead of working around it.

For a larger change, open an issue first, so we can agree on it before you build it.

## Set up

You need PHP 8.4, PostgreSQL, and a Teme development site of version 4.3 or later: see [Set up a development site](https://github.com/temecms/teme/blob/main/docs/guides/developers/start/development-site.md).

1. Clone this repository anywhere.
2. Add its folder to `TEME_PLUGIN_PATHS` in the site's `.env`, and turn Ad Placr on under **Plugins**. The plugin runs straight from your folder, so a change shows on the next page load.

There is nothing to build: the two scripts in `dist/` are plain JavaScript.

## Run the tests

**The tests empty the database they use.** `phpunit.xml` always points them at one called `adplacr_test`, on `127.0.0.1` port 5432 with the user and password `teme`, as in Teme's own `docker-compose.yml`. Make it once:

```sh
psql -h 127.0.0.1 -U teme -d teme -c "CREATE DATABASE adplacr_test OWNER teme ENCODING 'UTF8' TEMPLATE template0"
```

Then, from this folder, with the path of your Teme site:

```sh
export TEME_PATH=/path/to/teme
"$TEME_PATH/vendor/bin/pest" --configuration phpunit.xml
```

On Windows, in PowerShell:

```powershell
$env:TEME_PATH = 'C:\path\to\teme'
powershell -ExecutionPolicy Bypass -File dev\test.ps1
```

Add `--testsuite=Unit` for the quick ones, which need no database, or `--filter=words` for one test.

Pest names test classes after the folder path, so it refuses a path with a folder whose name starts with a digit.

Before you open a pull request, also run the site's formatter, code analysis and plugin check:

```sh
"$TEME_PATH/vendor/bin/pint" --config "$TEME_PATH/pint.json" src tests build database
"$TEME_PATH/vendor/bin/phpstan" analyse src --level=6 --memory-limit=1G -a "$TEME_PATH/vendor/autoload.php"
(plugin=$PWD && cd "$TEME_PATH" && php artisan teme:plugins:check "$plugin")
```

## Find your way around

| Where | What |
|---|---|
| `src/Ads` | Decides and draws: an ad, its rules, where it goes, its markup |
| `src/Admin` | The screens' data, and the form of one ad |
| `src/Cards` | The Ad card, for theme regions and articles |
| `src/Store`, `src/Stats` | Every query on the plugin's own tables |
| `src/Jobs` | The background jobs |
| `src/Settings` | The settings for all ads |
| `dist` | The page sketch and the ad preview on an ad's form |

- **`teme-plugin.json` is partly generated.** After changing `src/Settings` or `src/Admin/AdForm.php`, run `php build/manifest.php`. A test fails when they differ.
- **`dist/place-sketch.js` counts spots as `src/Ads/Ad.php` does,** so change them together.

## What we keep to

- Code only against `Teme\Contracts`, never Teme's own classes. Tests may use Teme's testing kit.
- No Composer libraries, no calls to other servers, and no data about visitors. Counting stays off until someone turns it on.
- CSS classes and script names start with `adplacr`, and tables with `adplacr_`.
- A page is cached for everyone, so nothing may depend on who is looking.
- A change in behaviour comes with a test.
- Words people read are plain and short.

## Pull requests

Keep each to one change, say what it does and how you checked it, and add a line to `CHANGELOG.md` under an unreleased version. Don't change the version number: that is done at release.

By contributing, you agree that your work is released under this project's licence, GPL-2.0-or-later.
