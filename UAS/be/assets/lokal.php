<?php
// Terima koneksi dari komputer server tanpa bergantung pada nama host atau port. Jika PHP ada di container, izinkan satu gateway yang ditetapkan server.
// Port web Docker wajib dipublikasikan pada 127.0.0.1 saja.
function aksesLokal() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return false;
    $alamat = inet_pton($ip);
    $server = $_SERVER['SERVER_ADDR'] ?? '';
    if (filter_var($server, FILTER_VALIDATE_IP) && $alamat === inet_pton($server)) return true;

    // IPv6, IPv4 dan IPv4 yang ditulis dalam format IPv6.
    if ($alamat === inet_pton('::1')) return true;
    if (str_starts_with($alamat, substr(inet_pton('::ffff:0.0.0.0'), 0, 12))) {
        $alamat = substr($alamat, 12);
    }
    if (strlen($alamat) === 4 && ord($alamat[0]) === 127) return true;
    $gateway = getenv('UAS_DOCKER_GATEWAY');
    return $gateway && filter_var($gateway, FILTER_VALIDATE_IP) && $ip === $gateway;
}
