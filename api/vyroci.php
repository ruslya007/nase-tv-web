<?php
/* Naše TV – V tento den: které události se dnes nemají ukázat, protože je kontrola nepotvrdila (?d=MM-DD) */
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex'); header('Cache-Control: public, max-age=1800');
require __DIR__ . '/../lib/vyroci_db.php';
$d = (string)($_GET['d'] ?? ''); if (!preg_match('/^(0[1-9]|1[0-2])-([0-2]\d|3[01])$/', $d)) { http_response_code(400); echo '{"ok":false}'; exit; }
$j = vy_stav($d); echo json_encode(['ok' => true, 'overeno' => $j && isset($j['ano']) ? date('Y-m-d', (int)$j['kdy']) : null, 'skryt' => vy_skryt($d)], JSON_UNESCAPED_UNICODE);
