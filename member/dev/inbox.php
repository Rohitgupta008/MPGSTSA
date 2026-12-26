<?php
// Local testing only: shows the emails the member area would have sent.
if (getenv('APP_ENV') !== 'local') { http_response_code(404); exit; }
header('Cache-Control: no-store');
$files = glob(__DIR__ . '/outbox/*.txt') ?: [];
rsort($files);
?><!DOCTYPE html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Test inbox</title>
<link rel="stylesheet" href="/style.css"><main class="card wide"><h1>Test inbox</h1>
<p>Emails stay on this computer. Newest first. <a href="/test-inbox">Refresh</a> · <a href="/login.php">Login page</a></p>
<?php foreach (array_slice($files, 0, 10) as $f): ?><pre><?= htmlspecialchars(file_get_contents($f)) ?></pre><?php endforeach ?>
<?php if (!$files): ?><p>No emails yet.</p><?php endif ?></main></html>
