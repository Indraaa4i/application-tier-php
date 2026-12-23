<?php
declare(strict_types=1);

final class AnggotaModel
{
    public function __construct(private readonly PDO $pdo) {}

    public function findAll(string $keyword = ''): array
    {
        if ($keyword !== '') {
            $sql = 'SELECT id, no_anggota, email, nama, no_telepon, alamat, aktif, tanggal_daftar
                    FROM anggota
                    WHERE no_anggota LIKE :kw OR nama LIKE :kw OR email LIKE :kw
                    ORDER BY id DESC';
            $stmt = $this->pdo->prepare($sql);
            $like = '%' . $keyword . '%';
            $stmt->execute([':kw' => $like]);
            return $stmt->fetchAll();
        }

        $stmt = $this->pdo->query(
            'SELECT id, no_anggota, email, nama, no_telepon, alamat, aktif, tanggal_daftar
             FROM anggota ORDER BY id DESC'
        );
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO anggota (no_anggota, email, password_hash, nama, no_telepon, alamat, aktif, tanggal_daftar)
                VALUES (:no_anggota, :email, :password_hash, :nama, :no_telepon, :alamat, :aktif, :tanggal_daftar)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':no_anggota'     => $data['no_anggota'],
            ':email'          => $data['email'],
            ':password_hash'  => PasswordService::hash($data['password']),
            ':nama'           => $data['nama'],
            ':no_telepon'     => $data['no_telepon'] ?? '',
            ':alamat'         => $data['alamat'] ?? '',
            ':aktif'          => !empty($data['aktif']) ? 1 : 0,
            ':tanggal_daftar' => $data['tanggal_daftar'] ?? date('Y-m-d'),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE anggota
                SET no_anggota = :no_anggota,
                    email = :email,
                    nama = :nama,
                    no_telepon = :no_telepon,
                    alamat = :alamat,
                    aktif = :aktif
                WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id'         => $id,
            ':no_anggota' => $data['no_anggota'],
            ':email'      => $data['email'],
            ':nama'       => $data['nama'],
            ':no_telepon' => $data['no_telepon'] ?? '',
            ':alamat'     => $data['alamat'] ?? '',
            ':aktif'      => !empty($data['aktif']) ? 1 : 0,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM anggota WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}