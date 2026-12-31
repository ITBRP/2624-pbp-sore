// Otomatis membentuk URL lengkap API dari halaman yang sedang dibuka.
// Contoh hasil XAMPP: http://localhost/2624-pbp-sore/UAS/be/
var base_url = new URL('be/', window.location.href).href;
