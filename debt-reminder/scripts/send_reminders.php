#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/AfricasTalkingClient.php';

$pdo = Database::getConnection();
$client = new AfricasTalkingClient();

$stmt = $pdo->query('SELECT * FROM debtors WHERE reminder_sent = 0 ORDER BY id ASC');
$unsent = $stmt->fetchAll();

$sent = 0; $failed = 0;
foreach ($unsent as $debtor) {
    $message = $debtor['message'] ?: ("Dear {$debtor['name']}, you have an outstanding balance of {$debtor['amount']} due on {$debtor['due_date']}. Kindly settle at your earliest convenience.");
    $resp = $client->sendSms([$debtor['phone']], $message);
    $status = $resp['ok'] ? 'sent' : 'failed';
    $providerId = $resp['response']['SMSMessageData']['Recipients'][0]['messageId'] ?? null;
    $errorText = $resp['ok'] ? null : json_encode($resp['response'] ?? $resp['raw'] ?? $resp);

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare('INSERT INTO reminders (debtor_id, channel, message, status, provider_message_id, error, sent_at) VALUES (:d, :c, :m, :s, :pid, :e, :t)');
        $ins->execute([
            ':d' => $debtor['id'],
            ':c' => 'sms',
            ':m' => $message,
            ':s' => $status,
            ':pid' => $providerId,
            ':e' => $errorText,
            ':t' => date('c'),
        ]);
        if ($status === 'sent') {
            $up = $pdo->prepare('UPDATE debtors SET reminder_sent = 1, last_reminder_at = :t WHERE id = :id');
            $up->execute([':t' => date('c'), ':id' => $debtor['id']]);
            $sent++;
        } else {
            $failed++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        $failed++;
    }
}

fwrite(STDOUT, "Done. Sent: $sent, Failed: $failed\n");