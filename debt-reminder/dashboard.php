<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/AfricasTalkingClient.php';

require_login();
$pdo = Database::getConnection();

$errors = [];
$messages = [];

if (($_POST['action'] ?? '') === 'import_csv') {
    if (!validate_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request.';
    } else {
        if (!isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Please upload a valid CSV file.';
        } else {
            $tmpPath = $_FILES['csv']['tmp_name'];
            $handle = fopen($tmpPath, 'r');
            if ($handle === false) {
                $errors[] = 'Unable to open uploaded file.';
            } else {
                $rowIndex = 0;
                $inserted = 0;
                $updated = 0;
                $pdo->beginTransaction();
                try {
                    while (($row = fgetcsv($handle)) !== false) {
                        $rowIndex++;
                        if ($rowIndex === 1) {
                            // Skip header if it looks like one
                            $lower = array_map('strtolower', $row);
                            if (in_array('invoice_id', $lower, true)) {
                                continue;
                            }
                        }
                        // Expected columns: invoice_id,name,phone,amount,due_date,message
                        [$invoiceId, $name, $phone, $amount, $dueDate, $msg] = array_pad($row, 6, null);
                        $invoiceId = trim((string)$invoiceId);
                        $name = trim((string)$name);
                        $phone = trim((string)$phone);
                        $amount = (float)($amount ?? 0);
                        $dueDate = trim((string)($dueDate ?? ''));
                        $msg = trim((string)($msg ?? ''));
                        if ($invoiceId === '' || $name === '' || $phone === '' || $amount <= 0) {
                            continue; // skip invalid row
                        }

                        // Upsert by invoice_id
                        $exists = $pdo->prepare('SELECT id FROM debtors WHERE invoice_id = :inv');
                        $exists->execute([':inv' => $invoiceId]);
                        $found = $exists->fetchColumn();
                        if ($found) {
                            $stmt = $pdo->prepare('UPDATE debtors SET name=:n, phone=:p, amount=:a, due_date=:d, message=:m WHERE invoice_id=:inv');
                            $stmt->execute([
                                ':n' => $name,
                                ':p' => $phone,
                                ':a' => $amount,
                                ':d' => $dueDate,
                                ':m' => $msg,
                                ':inv' => $invoiceId,
                            ]);
                            $updated++;
                        } else {
                            $stmt = $pdo->prepare('INSERT INTO debtors (invoice_id, name, phone, amount, due_date, message, reminder_sent, created_at) VALUES (:inv, :n, :p, :a, :d, :m, 0, :t)');
                            $stmt->execute([
                                ':inv' => $invoiceId,
                                ':n' => $name,
                                ':p' => $phone,
                                ':a' => $amount,
                                ':d' => $dueDate,
                                ':m' => $msg,
                                ':t' => date('c'),
                            ]);
                            $inserted++;
                        }
                    }
                    fclose($handle);
                    $pdo->commit();
                    $messages[] = "Imported: $inserted, Updated: $updated";
                } catch (Throwable $e) {
                    if (is_resource($handle)) fclose($handle);
                    $pdo->rollBack();
                    $errors[] = 'Import failed: ' . $e->getMessage();
                }
            }
        }
    }
}

if (($_POST['action'] ?? '') === 'send_reminder') {
    if (!validate_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request.';
    } else {
        $debtorId = (int)($_POST['debtor_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM debtors WHERE id = :id');
        $stmt->execute([':id' => $debtorId]);
        $debtor = $stmt->fetch();
        if ($debtor && (int)$debtor['reminder_sent'] === 0) {
            $message = $debtor['message'] ?: ("Dear {$debtor['name']}, you have an outstanding balance of {$debtor['amount']} due on {$debtor['due_date']}. Kindly settle at your earliest convenience.");
            $client = new AfricasTalkingClient();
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
                }
                $pdo->commit();
                if ($status === 'sent') {
                    $messages[] = 'Reminder sent to ' . htmlspecialchars($debtor['name']);
                } else {
                    $errors[] = 'Failed to send reminder to ' . htmlspecialchars($debtor['name']);
                }
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Error recording reminder: ' . $e->getMessage();
            }
        }
    }
}

if (($_POST['action'] ?? '') === 'send_bulk') {
    if (!validate_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request.';
    } else {
        $client = new AfricasTalkingClient();
        $stmt = $pdo->query('SELECT * FROM debtors WHERE reminder_sent = 0 ORDER BY id ASC');
        $unsent = $stmt->fetchAll();
        $sentCount = 0; $failCount = 0;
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
                    $sentCount++;
                } else {
                    $failCount++;
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                $failCount++;
            }
        }
        $messages[] = "Bulk complete. Sent: $sentCount, Failed: $failCount";
    }
}

// Fetch data for UI
$total = (int)$pdo->query('SELECT COUNT(*) FROM debtors')->fetchColumn();
$unsentCount = (int)$pdo->query('SELECT COUNT(*) FROM debtors WHERE reminder_sent = 0')->fetchColumn();
$rows = $pdo->query('SELECT * FROM debtors ORDER BY created_at DESC')->fetchAll();
$csrf = csrf_token();
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Debt Reminder - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/styles.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Debt Reminder</a>
    <div class="d-flex align-items-center gap-3">
      <span class="text-muted small">Signed in as <?= htmlspecialchars($user['username'] ?? '') ?></span>
      <a class="btn btn-outline-secondary btn-sm" href="/logout.php">Logout</a>
    </div>
  </div>
</nav>

<main class="container py-4">
  <?php foreach ($messages as $m): ?>
    <div class="alert alert-success"><?= htmlspecialchars($m) ?></div>
  <?php endforeach; ?>
  <?php foreach ($errors as $m): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($m) ?></div>
  <?php endforeach; ?>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Import Debtors (CSV)</h5>
          <p class="text-muted small">Columns: invoice_id,name,phone,amount,due_date,message</p>
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="action" value="import_csv">
            <div class="mb-3">
              <input class="form-control" type="file" name="csv" accept=".csv" required>
            </div>
            <button class="btn btn-primary">Upload & Import</button>
          </form>
        </div>
      </div>
      <div class="card mt-3 shadow-sm">
        <div class="card-body">
          <h6 class="card-title">Bulk Reminders</h6>
          <p class="text-muted small mb-2">Unsent: <strong><?= $unsentCount ?></strong> / Total: <?= $total ?></p>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <button class="btn btn-success" name="action" value="send_bulk" <?= $unsentCount === 0 ? 'disabled' : '' ?>>Send All Unsent (SMS)</button>
          </form>
          <p class="text-muted small mt-2">WhatsApp is currently stubbed and logged only.</p>
        </div>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title mb-0">Debtors</h5>
            <form class="d-flex" method="get">
              <input class="form-control form-control-sm" name="q" placeholder="Search name or phone">
            </form>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Invoice</th>
                  <th>Name</th>
                  <th>Phone</th>
                  <th class="text-end">Amount</th>
                  <th>Due</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
              <?php if (empty($rows)): ?>
                <tr><td colspan="7" class="text-center text-muted">No data</td></tr>
              <?php else: ?>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td><?= htmlspecialchars($r['invoice_id']) ?></td>
                    <td><?= htmlspecialchars($r['name']) ?></td>
                    <td><?= htmlspecialchars($r['phone']) ?></td>
                    <td class="text-end"><?= number_format((float)$r['amount'], 2) ?></td>
                    <td><?= htmlspecialchars($r['due_date']) ?></td>
                    <td>
                      <?php if ((int)$r['reminder_sent'] === 1): ?>
                        <span class="badge text-bg-success">Sent</span>
                      <?php else: ?>
                        <span class="badge text-bg-secondary">Unsent</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end">
                      <form method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="debtor_id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-outline-primary" name="action" value="send_reminder" <?= (int)$r['reminder_sent'] === 1 ? 'disabled' : '' ?>>Send SMS</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>