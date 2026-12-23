<?php
foreach (['config/Database', 'core/Controller', 'core/App', 'models/PeminjamanModel',
          'services/SirkulasiService', 'controllers/PeminjamanController'] as $f) {
    require __DIR__ . "/../$f.php";
}
(new App())->run();