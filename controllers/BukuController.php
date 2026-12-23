<?php
class BukuController extends Controller
{
    public function __construct(private BukuService $service) {}

    public function index(): void
    {
        $keyword    = isset($_GET['keyword']) ? (string) $_GET['keyword'] : null;
        $idKategori = isset($_GET['id_kategori']) && $_GET['id_kategori'] !== '' ? (int) $_GET['id_kategori'] : null;
        $page       = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $limit      = isset($_GET['limit']) ? (int) $_GET['limit'] : (isset($_GET['per_page']) ? (int) $_GET['per_page'] : 100);

        $data = $this->service->daftar($keyword, $idKategori, $page, $limit);
        $this->envelope('success', 'Data buku berhasil dimuat.', $data, 200);
    }

    public function show(int $id): void
    {
        $this->envelope('success', 'Detail buku berhasil dimuat.', $this->service->detail($id), 200);
    }

    public function store(): void
    {
        $data = $this->service->tambah($this->body(), $this->clientId());
        $this->envelope('success', 'Data buku berhasil ditambahkan.', $data, 201);
    }

    public function update(int $id): void
    {
        $data = $this->service->ubah($id, $this->body(), $this->clientId());
        $this->envelope('success', 'Data buku berhasil diperbarui.', $data, 200);
    }

    public function destroy(int $id): void
    {
        $data = $this->service->hapus($id, $this->clientId());
        $this->envelope('success', 'Data buku berhasil dihapus.', $data, 200);
    }
}
