<?php
class PeminjamanController extends Controller
{
    public function __construct(private SirkulasiService $service) {}
    public function index(): void { $this->json($this->service->daftar((int) ($_GET['page'] ?? 1))); }
    public function cari(): void { $this->json($this->service->cari($_GET['no'] ?? '')); }
    public function pinjam(): void { $this->json($this->service->pinjam($this->body()), 201); }
    public function kembalikan(): void { $this->json($this->service->kembalikan($this->body())); }
}