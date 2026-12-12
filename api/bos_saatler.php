<?php
// Seçilen tarih ve hizmet için boş saatleri JSON olarak döndürür (JavaScript fetch ile çağrılır)
require __DIR__ . '/../inc/fonksiyonlar.php';

header('Content-Type: application/json; charset=utf-8');

$tarih = $_GET['tarih'] ?? '';
// Birden fazla hizmet virgülle gelir: ?hizmet=h1,h4
$secilenler = hizmetleri_bul(explode(',', $_GET['hizmet'] ?? ''));

$anaSayisi = count(array_filter($secilenler, fn($h) => empty($h['ek'])));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih) || !$secilenler || $anaSayisi > 1) {
    echo json_encode(['saatler' => []]);
    exit;
}

echo json_encode(['saatler' => bos_saatler($tarih, hizmet_toplami($secilenler)['sure'])]);
