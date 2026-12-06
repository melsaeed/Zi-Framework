<?php
declare(strict_types=1);

namespace Zi;

final readonly class App
{
    public View $view;
    public Cache $cache;
    public Database $db;
    public Router $router;
    public const LOCALES = ['en' => 'ltr', 'ar' => 'rtl'];

    public function __construct(public Config $config)
    {
        $this->view = new View($config);
        $this->cache = new Cache(ZI_ROOT . '/storage/cache');
        $this->db = new Database($config);
        $this->router = new Router();
        foreach (require ZI_ROOT . '/config/modules.php' as $module) {
            (require ZI_ROOT . "/modules/$module/routes.php")($this);
        }
    }
}
