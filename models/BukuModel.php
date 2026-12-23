<?php
class BukuModel
{
    public function __construct(private PDO $db) {}

    public function searchAndPaginate(?string $keyword, ?int $idKategori, int $limit, int $offset): array
    {
        $sql = 'SELECT b.id, b.id_kategori, k.nama_kategori, b.isbn, b.judul, b.penulis,
                       b.penerbit, b.tahun_terbit, b.stok, b.active
                FROM buku b
                LEFT JOIN kategori k ON b.id_kategori = k.id
                WHERE 1=1';

        $params = [];
        if ($keyword !== null && trim($keyword) !== '') {
            $sql .= ' AND (b.judul LIKE ? OR b.penulis LIKE ? OR b.isbn LIKE ?)';
            $like = '%' . trim($keyword) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($idKategori !== null && $idKategori > 0) {
            $sql .= ' AND b.id_kategori = ?';
            $params[] = $idKategori;
        }

        $safeLimit = max(1, $limit);
        $safeOffset = max(0, $offset);
        $sql .= " ORDER BY b.id ASC LIMIT $safeLimit OFFSET $safeOffset";

        $st = $this->db->prepare($sql);
        $st->execute($params);
        return array_map([$this, 'normalize'], $st->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $st = $this->db->prepare(
            'SELECT b.id, b.id_kategori, k.nama_kategori, b.isbn, b.judul, b.penulis,
                    b.penerbit, b.tahun_terbit, b.stok, b.active
             FROM buku b
             LEFT JOIN kategori k ON b.id_kategori = k.id
             WHERE b.id = ?'
        );
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ? $this->normalize($row) : null;
    }

    public function kategoriExists(int $idKategori): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM kategori WHERE id = ? LIMIT 1');
        $st->execute([$idKategori]);
        return (bool) $st->fetchColumn();
    }

    public function hasPeminjamanDetail(int $idBuku): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM peminjaman_detail WHERE id_buku = ? LIMIT 1');
        $st->execute([$idBuku]);
        return (bool) $st->fetchColumn();
    }

    public function insert(array $data): int
    {
        $st = $this->db->prepare(
            'INSERT INTO buku (id_kategori, isbn, judul, penulis, penerbit, tahun_terbit, stok, active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $data['id_kategori'],
            $data['isbn'],
            $data['judul'],
            $data['penulis'],
            $data['penerbit'],
            $data['tahun_terbit'],
            $data['stok'],
            $data['active'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $st = $this->db->prepare(
            'UPDATE buku
             SET id_kategori = ?, isbn = ?, judul = ?, penulis = ?,
                 penerbit = ?, tahun_terbit = ?, stok = ?, active = ?
             WHERE id = ?'
        );
        $st->execute([
            $data['id_kategori'],
            $data['isbn'],
            $data['judul'],
            $data['penulis'],
            $data['penerbit'],
            $data['tahun_terbit'],
            $data['stok'],
            $data['active'],
            $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM buku WHERE id = ?');
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }

    private function normalize(array $row): array
    {
        return [
            'id'            => (int) $row['id'],
            'id_kategori'   => (int) $row['id_kategori'],
            'nama_kategori' => $row['nama_kategori'] !== null ? (string) $row['nama_kategori'] : null,
            'isbn'          => (string) ($row['isbn'] ?? ''),
            'judul'         => (string) ($row['judul'] ?? ''),
            'penulis'       => (string) ($row['penulis'] ?? ''),
            'penerbit'      => (string) ($row['penerbit'] ?? ''),
            'tahun_terbit'  => (int) $row['tahun_terbit'],
            'stok'          => (int) $row['stok'],
            'active'        => ((int) $row['active']) === 1 ? 1 : 0,
        ];
    }
}
