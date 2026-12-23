<?php
class Controller
{
    public function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function envelope(string $status, string $message, $data = null, int $httpCode = 200): void
    {
        $payload = [
            'status'  => $status,
            'message' => $message,
            'data'    => $data,
        ];
        if ($status === 'error') {
            $payload['pesan'] = $message;
        }
        $this->json($payload, $httpCode);
    }

    protected function body(): array
    {
        $data = json_decode(file_get_contents('php://input'), true);
        return is_array($data) ? $data : [];
    }

    protected function clientId(): ?string
    {
        $header = $_SERVER['HTTP_X_CLIENT_ID'] ?? null;
        return is_string($header) && trim($header) !== '' ? trim($header) : null;
    }
}
