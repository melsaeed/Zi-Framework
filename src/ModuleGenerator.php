<?php
declare(strict_types=1);

namespace Zi;

final class ModuleGenerator
{
    public static function create(string $name): string
    {
        if (!preg_match('/^[A-Z][a-zA-Z0-9]{0,63}$/D', $name)) {
            throw new \InvalidArgumentException('Use a PascalCase module name of up to 64 ASCII letters and digits.');
        }
        $slug = strtolower(preg_replace(['/([A-Z]+)([A-Z][a-z])/', '/([a-z0-9])([A-Z])/'], '$1-$2', $name));
        $root = ZI_ROOT . '/modules';
        foreach (scandir($root) as $entry) {
            if (strcasecmp($entry, $name) === 0) {
                throw new \RuntimeException("Module already exists: $entry");
            }
        }
        $tokens = ['{{name}}' => $name, '{{slug}}' => $slug, '{{title}}' => ucwords(str_replace('-', ' ', $slug))];
        $stage = $root . '/.zi-' . bin2hex(random_bytes(12));
        if (!mkdir($stage, 0755)) {
            throw new \RuntimeException('Cannot stage module');
        }
        $files = ['routes.php' => 'routes', "{$name}Controller.php" => 'controller',
            'views/index.php' => 'view', 'lang/en.php' => 'lang', 'lang/ar.php' => 'lang'];
        try {
            if (!mkdir("$stage/views") || !mkdir("$stage/lang")) {
                throw new \RuntimeException('Cannot create module directories');
            }
            foreach ($files as $path => $template) {
                $stub = file_get_contents(ZI_ROOT . "/resources/module/$template.stub");
                if ($stub === false) {
                    throw new \RuntimeException("Cannot read $template template");
                }
                $body = strtr($stub, $tokens);
                if (file_put_contents("$stage/$path", $body) !== strlen($body)) {
                    throw new \RuntimeException("Cannot write $path");
                }
            }
            // Register staged routes against the current application before enabling the module.
            $app = new App(Config::load());
            require "$stage/{$name}Controller.php";
            (require "$stage/routes.php")($app);
            if (!touch("$stage/zi.enabled") || !rename($stage, "$root/$name")) {
                throw new \RuntimeException("Cannot publish module $name");
            }
        } finally {
            if (is_dir($stage)) {
                foreach (array_merge(array_keys($files), ['zi.enabled']) as $path) {
                    if (is_file("$stage/$path")) {
                        unlink("$stage/$path");
                    }
                }
                foreach (['views', 'lang'] as $dir) {
                    if (is_dir("$stage/$dir")) {
                        rmdir("$stage/$dir");
                    }
                }
                rmdir($stage);
            }
        }
        return $slug;
    }
}
