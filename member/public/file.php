<?php
// Opens an applicant's document, only for the General Secretary while the application is waiting for approval.
require __DIR__ . '/../app/bootstrap.php';
$m = require_member('general_secretary');
$a = waiting_for($m['role'], (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) ?? not_allowed();
$kind = $_GET['kind'] ?? '';
if (!in_array($kind, ['id_card', 'photo'], true)) not_allowed();
$path = STORAGE . '/' . $a[$kind];
if (!is_file($path)) throw new RuntimeException("File missing for application {$a['id']}");
$type = array_search(pathinfo($path, PATHINFO_EXTENSION), FILE_TYPES, true);
header("Content-Type: $type");
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($type === 'application/pdf' ? 'attachment' : 'inline') . '; filename="' . application_no($a) . "-$kind." . pathinfo($path, PATHINFO_EXTENSION) . '"');
readfile($path);
