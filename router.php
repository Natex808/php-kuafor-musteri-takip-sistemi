<?php
// PHP'nin dahili sunucusu (php -S) .htaccess dosyalarını okumaz.
// Bu dosya data/ ve inc/ klasörlerini dışarıya kapatır (müşteri telefonları, admin şifresi görünmesin).
// Çalıştırma: php -S localhost:8080 router.php
$yol = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(data|inc)(/|$)#', $yol) || preg_match('#/\.ht#', $yol) || basename($yol) === 'router.php') {
    http_response_code(403);
    exit('Erişim engellendi.');
}
// admin/bolum_*.php dosyaları tek başına açılamaz (sadece panelin içinden)
if (preg_match('#^/admin/bolum_#', $yol)) {
    http_response_code(403);
    exit('Erişim engellendi.');
}
return false; // diğer her şeyi normal şekilde sun
