<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../services/PasswordService.php';
require_once __DIR__ . '/../services/RealtimeNotifier.php';
require_once __DIR__ . '/../models/AnggotaModel.php';
require_once __DIR__ . '/../models/PetugasModel.php';
require_once __DIR__ . '/../models/RiwayatModel.php';
require_once __DIR__ . '/../controllers/AnggotaController.php';
require_once __DIR__ . '/../controllers/PetugasController.php';

$pdo = getDbConnection();
$resource = $_GET['resource'] ?? '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = file_get_contents('php://input') ?: '';
$input = json_decode($rawBody, true);
if (!is_array($input)) {
    $input = $_POST;
}

switch ($resource) {
    case 'anggota':
        $ctrl = new AnggotaController(new AnggotaModel($pdo));
        if ($method === 'GET') {
            $ctrl->index((string) ($_GET['q'] ?? ''));
        }
        if ($method === 'POST') {
            $ctrl->store($input);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            $ctrl->update($id, $input);
        }
        if ($method === 'DELETE') {
            $ctrl->destroy($id);
        }
        break;

    case 'petugas':
        $ctrl = new PetugasController(new PetugasModel($pdo));
        if ($method === 'GET') {
            $ctrl->index((string) ($_GET['q'] ?? ''));
        }
        if ($method === 'POST') {
            $ctrl->store($input);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            $ctrl->update($id, $input);
        }
        if ($method === 'DELETE') {
            $ctrl->destroy($id);
        }
        break;

    case 'riwayat':
        $anggotaId = isset($_GET['anggota_id']) ? (int) $_GET['anggota_id'] : 0;
        if ($anggotaId <= 0) {
            Response::json(400, ['status' => 'error', 'message' => 'anggota_id wajib diisi.']);
        }
        $model = new RiwayatModel($pdo);
        Response::json(200, ['status' => 'ok', 'data' => $model->findByAnggotaId($anggotaId)]);
        break;

    default:
        Response::json(404, ['status' => 'error', 'message' => 'Resource tidak ditemukan.']);
}