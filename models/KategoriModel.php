<?php
class KategoriModel
{
    public function __construct(private PDO $db) {}

    public function findAll(): array
    {
        $st = $this->db->query('SELECT id, kode_kategori, nama_kategori, rak_lokasi FROM kategori ORDER BY id ASC');
        return array_map([$this, 'normalize'], $st->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $st = $this->db->prepare('SELECT id, kode_kategori, nama_kategori, rak_lokasi FROM kategori WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ? $this->normalize($row) : null;
    }

    public function existsKode(string $kode, int $excludeId = 0): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM kategori WHERE kode_kategori = ? AND id <> ? LIMIT 1');
        $st->execute([$kode, $excludeId]);
        return (bool) $st->fetchColumn();
    }

    public function countBukuByKategori(int $id): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM buku WHERE id_kategori = ?');
        $st->execute([$id]);
        return (int) $st->fetchColumn();
    }

    public function insert(string $kode, string $nama, string $rak): int
    {
        $st = $this->db->prepare('INSERT INTO kategori (kode_kategori, nama_kategori, rak_lokasi) VALUES (?, ?, ?)');
        $st->execute([$kode, $nama, $rak]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $kode, string $nama, string $rak): void
    {
        $st = $this->db->prepare('UPDATE kategori SET kode_kategori = ?, nama_kategori = ?, rak_lokasi = ? WHERE id = ?');
        $st->execute([$kode, $nama, $rak, $id]);
    }

    public function delete(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM kategori WHERE id = ?');
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }

    private function normalize(array $row): array
    {
        return [
            'id'            => (int) $row['id'],
            'kode_kategori' => (string) $row['kode_kategori'],
            'nama_kategori' => (string) $row['nama_kategori'],
            'rak_lokasi'    => (string) $row['rak_lokasi'],
        ];
    }
}
