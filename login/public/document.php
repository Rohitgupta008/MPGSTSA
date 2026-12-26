<?php
// Opens a seniority list or minutes, for logged-in members only.
require __DIR__ . '/../app/bootstrap.php';
require_member();
$d = document_by_id((int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) ?? not_allowed();
$path = STORAGE . '/' . $d['file'];
if (!is_file($path)) throw new RuntimeException("File missing for document {$d['id']}");
header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($path));
header("Content-Disposition: inline; filename=\"{$d['kind']}-{$d['dated']}.pdf\"");
readfile($path);
