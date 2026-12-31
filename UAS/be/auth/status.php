<?php
require_once __DIR__.'/../assets/awal.php';
echo json_encode(['status'=>'success','masuk'=>$ada && isset($_SESSION['pengguna_id']),
    'username'=>$_SESSION['username'] ?? '']);
