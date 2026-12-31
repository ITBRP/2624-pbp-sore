<?php
require_once __DIR__.'/../assets/cek-token.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') galatApi(405, 'Gunakan GET.');
$api = [];
foreach (glob(__DIR__.'/../*/*/baca.php') ?: [] as $file) {
    if (is_file($file)) $api[] = basename(dirname($file, 2)).'/'.basename(dirname($file));
}
echo json_encode(['status'=>'success','api'=>$api]);
