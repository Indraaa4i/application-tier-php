<?php
class KategoriService
{
    public function __construct(
        private KategoriModel $model,
        private RealtimeNotifier $notifier
    ) {}

    public function daftar(): array
    {
        return $this->model->findAll();
    }

    public function detail(int $id): array
    {
        if ($id <= 0) {
            throw new HttpException('ID kategori tidak valid.', 422);
        }
        $kategori = $this->model->findById($id);
        if (!$kategori) {
            throw new HttpException('Kategori tidak ditemukan.', 404);
        }
        return $kategori;
    }

    public function tambah(array $in, ?string $senderId = null): array
    {
        [$kode, $nama, $rak] = $this->validasi($in, 0);
        try {
            $id = $this->model->insert($kode, $nama, $rak);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                throw new HttpException("Kode kategori \"$kode\" sudah digunakan.", 409);
            }
            throw $e;
        }

        $created = $this->model->findById($id) ?? [
            'id'            => $id,
            'kode_kategori' => $kode,
            'nama_kategori' => $nama,
            'rak_lokasi'    => $rak,
        ];
        $this->notifier->broadcast('kategori_created', $created, $senderId);
        return $created;
    }

    public function ubah(int $id, array $in, ?string $senderId = null): array
    {
        if ($id <= 0) {
            throw new HttpException('ID kategori tidak valid.', 422);
        }
        if (!$this->model->findById($id)) {
            throw new HttpException('Kategori tidak ditemukan.', 404);
        }

        [$kode, $nama, $rak] = $this->validasi($in, $id);
        try {
            $this->model->update($id, $kode, $nama, $rak);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                throw new HttpException("Kode kategori \"$kode\" sudah digunakan.", 409);
            }
            throw $e;
        }

        $updated = $this->model->findById($id) ?? [
            'id'            => $id,
            'kode_kategori' => $kode,
            'nama_kategori' => $nama,
            'rak_lokasi'    => $rak,
        ];
        $this->notifier->broadcast('kategori_updated', $updated, $senderId);
        return $updated;
    }

    public function hapus(int $id, ?string $senderId = null): array
    {
        if ($id <= 0) {
            throw new HttpException('ID kategori tidak valid.', 422);
        }
        $existing = $this->model->findById($id);
        if (!$existing) {
            throw new HttpException('Kategori tidak ditemukan.', 404);
        }
        if ($this->model->countBukuByKategori($id) > 0) {
            throw new HttpException('Kategori tidak dapat dihapus karena masih digunakan oleh data buku.', 409);
        }

        try {
            $this->model->delete($id);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1451) {
                throw new HttpException('Kategori tidak dapat dihapus karena masih digunakan oleh data buku.', 409);
            }
            throw $e;
        }

        $deleted = [
            'id'            => $id,
            'nama_kategori' => $existing['nama_kategori'],
        ];
        $this->notifier->broadcast('kategori_deleted', $deleted, $senderId);
        return $deleted;
    }

    private function validasi(array $in, int $excludeId): array
    {
        $kode = trim((string) ($in['kode_kategori'] ?? $in['kodeKategori'] ?? ''));
        $nama = trim((string) ($in['nama_kategori'] ?? $in['namaKategori'] ?? ''));
        $rak  = trim((string) ($in['rak_lokasi'] ?? $in['rakLokasi'] ?? ''));

        if ($kode === '' || $nama === '' || $rak === '') {
            throw new HttpException('Kode kategori, nama kategori, dan lokasi rak wajib diisi.', 422);
        }
        if (mb_strlen($kode) > 20) {
            throw new HttpException('Kode kategori maksimal 20 karakter.', 422);
        }
        if (mb_strlen($nama) > 100) {
            throw new HttpException('Nama kategori maksimal 100 karakter.', 422);
        }
        if (mb_strlen($rak) > 100) {
            throw new HttpException('Lokasi rak maksimal 100 karakter.', 422);
        }
        if ($this->model->existsKode($kode, $excludeId)) {
            throw new HttpException("Kode kategori \"$kode\" sudah digunakan.", 409);
        }

        return [$kode, $nama, $rak];
    }
}
