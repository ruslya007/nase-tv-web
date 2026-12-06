<?php
/* Naše TV – API ročního kalendáře témat (jen přihlášené studio). */
header('X-Robots-Tag: noindex'); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
require __DIR__ . '/../lib/sezony.php';
function out($a) { echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
session_start(); $ok = !empty($_SESSION['ntv_ok']); session_write_close();
if (!$ok) out(['ok' => false, 'error' => 'Jen pro studio.']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_SERVER['HTTP_X_NTV'] ?? '') !== '1') out(['ok' => false, 'error' => 'Neplatný požadavek.']);
$body = $_SERVER['REQUEST_METHOD'] === 'POST' ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : [];
$a = (string)($_GET['a'] ?? '');
$now = function () { return array_map(function ($x) { return $x[0]; }, sz_active()); };
if ($a === 'nacti') out(['ok' => true, 'sezony' => sz_load(), 'nyni' => $now()]);
if ($a === 'uloz') { [$o, $e] = sz_save(is_array($body['sezony'] ?? null) ? $body['sezony'] : []); out($o ? ['ok' => true, 'sezony' => sz_load(), 'nyni' => $now()] : ['ok' => false, 'error' => $e]); }
if ($a === 'vychozi') { @unlink(sz_file()); out(['ok' => true, 'sezony' => sz_load(), 'nyni' => $now()]); }
out(['ok' => false, 'error' => 'Neznámá akce.']);
