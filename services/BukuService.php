<?php
class BukuService
{
    private const DEFAULT_LIMIT = 100;
    private const MAX_LIMIT = 500;

    public function __construct(
        private BukuModel $model,
        private RealtimeNotifier $notifier
    ) {}

    public function daftar(?string $keyword, ?int $idKategori, int $page, int $limit): array
    {
        $safePage = max(1, $page);
        $safeLimit = $limit > 0 ? min($limit, self::MAX_LIMIT) : self::DEFAULT_LIMIT;
        $offset = ($safePage - 1) * $safeLimit;

        $cleanKeyword = ($keyword !== null && trim($keyword) !== '') ? trim($keyword) : null;
        $cleanKategori = ($idKategori !== null && $idKategori > 0) ? $idKategori : null;

        $rows = $this->model->searchAndPaginate($cleanKeyword, $cleanKategori, $safeLimit + 1, $offset);
        $hasMore = count($rows) > $safeLimit;
        $items = array_slice($rows, 0, $safeLimit);

        return [
            'items'    => $items,
            'page'     => $safePage,
            'limit'    => $safeLimit,
            'has_more' => $hasMore,
        ];
    }

    public function detail(int $id): array
    {
        if ($id <= 0) {
            throw new HttpException('ID buku tidak valid.', 422);
        }
        $buku = $this->model->findById($id);
        if (!$buku) {
            throw new HttpException('Data buku tidak ditemukan.', 404);
        }
        return $buku;
    }

    public function tambah(array $in, ?string $senderId = null): array
    {
        $payload = $this->validasi($in);
        $id = $this->model->insert($payload);
        $created = $this->model->findById($id);
        if (!$created) {
            throw new HttpException('Gagal membaca data buku yang baru disimpan.', 500);
        }

        $this->notifier->broadcast('buku_created', $created, $senderId);
        return $created;
    }

    public function ubah(int $id, array $in, ?string $senderId = null): array
    {
        if ($id <= 0) {
            throw new HttpException('ID buku tidak valid.', 422);
        }
        if (!$this->model->findById($id)) {
            throw new HttpException('Data buku tidak ditemukan.', 404);
        }

        $payload = $this->validasi($in);
        $this->model->update($id, $payload);
        $updated = $this->model->findById($id);
        if (!$updated) {
            throw new HttpException('Gagal membaca data buku setelah diperbarui.', 500);
        }

        $this->notifier->broadcast('buku_updated', $updated, $senderId);
        return $updated;
    }

    public function hapus(int $id, ?string $senderId = null): array
    {
        if ($id <= 0) {
            throw new HttpException('ID buku tidak valid.', 422);
        }
        $existing = $this->model->findById($id);
        if (!$existing) {
            throw new HttpException('Data buku tidak ditemukan.', 404);
        }
        if ($this->model->hasPeminjamanDetail($id)) {
            throw new HttpException('Buku tidak dapat dihapus karena sudah memiliki riwayat peminjaman.', 409);
        }

        try {
            $this->model->delete($id);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1451) {
                throw new HttpException('Buku tidak dapat dihapus karena sudah memiliki riwayat peminjaman.', 409);
            }
            throw $e;
        }

        $deleted = [
            'id'    => $id,
            'judul' => $existing['judul'],
        ];
        $this->notifier->broadcast('buku_deleted', $deleted, $senderId);
        return $deleted;
    }

    private function validasi(array $in): array
    {
        $rawIdKategori = $in['id_kategori'] ?? $in['idKategori'] ?? null;
        if ($rawIdKategori === null || !is_numeric($rawIdKategori) || (int) $rawIdKategori <= 0) {
            throw new HttpException('Kategori buku wajib dipilih.', 422);
        }
        $idKategori = (int) $rawIdKategori;
        if (!$this->model->kategoriExists($idKategori)) {
            throw new HttpException('Kategori buku tidak ditemukan.', 422);
        }

        $isbn     = trim((string) ($in['isbn'] ?? ''));
        $judul    = trim((string) ($in['judul'] ?? ''));
        $penulis  = trim((string) ($in['penulis'] ?? ''));
        $penerbit = trim((string) ($in['penerbit'] ?? ''));

        if ($judul === '') {
            throw new HttpException('Judul buku tidak boleh kosong.', 422);
        }
        if ($penulis === '') {
            throw new HttpException('Penulis buku tidak boleh kosong.', 422);
        }
        if (mb_strlen($isbn) > 25) {
            throw new HttpException('ISBN maksimal 25 karakter.', 422);
        }
        if (mb_strlen($judul) > 200) {
            throw new HttpException('Judul buku maksimal 200 karakter.', 422);
        }
        if (mb_strlen($penulis) > 120) {
            throw new HttpException('Penulis buku maksimal 120 karakter.', 422);
        }
        if (mb_strlen($penerbit) > 120) {
            throw new HttpException('Penerbit buku maksimal 120 karakter.', 422);
        }

        $rawTahun = $in['tahun_terbit'] ?? $in['tahunTerbit'] ?? null;
        if ($rawTahun === null || filter_var($rawTahun, FILTER_VALIDATE_INT) === false) {
            throw new HttpException('Tahun terbit tidak valid.', 422);
        }
        $tahunTerbit = (int) $rawTahun;
        if ($tahunTerbit < 1901 || $tahunTerbit > 2155) {
            throw new HttpException('Tahun terbit harus berada di antara 1901 hingga 2155.', 422);
        }

        $rawStok = $in['stok'] ?? null;
        if ($rawStok === null || filter_var($rawStok, FILTER_VALIDATE_INT) === false) {
            throw new HttpException('Stok buku harus berupa angka bulat.', 422);
        }
        $stok = (int) $rawStok;
        if ($stok < 0) {
            throw new HttpException('Stok buku tidak boleh kurang dari 0.', 422);
        }

        $rawActive = $in['active'] ?? $in['aktif'] ?? 1;
        $active = ($rawActive === true || $rawActive === 1 || $rawActive === '1' || $rawActive === 'true') ? 1 : 0;

        return [
            'id_kategori'  => $idKategori,
            'isbn'         => $isbn,
            'judul'        => $judul,
            'penulis'      => $penulis,
            'penerbit'     => $penerbit,
            'tahun_terbit' => $tahunTerbit,
            'stok'         => $stok,
            'active'       => $active,
        ];
    }
}
