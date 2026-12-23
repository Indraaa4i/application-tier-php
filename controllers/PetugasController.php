<?php
declare(strict_types=1);

final class PetugasController
{
    public function __construct(private readonly PetugasModel $model) {}

    public function index(string $keyword = ''): void
    {
        Response::json(200, ['status' => 'ok', 'data' => $this->model->findAll($keyword)]);
    }

    public function store(array $input): void
    {
        foreach (['nama', 'username', 'password'] as $field) {
            if (empty($input[$field])) {
                Response::json(422, ['status' => 'error', 'message' => "Field {$field} wajib diisi."]);
            }
        }

        $id = $this->model->create($input);
        RealtimeNotifier::notifyTcp('petugas', 'create', $id);
        Response::json(201, ['status' => 'ok', 'id' => $id]);
    }

    public function update(int $id, array $input): void
    {
        if ($id <= 0) {
            Response::json(400, ['status' => 'error', 'message' => 'ID petugas tidak valid.']);
        }
        $ok = $this->model->update($id, $input);
        RealtimeNotifier::notifyTcp('petugas', 'update', $id);
        Response::json(200, ['status' => 'ok', 'updated' => $ok]);
    }

    public function destroy(int $id): void
    {
        if ($id <= 0) {
            Response::json(400, ['status' => 'error', 'message' => 'ID petugas tidak valid.']);
        }
        $ok = $this->model->delete($id);
        RealtimeNotifier::notifyTcp('petugas', 'delete', $id);
        Response::json(200, ['status' => 'ok', 'deleted' => $ok]);
    }
}