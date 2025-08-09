<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class AfricasTalkingClient
{
    private string $username;
    private string $apiKey;
    private ?string $senderId;

    public function __construct(?string $username = null, ?string $apiKey = null, ?string $senderId = null)
    {
        $this->username = $username ?? (env('AT_USERNAME') ?? '');
        $this->apiKey = $apiKey ?? (env('AT_API_KEY') ?? '');
        $this->senderId = $senderId ?? env('AT_SENDER_ID');
    }

    public function sendSms(array $recipients, string $message): array
    {
        $url = 'https://api.africastalking.com/version1/messaging';
        $to = implode(',', $recipients);

        $postData = http_build_query(array_filter([
            'username' => $this->username,
            'to' => $to,
            'message' => $message,
            'from' => $this->senderId,
        ], fn($v) => $v !== null && $v !== ''));

        $headers = [
            'apiKey: ' . $this->apiKey,
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
        ];

        $responseBody = null;
        $statusCode = 0;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $responseBody = curl_exec($ch);
            $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($responseBody === false) {
                $err = curl_error($ch);
                curl_close($ch);
                return ['ok' => false, 'error' => $err];
            }
            curl_close($ch);
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers),
                    'content' => $postData,
                    'ignore_errors' => true,
                ],
            ]);
            $responseBody = file_get_contents($url, false, $context);
            $statusCode = 0;
            if (isset($http_response_header) && is_array($http_response_header)) {
                foreach ($http_response_header as $h) {
                    if (preg_match('#HTTP/\S+\s+(\d{3})#', $h, $m)) {
                        $statusCode = (int)$m[1];
                        break;
                    }
                }
            }
        }

        $json = json_decode($responseBody ?? '', true);
        if ($statusCode >= 200 && $statusCode < 300) {
            return ['ok' => true, 'response' => $json];
        }
        return ['ok' => false, 'status' => $statusCode, 'response' => $json, 'raw' => $responseBody];
    }

    public function sendWhatsApp(array $recipients, string $message): array
    {
        // Stub: log to file for now
        $logFile = $GLOBALS['APP_LOGS_PATH'] . '/whatsapp.log';
        $entry = date('c') . ' WhatsApp stub => to=' . implode(',', $recipients) . ' message=' . str_replace(["\r", "\n"], [' ', ' '], $message) . "\n";
        file_put_contents($logFile, $entry, FILE_APPEND);
        return ['ok' => true, 'stub' => true];
    }
}