<?php
class App
{
    private const SIRKULASI_ROUTES = [
        'GET /peminjaman'      => 'index',
        'GET /peminjaman/cari' => 'cari',
        'POST /peminjaman'     => 'pinjam',
        'POST /pengembalian'   => 'kembalikan',
    ];

    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
        if ($path === '') {
            $path = '/';
        }

        $key = "$method $path";
        $base = new Controller();

        // 1. Route eksisting modul Transaksi Sirkulasi (dipertahankan identik)
        if (isset(self::SIRKULASI_ROUTES[$key])) {
            try {
                $service = new SirkulasiService(new PeminjamanModel(Database::connect()));
                (new PeminjamanController($service))->{self::SIRKULASI_ROUTES[$key]}();
            } catch (DomainException $e) {
                $base->json(['pesan' => $e->getMessage()], 422);
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $base->json(['pesan' => 'Terjadi kesalahan pada server'], 500);
            }
            return;
        }

        // 2. Route modul Koleksi Buku (/buku dan /kategori) dengan envelope {status, message, data}
        if ($this->isKoleksiPath($path)) {
            try {
                $this->dispatchKoleksi($method, $path, $base);
            } catch (HttpException $e) {
                $base->envelope('error', $e->getMessage(), null, $e->getStatusCode());
            } catch (DomainException | InvalidArgumentException $e) {
                $base->envelope('error', $e->getMessage(), null, 422);
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $base->envelope('error', 'Terjadi kesalahan pada server.', null, 500);
            }
            return;
        }

        $base->json(['status' => 'error', 'message' => 'Endpoint tidak ditemukan', 'pesan' => 'Endpoint tidak ditemukan', 'data' => null], 404);
    }

    private function isKoleksiPath(string $path): bool
    {
        return $path === '/buku'
            || str_starts_with($path, '/buku/')
            || $path === '/kategori'
            || str_starts_with($path, '/kategori/');
    }

    private function dispatchKoleksi(string $method, string $path, Controller $base): void
    {
        $db = Database::connect();
        $notifier = new RealtimeNotifier();

        // Resource: /buku & /buku/{id}
        if ($path === '/buku') {
            $controller = new BukuController(new BukuService(new BukuModel($db), $notifier));
            if ($method === 'GET') {
                if (isset($_GET['id']) && $_GET['id'] !== '') {
                    $controller->show((int) $_GET['id']);
                    return;
                }
                $controller->index();
                return;
            }
            if ($method === 'POST') {
                $controller->store();
                return;
            }
            if ($method === 'PUT' && isset($_GET['id'])) {
                $controller->update((int) $_GET['id']);
                return;
            }
            if ($method === 'DELETE' && isset($_GET['id'])) {
                $controller->destroy((int) $_GET['id']);
                return;
            }
        } elseif (preg_match('#^/buku/(\d+)$#', $path, $m)) {
            $id = (int) $m[1];
            $controller = new BukuController(new BukuService(new BukuModel($db), $notifier));
            if ($method === 'GET') {
                $controller->show($id);
                return;
            }
            if ($method === 'PUT') {
                $controller->update($id);
                return;
            }
            if ($method === 'DELETE') {
                $controller->destroy($id);
                return;
            }
        }

        // Resource: /kategori & /kategori/{id}
        if ($path === '/kategori') {
            $controller = new KategoriController(new KategoriService(new KategoriModel($db), $notifier));
            if ($method === 'GET') {
                if (isset($_GET['id']) && $_GET['id'] !== '') {
                    $controller->show((int) $_GET['id']);
                    return;
                }
                $controller->index();
                return;
            }
            if ($method === 'POST') {
                $controller->store();
                return;
            }
            if ($method === 'PUT' && isset($_GET['id'])) {
                $controller->update((int) $_GET['id']);
                return;
            }
            if ($method === 'DELETE' && isset($_GET['id'])) {
                $controller->destroy((int) $_GET['id']);
                return;
            }
        } elseif (preg_match('#^/kategori/(\d+)$#', $path, $m)) {
            $id = (int) $m[1];
            $controller = new KategoriController(new KategoriService(new KategoriModel($db), $notifier));
            if ($method === 'GET') {
                $controller->show($id);
                return;
            }
            if ($method === 'PUT') {
                $controller->update($id);
                return;
            }
            if ($method === 'DELETE') {
                $controller->destroy($id);
                return;
            }
        }

        $base->envelope('error', 'Endpoint atau metode HTTP tidak didukung.', null, 404);
    }
}
