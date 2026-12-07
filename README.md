# Zi Framework

Zi is Brightery’s modular PHP/MySQL framework. It follows Thonem’s convention of keeping routes, controllers, models, templates and migrations together by feature. The starter includes a localized public site, System settings, Blog publishing and a private media library.

## Start a project

Use PHP 8.5 CLI and FPM, MySQL 8, PDO MySQL, Fileinfo and GD with WebP support. Composer is optional. The framework and starter modules ship in this repository.

1. Clone the repository and copy `.env.example` to `.env`.
2. Set `APP_URL` to the site's public origin. Create a MySQL database and set its credentials in `.env`. Use an account scoped to that database.
3. Run the deploy command as the site user, or configure a shared group with inherited group ownership and write access on the cache directory for both deploy and web users. Point the web document root at `public/`.
4. Run `php brightery update` from the project root. Use the same command after each code deployment.
5. For local browsing, set `APP_URL=http://localhost:8000` and run `php -S localhost:8000 -t public dev-router.php`. Open `/en/` or `/ar/`.

Apache rewrite rules ship in `public/.htaccess`. For Nginx, adapt [the location configuration](config/nginx-location.conf) to your server and FPM socket. Terminate HTTPS before enabling the media administration area.

## What the deploy command does

`php brightery update` acquires a MySQL advisory lock, checks every recorded migration against the release before running pending SQL, applies new migrations in manifest and filename order, and switches the file cache to a new generation. Requests already generating a page can finish without overwriting entries in the new generation. It exits nonzero on failure. MySQL DDL can commit immediately, so each migration must be individually safe to repeat. If preflight reports a missing or changed migration, restore the original script and its module manifest entry, then retry. Use a new migration file for schema corrections. Deliver the release files through your usual deployment process before running the command. The command does not download code.

## Create a module

Run `php brightery make:module ProductCatalog` in your development checkout. Open `/en/product-catalog` or `/ar/product-catalog`. Edit the controller, view and language files in `modules/ProductCatalog/`. Both dictionaries start with the module name as an editable title. The generated `zi.enabled` file registers the module. Commit the whole directory with the feature and deploy normally.

## Customize the starter

| Feature | Entry point |
| --- | --- |
| Modules and routes | Register a module in `config/modules.php`; its `routes.php` binds HTTP methods and paths to handlers. |
| Languages | Register the locale and direction in `App::LOCALES`. Add a dictionary under the module's `lang/` directory. English provides fallback strings. |
| Themes | Set `APP_THEME=paper` or `midnight`. Register additional themes in `config/themes.php`, provide their CSS and optionally override module templates in `themes/{theme}/{module}/{template}.php`. |
| SEO | Home includes per-language canonical URLs, alternate languages, a sitemap and a robots endpoint. Set the public origin explicitly. Extend the sitemap when adding indexable pages. |
| Media | The private library uploads on file selection, lists saved files and serves authenticated downloads. Each file input defines its accepted formats, byte limit, image dimensions and center crop or proportional resize. See [media setup](docs/media.md). |
| Cache | `Cache::remember` stores JSON-compatible values with an expiry. Public HTML cache keys include locale, theme and origin. Clear manually with `php brightery cache:clear`. |

Read [the contributor and AI guide](AGENTS.md) for a module walkthrough, project conventions and local verification. PHP 8.6 is a compatibility target. Run the suite and MySQL integration checks on each target runtime before declaring support.

See the [UI component guide](docs/ui.md) for frontend and admin themes, international phone entry and reusable form controls.

## System and Blog

Deploy the files and run `php brightery update` to install both modules. Set `ADMIN_PASSWORD_HASH` in the private environment to a PHP password hash for the administrator. Use the [local hash-generation example](docs/media.md) and put the hash in the admin setting. Log in over HTTPS with username `admin`. Existing media-only credentials stay scoped to Media.

| Page | Use |
| --- | --- |
| `/admin/system` | Set the homepage title and description separately for English and Arabic. Empty values restore the localized defaults. Saving clears cached pages. |
| `/admin/blog` | Filter by language, status or title. Select individual posts or the current page to move them to Trash or restore them as private drafts. If any selection is stale or ineligible, the entire batch is rolled back. A revision check prevents a stale form from overwriting a newer save. |
| `/en/blog` and `/ar/blog` | Browse published posts in that language, newest publication first. Each article has a canonical URL and an optional search description from its summary. |

Each post has a language, a lowercase ASCII URL slug, title, summary and plain-text body. Blank lines separate paragraphs. Save as **draft** for private editing or **published** to make it public. Choose **trash** to withdraw it. Filter the admin list by Trash to restore it. Each language can reuse the same slug. Changing a published slug changes its URL.

Run `php tests/publishing.php` in a disposable checkout for the SQLite-backed request tests. Run `php tests/mysql.php` against the dedicated empty MySQL test database for the production schema and migration replay.

RSS readers can subscribe at `/en/blog/feed.xml` and `/ar/blog/feed.xml`. Each feed lists the latest 20 published articles in its language. An article keeps its feed identifier when its title or slug changes.

The update command checks the starter tables and migration ledger against their required columns, indexes and storage engine. A mismatch identifies the affected table or index before the update reports success. Resolve the schema discrepancy from a verified backup or migration and rerun the same command. On upgrades from global media settings, the updater and upload endpoint detect conflicting legacy rules and name the per-input definition to reconcile.

Admin authentication logs failed credential checks and throttles a peer for the remainder of a five-minute window after ten failures. The counter uses private storage outside the application cache. For reverse proxies, configure trusted real-IP handling at the web server so PHP receives the client address in REMOTE_ADDR. Each application host maintains its own counters.
