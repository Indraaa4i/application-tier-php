<?php
declare(strict_types=1);

final class RealtimeNotifier
{
    public static function buildPayload(string $entity, string $event, int $id): string
    {
        return json_encode([
            'event'  => $event,
            'entity' => $entity,
            'id'     => $id,
            'ts'     => time(),
        ], JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    public static function notifyTcp(string $entity, string $event, int $id, string $host = '127.0.0.1', int $port = 8081): void
    {
        $payload = self::buildPayload($entity, $event, $id) . "\n";
        $socket = @fsockopen($host, $port, $errno, $errstr, 1.0);
        if ($socket !== false) {
            fwrite($socket, $payload);
            fclose($socket);
        }
    }
}