<?php
require_once __DIR__.'/../assets/cek-token.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') galatApi(405, 'Gunakan GET.');
echo json_encode(['status'=>'success','masuk'=>true,'username'=>$akunAktif['username']]);
