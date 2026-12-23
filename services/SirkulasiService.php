<?php
class SirkulasiService
{
    private const MAKS_HARI = 7;
    private const DENDA_PER_HARI = 2000;
    private const UKURAN = 50;

    public function __construct(private PeminjamanModel $model) {}

    public function daftar(int $page): array
    {
        $page = max(1, $page);
        $rows = $this->model->page(self::UKURAN + 1, ($page - 1) * self::UKURAN);
        return ['data' => array_slice($rows, 0, self::UKURAN), 'adaBerikutnya' => count($rows) > self::UKURAN];
    }

    public function cari(string $no): array
    {
        $p = $this->model->findByNo(trim($no)) ?: throw new DomainException('Peminjaman tidak ditemukan');
        $p['details'] = $this->model->details($p['id']);
        return $p;
    }

    public function pinjam(array $in): array
    {
        $no = trim($in['noPeminjaman'] ?? '');
        $anggota = (int) ($in['idAnggota'] ?? 0);
        $petugas = (int) ($in['idPetugas'] ?? 0);
        $buku = (int) ($in['idBuku'] ?? 0);
        $qty = (int) ($in['qty'] ?? 0);
        if ($no === '' || min($anggota, $petugas, $buku, $qty) <= 0) {
            throw new DomainException('Lengkapi seluruh data peminjaman');
        }
        $tanggal = $this->tanggal($in['tanggalPinjam'] ?? '');
        $batas = $tanggal->modify('+' . self::MAKS_HARI . ' days')->format('Y-m-d');
        $kondisi = trim($in['kondisiPinjam'] ?? '') ?: 'Baik';

        return $this->model->transaksi(function () use ($no, $anggota, $petugas, $buku, $qty, $tanggal, $batas, $kondisi) {
            if ($this->model->findByNo($no)) {
                throw new DomainException('Nomor peminjaman sudah dipakai');
            }
            if (!$this->model->anggotaAktif($anggota)) {
                throw new DomainException('Anggota tidak ditemukan atau tidak aktif');
            }
            if (!$this->model->kurangiStok($buku, $qty)) {
                throw new DomainException('Buku tidak ditemukan atau stok tidak cukup');
            }
            $id = $this->model->insert([$no, $anggota, $petugas, $tanggal->format('Y-m-d'), $batas]);
            $this->model->insertDetail([$id, $buku, $qty, $kondisi]);
            return ['id' => $id, 'noPeminjaman' => $no, 'batasKembali' => $batas];
        });
    }

    public function kembalikan(array $in): array
    {
        $no = trim($in['noPeminjaman'] ?? '');
        $tanggal = $this->tanggal($in['tanggalKembali'] ?? '');
        $kondisi = trim($in['kondisiKembali'] ?? '') ?: 'Baik';

        return $this->model->transaksi(function () use ($no, $tanggal, $kondisi) {
            $p = $this->model->findByNo($no, true) ?: throw new DomainException('Peminjaman tidak ditemukan');
            if (strcasecmp($p['status'], 'Dikembalikan') === 0) {
                throw new DomainException('Transaksi sudah dikembalikan');
            }
            if ($tanggal < $this->tanggal($p['tanggal_pinjam'])) {
                throw new DomainException('Tanggal kembali tidak boleh sebelum tanggal pinjam');
            }
            $batas = $this->tanggal($p['batas_kembali']);
            $terlambat = $tanggal > $batas ? $batas->diff($tanggal)->days : 0;
            $denda = $terlambat * self::DENDA_PER_HARI;

            foreach ($this->model->details($p['id']) as $d) {
                $this->model->kondisiKembali($d['id'], $kondisi);
                if (strcasecmp($kondisi, 'Hilang') !== 0) {
                    $this->model->tambahStok($d['id_buku'], $d['qty']);
                }
            }
            $this->model->selesai($p['id'], $tanggal->format('Y-m-d'), $terlambat, $denda);
            return ['noPeminjaman' => $no, 'hariTerlambat' => $terlambat, 'totalDenda' => $denda];
        });
    }

    private function tanggal(string $teks): DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $teks);
        if (!$d || $d->format('Y-m-d') !== $teks) {
            throw new DomainException('Format tanggal harus YYYY-MM-DD');
        }
        return $d;
    }
}