<?php
declare(strict_types=1);

final class RiwayatModel
{
    public function __construct(private readonly PDO $pdo) {}

    public function findByAnggotaId(int $anggotaId): array
    {
        $sql = 'SELECT id, anggota_id, buku_id, tanggal_pinjam, tanggal_kembali, status
                FROM riwayat_peminjaman
                WHERE anggota_id = :anggota_id
                ORDER BY tanggal_pinjam DESC, id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':anggota_id' => $anggotaId]);
        return $stmt->fetchAll();
    }
}