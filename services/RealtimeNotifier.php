<?php
class RealtimeNotifier
{
    private const ENDPOINT = 'http://127.0.0.1:8081/broadcast?channel=/koleksi';

    public function broadcast(string $event, array $data, ?string $senderId = null): void
    {
        $payload = json_encode([
            'event'     => $event,
            'sender_id' => $senderId ?: 'php-application-tier',
            'timestamp' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format(DATE_ATOM),
            'data'      => $data,
        ], JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            return;
        }

        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json; charset=utf-8\r\nContent-Length: " . strlen($payload) . "\r\n",
                'content'       => $payload,
                'timeout'       => 0.75,
                'ignore_errors' => true,
            ],
        ]);

        $res = @file_get_contents(self::ENDPOINT, false, $context);
        if ($res === false) {
            error_log("[RealtimeNotifier] Server WebSocket tidak terjangkau untuk event $event");
        }
    }
}
