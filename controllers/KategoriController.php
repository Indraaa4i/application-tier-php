<?php
class KategoriController extends Controller
{
    public function __construct(private KategoriService $service) {}

    public function index(): void
    {
        $this->envelope('success', 'Daftar kategori berhasil dimuat.', $this->service->daftar(), 200);
    }

    public function show(int $id): void
    {
        $this->envelope('success', 'Detail kategori berhasil dimuat.', $this->service->detail($id), 200);
    }

    public function store(): void
    {
        $data = $this->service->tambah($this->body(), $this->clientId());
        $this->envelope('success', 'Kategori berhasil disimpan.', $data, 201);
    }

    public function update(int $id): void
    {
        $data = $this->service->ubah($id, $this->body(), $this->clientId());
        $this->envelope('success', 'Kategori berhasil diperbarui.', $data, 200);
    }

    public function destroy(int $id): void
    {
        $data = $this->service->hapus($id, $this->clientId());
        $this->envelope('success', 'Kategori berhasil dihapus.', $data, 200);
    }
}
