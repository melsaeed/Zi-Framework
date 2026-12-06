<?php
declare(strict_types=1);

namespace Zi;

final readonly class View
{
    public function __construct(private Config $config) {}

    public function theme(): string
    {
        $theme = $this->config->get('APP_THEME', 'paper');
        if (!in_array($theme, require ZI_ROOT . '/config/themes.php', true)) {
            throw new \RuntimeException('Unknown APP_THEME');
        }
        return $theme;
    }

    public function render(string $module, string $template, string $locale, array $data = []): string
    {
        if (!in_array($module, require ZI_ROOT . '/config/modules.php', true)
            || !array_key_exists($locale, App::LOCALES) || !preg_match('/^[a-z0-9_-]+$/D', $template)) {
            throw new \InvalidArgumentException('Unknown view');
        }
        $theme = $this->theme();
        $origin = $this->config->origin();
        $dir = ZI_ROOT . "/modules/$module";
        $copy = is_file("$dir/lang/en.php") ? require "$dir/lang/en.php" : [];
        if ($locale !== 'en' && is_file("$dir/lang/$locale.php")) {
            $copy = (require "$dir/lang/$locale.php") + $copy;
        }
        $file = ZI_ROOT . "/themes/$theme/$module/$template.php";
        if (!is_file($file)) {
            $file = "$dir/views/$template.php";
        }
        $escape = static fn(string $value) => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
