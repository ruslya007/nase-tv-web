<?php
/* Naše TV – veřejná fronta výstrah a mimořádných zpráv: GET /api/fronta.php  (čte ji panel /panel/ jednou za minutu)
   Odpověď jde ven hned; obnova zdrojů běží až po ní, takže běžící panel zároveň udržuje čerstvé zprávy celé stanice. Bez cookies a bez záznamu návštěvníků. */
require __DIR__ . '/../lib/fronta.php';
$F = fr_vydej(); if (!$F || time() - $F['sestaveno'] > 900) { fr_obnov(); $F = fr_vydej() ?: $F; }
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=20'); header('X-Content-Type-Options: nosniff'); header('X-Robots-Tag: noindex');
echo json_encode($F ? ['ok' => true, 'now' => time()] + $F : ['ok' => false, 'now' => time(), 'error' => 'Fronta se připravuje.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request(); else { @ob_end_flush(); flush(); }
if ($F && time() - $F['sestaveno'] >= 60) fr_obnov();
channels_index_fast(); finish_and_rebuild(); vs_kick_if_due();
