<?php
foreach ([
    'config/Database',
    'core/HttpException',
    'core/Controller',
    'core/App',
    'models/PeminjamanModel',
    'models/KategoriModel',
    'models/BukuModel',
    'services/RealtimeNotifier',
    'services/SirkulasiService',
    'services/KategoriService',
    'services/BukuService',
    'controllers/PeminjamanController',
    'controllers/KategoriController',
    'controllers/BukuController',
] as $f) {
    require __DIR__ . "/../$f.php";
}
(new App())->run();
