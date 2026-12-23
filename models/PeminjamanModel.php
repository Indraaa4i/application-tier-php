<?php
class PeminjamanModel
{
    public function __construct(private PDO $db) {}

    private function query(string $sql, array $params = []): PDOStatement
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public function transaksi(callable $kerja): array
    {
        $this->db->beginTransaction();
        try {
            $hasil = $kerja();
            $this->db->commit();
            return $hasil;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function page(int $limit, int $offset): array
    {
        return $this->query("SELECT * FROM peminjaman ORDER BY id DESC LIMIT $limit OFFSET $offset")->fetchAll();
    }

    public function findByNo(string $no, bool $kunci = false): ?array
    {
        $sql = 'SELECT * FROM peminjaman WHERE no_peminjaman = ?' . ($kunci ? ' FOR UPDATE' : '');
        return $this->query($sql, [$no])->fetch() ?: null;
    }

    public function details(int $id): array
    {
        return $this->query('SELECT d.*, b.judul FROM peminjaman_detail d JOIN buku b ON b.id = d.id_buku
                             WHERE d.id_peminjaman = ?', [$id])->fetchAll();
    }

    public function anggotaAktif(int $id): bool
    {
        return (bool) $this->query('SELECT 1 FROM anggota WHERE id = ? AND status_aktif = 1', [$id])->fetch();
    }

    public function kurangiStok(int $buku, int $qty): bool
    {
        return $this->query('UPDATE buku SET stok = stok - ? WHERE id = ? AND stok >= ?', [$qty, $buku, $qty])->rowCount() === 1;
    }

    public function tambahStok(int $buku, int $qty): void
    {
        $this->query('UPDATE buku SET stok = stok + ? WHERE id = ?', [$qty, $buku]);
    }

    public function insert(array $data): int
    {
        $this->query("INSERT INTO peminjaman (no_peminjaman, id_anggota, id_petugas, tanggal_pinjam, batas_kembali,
                      hari_terlambat, total_denda, status) VALUES (?, ?, ?, ?, ?, 0, 0, 'Dipinjam')", $data);
        return (int) $this->db->lastInsertId();
    }

    public function insertDetail(array $data): void
    {
        $this->query('INSERT INTO peminjaman_detail (id_peminjaman, id_buku, qty, kondisi_pinjam) VALUES (?, ?, ?, ?)', $data);
    }

    public function kondisiKembali(int $idDetail, string $kondisi): void
    {
        $this->query('UPDATE peminjaman_detail SET kondisi_kembali = ? WHERE id = ?', [$kondisi, $idDetail]);
    }

    public function selesai(int $id, string $tanggal, int $hari, int $denda): void
    {
        $this->query("UPDATE peminjaman SET tanggal_kembali = ?, hari_terlambat = ?, total_denda = ?,
                      status = 'Dikembalikan' WHERE id = ?", [$tanggal, $hari, $denda, $id]);
    }
}