#!/bin/sh
set -eu
root=$(CDPATH='' cd -- "$(dirname -- "$0")/.." && pwd)
fixture=$(mktemp -d)
trap 'rm -rf "$fixture"' EXIT
cd "$root"
cp -R bootstrap.php brightery src config modules resources "$fixture/"
cd "$fixture"
php brightery make:module ProductCatalog
php -r '
require "bootstrap.php";
$app = new Zi\App(new Zi\Config(["APP_URL" => "https://zi.example"]));
foreach (Zi\App::LOCALES as $locale => $direction) {
    $path = "/$locale/product-catalog";
    $response = $app->router->dispatch("GET", $path);
    if ($response->status !== 200 || !str_contains($response->body, "dir=\"$direction\"")
        || !str_contains($response->body, "https://zi.example$path")
        || !str_contains($response->body, "<h1>Product Catalog</h1>")) {
        throw new RuntimeException("Generated route failed: $path");
    }
}
'
echo 'PASS generated module boots in both locales'
echo 'user edit' > modules/ProductCatalog/lang/en.php
for invalid in ProductCatalog productCatalog Home Controls '../Escape' 'A/B' 'Bad.Name'; do
    if php brightery make:module "$invalid" >/dev/null 2>&1; then
        echo "Unexpected success for $invalid" >&2
        exit 1
    fi
done
test ! -e modules/Controls
php -r 'require "bootstrap.php"; new Zi\App(Zi\Config::load());'
test "$(cat modules/ProductCatalog/lang/en.php)" = 'user edit'
echo 'PASS invalid and duplicate names preserve existing files'
mv resources/module/routes.stub resources/module/routes-disabled.stub
if php brightery make:module FailedModule >/dev/null 2>&1; then exit 1; fi
test ! -e modules/FailedModule
test -z "$(find modules -name '.zi-*' -print)"
echo 'PASS interrupted generation leaves registry clean'
