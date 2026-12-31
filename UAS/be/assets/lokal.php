<?php
// Hanya localhost. Jika PHP ada di container, izinkan satu gateway yang ditetapkan server.
// Port web Docker wajib dipublikasikan pada 127.0.0.1 saja.
function aksesLokal() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (in_array($ip, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)) return true;
    $gateway = getenv('UAS_DOCKER_GATEWAY');
    return $gateway && filter_var($gateway, FILTER_VALIDATE_IP) && $ip === $gateway;
}
