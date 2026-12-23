<?php
declare(strict_types=1);

final class AnggotaController
{
    public function __construct(private readonly AnggotaModel $model) {}

    public function index(string $keyword = ''): void
    {
        Response::json(200, ['status' => 'ok', 'data' => $this->model->findAll($keyword)]);
    }

    public function store(array $input): void
    {
        foreach (['no_anggota', 'email', 'nama', 'password'] as $field) {
            if (empty($input[$field])) {
                Response::json(422, ['status' => 'error', 'message' => "Field {$field} wajib diisi."]);
            }
        }

        $id = $this->model->create($input);
        RealtimeNotifier::notifyTcp('anggota', 'create', $id);
        Response::json(201, ['status' => 'ok', 'id' => $id]);
    }

    public function update(int $id, array $input): void
    {
        if ($id <= 0) {
            Response::json(400, ['status' => 'error', 'message' => 'ID anggota tidak valid.']);
        }
        $ok = $this->model->update($id, $input);
        RealtimeNotifier::notifyTcp('anggota', 'update', $id);
        Response::json(200, ['status' => 'ok', 'updated' => $ok]);
    }

    public function destroy(int $id): void
    {
        if ($id <= 0) {
            Response::json(400, ['status' => 'error', 'message' => 'ID anggota tidak valid.']);
        }
        $ok = $this->model->delete($id);
        RealtimeNotifier::notifyTcp('anggota', 'delete', $id);
        Response::json(200, ['status' => 'ok', 'deleted' => $ok]);
    }
}