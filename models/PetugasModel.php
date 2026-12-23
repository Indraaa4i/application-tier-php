<?php
declare(strict_types=1);

final class PetugasModel
{
    public function __construct(private readonly PDO $pdo) {}

    public function findAll(string $keyword = ''): array
    {
        if ($keyword !== '') {
            $sql = 'SELECT id, nama, username, shift, aktif
                    FROM petugas
                    WHERE nama LIKE :kw OR username LIKE :kw OR shift LIKE :kw
                    ORDER BY id DESC';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':kw' => '%' . $keyword . '%']);
            return $stmt->fetchAll();
        }

        $stmt = $this->pdo->query('SELECT id, nama, username, shift, aktif FROM petugas ORDER BY id DESC');
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO petugas (nama, username, password_hash, shift, aktif)
                VALUES (:nama, :username, :password_hash, :shift, :aktif)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nama'          => $data['nama'],
            ':username'      => $data['username'],
            ':password_hash' => PasswordService::hash($data['password']),
            ':shift'         => $data['shift'] ?? 'Pagi',
            ':aktif'         => !empty($data['aktif']) ? 1 : 0,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        if (!empty($data['password'])) {
            $sql = 'UPDATE petugas
                    SET nama = :nama, username = :username, password_hash = :password_hash, shift = :shift, aktif = :aktif
                    WHERE id = :id';
            $params = [
                ':id'            => $id,
                ':nama'          => $data['nama'],
                ':username'      => $data['username'],
                ':password_hash' => PasswordService::hash($data['password']),
                ':shift'         => $data['shift'] ?? 'Pagi',
                ':aktif'         => !empty($data['aktif']) ? 1 : 0,
            ];
        } else {
            $sql = 'UPDATE petugas
                    SET nama = :nama, username = :username, shift = :shift, aktif = :aktif
                    WHERE id = :id';
            $params = [
                ':id'       => $id,
                ':nama'     => $data['nama'],
                ':username' => $data['username'],
                ':shift'    => $data['shift'] ?? 'Pagi',
                ':aktif'    => !empty($data['aktif']) ? 1 : 0,
            ];
        }

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM petugas WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}