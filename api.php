<?php
// Speichert die Packliste zentral auf dem Webspace in data/packliste.json
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$file = __DIR__ . '/data/packliste.json';
if (!is_dir(dirname($file))) mkdir(dirname($file), 0775, true);

$fp = fopen($file, 'c+');
if (!$fp) { http_response_code(500); echo '{"error":"Datei nicht beschreibbar"}'; exit; }
flock($fp, LOCK_EX);
$raw = stream_get_contents($fp);
$current = $raw ? json_decode($raw, true) : null;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  echo $raw ?: 'null';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $in = json_decode(file_get_contents('php://input'), true);
  if (!is_array($in) || !isset($in['state'])) { http_response_code(400); echo '{"error":"ungueltig"}'; }
  elseif ($current && ($current['version'] ?? 0) !== ($in['baseVersion'] ?? -1)) {
    http_response_code(409);           // jemand anderes hat inzwischen gespeichert
    echo $raw;
  } else {
    $next = $in['state'];
    $next['version'] = ($current['version'] ?? 0) + 1;
    $json = json_encode($next, JSON_UNESCAPED_UNICODE);
    ftruncate($fp, 0); rewind($fp); fwrite($fp, $json); fflush($fp);
    echo $json;
  }
} else {
  http_response_code(405);
}
flock($fp, LOCK_UN);
fclose($fp);
