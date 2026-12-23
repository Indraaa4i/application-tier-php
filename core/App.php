<?php
class App
{
    private const ROUTES = [
        'GET /peminjaman'      => 'index',
        'GET /peminjaman/cari' => 'cari',
        'POST /peminjaman'     => 'pinjam',
        'POST /pengembalian'   => 'kembalikan',
    ];

    public function run(): void
    {
        $key = $_SERVER['REQUEST_METHOD'] . ' ' . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $base = new Controller();
        if (!isset(self::ROUTES[$key])) {
            $base->json(['pesan' => 'Endpoint tidak ditemukan'], 404);
            return;
        }
        try {
            $service = new SirkulasiService(new PeminjamanModel(Database::connect()));
            (new PeminjamanController($service))->{self::ROUTES[$key]}();
        } catch (DomainException $e) {
            $base->json(['pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $base->json(['pesan' => 'Terjadi kesalahan pada server'], 500);
        }
    }
}