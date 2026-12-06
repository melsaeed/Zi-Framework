# Developing Zi modules

Use the smallest module that owns the feature. Start with `modules/Home` for public pages and `modules/Media` for database access and private routes. Keep reusable HTTP, database, cache and view infrastructure in `src/`. Use existing classes before adding another abstraction. Avoid copying a controller or template to change a label or a color.

## Add a page

1. Run `php brightery make:module Catalog` for a working localized page. Generated modules register through their `zi.enabled` file in alphabetical order after explicitly listed modules. For a hand-written module or to control migration dependencies, list its name in `config/modules.php`. Use the same case for its directory and namespace. The built-in loader maps `Modules\Catalog\CatalogController` to `modules/Catalog/CatalogController.php`.
2. Create `routes.php` returning a closure that accepts `Zi\App`. For example, bind `$app->router->add('GET', '/catalog', $controller->index(...));`. Registration must perform no queries. Register parameterized data access behind validated inputs. Exact paths take precedence. Use `/catalog/{slug}` for a parameter. Handlers receive ASCII letter, digit, underscore or hyphen segments in declaration order. Register the most specific parameter pattern first when patterns overlap. Trailing slashes are significant.
3. Let each controller return a `Zi\Response`. Use a repository for SQL and bind all external values with PDO. Choose explicit columns, stable sort keys and bounded pagination.
4. Use `$app->view->render('Catalog', 'index', 'en', ['items' => $items])` to render `views/index.php`. Escape text and attributes with `$escape`. Validate URL schemes separately. Add user-facing strings to `lang/en.php` and translations to other locale files.
5. Place a new numbered SQL file in `migrations/` for each schema change. Write one replay-safe statement per file. Keep already applied files immutable. Use additive changes when releases may overlap. Back up before deploying destructive schema changes.
6. Keep private routes behind authentication. For browser writes, validate a session-bound CSRF token and authorize before reading or changing stored data. Never use a shared HTML cache for authenticated content. Keep uploaded data outside the document root.
7. Declare strict types and parameter and return types. Keep secrets in the environment. New modules must work from a fresh install through the same deploy command as an upgrade.

## Verify a contribution

Run `php tests/run.php` and `sh tests/module-generator.sh`, lint the changed PHP and the extensionless CLI, then run `php brightery update` twice against a disposable installation. For database changes run `php tests/mysql.php` with credentials scoped to an empty database whose name ends in `_zi_test`. This integration test leaves its tables in that database for inspection. Check both languages and themes when editing shared views. Exercise authenticated and unauthorized paths for admin changes.

No hosted build service is required. Runtime compatibility claims require a test on the named PHP version. Keep credentials, generated caches and customer uploads out of git.
