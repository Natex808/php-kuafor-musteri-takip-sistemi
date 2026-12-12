<?php
// Ortak yardımcı fonksiyonlar: JSON okuma/yazma, oturum, güvenlik
session_start();
date_default_timezone_set('Europe/Istanbul');

define('VERI_KLASORU', __DIR__ . '/../data/');

// JSON dosyasını okuyup dizi olarak döndürür.
// Dosya hiç yoksa boş liste döner. Dosya VAR ama okunamıyor ya da JSON bozuksa
// işlem durdurulur: aksi hâlde boş liste üzerine yazılır ve mevcut veriler kaybolurdu.
function json_oku($dosya) {
    $yol = VERI_KLASORU . $dosya;
    if (!file_exists($yol)) {
        return [];
    }
    $icerik = @file_get_contents($yol);
    if ($icerik === false) {
        veri_hatasi("$dosya dosyası okunamadı.");
    }
    if (trim($icerik) === '') {
        return [];
    }
    $veri = json_decode($icerik, true);
    if (!is_array($veri)) {
        veri_hatasi("$dosya dosyasındaki JSON bozuk (" . json_last_error_msg() . "). Veriler korunması için hiçbir değişiklik yapılmadı.");
    }
    return $veri;
}

// Diziyi JSON dosyasına yazar. Önce geçici dosyaya yazıp sonra yerine taşır:
// yazma yarıda kesilirse eski dosya bozulmadan kalır.
function json_yaz($dosya, $veri) {
    $yol = VERI_KLASORU . $dosya;
    $json = json_encode($veri, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        veri_hatasi("$dosya için veri JSON'a çevrilemedi.");
    }
    $gecici = $yol . '.tmp';
    if (file_put_contents($gecici, $json, LOCK_EX) === false || !rename($gecici, $yol)) {
        veri_hatasi("$dosya dosyasına yazılamadı. Klasörün yazma iznini kontrol edin.");
    }
    return true;
}

// Veri dosyası sorununda işlemi durdurur ve anlaşılır bir hata gösterir
function veri_hatasi($mesaj) {
    http_response_code(500);
    if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['hata' => $mesaj], JSON_UNESCAPED_UNICODE));
    }
    exit('<!DOCTYPE html><meta charset="utf-8"><title>Veri hatası</title>'
       . '<div style="font-family:sans-serif;max-width:560px;margin:60px auto;padding:20px;border:1px solid #e0b4b4;background:#fdf3f3;border-radius:10px">'
       . '<h2 style="margin-top:0;color:#9b2c2c">Veri dosyası hatası</h2><p>' . htmlspecialchars($mesaj) . '</p>'
       . '<p style="color:#666">data/ klasöründeki dosyayı kontrol edin.</p></div>');
}

// HTML çıktısında güvenli yazdırma (XSS önlemi)
function e($metin) {
    return htmlspecialchars((string)$metin, ENT_QUOTES, 'UTF-8');
}

// Benzersiz kısa id üretir
function yeni_id() {
    return bin2hex(random_bytes(6));
}

// --- CSRF koruması (formların başka siteden gönderilmesini engeller) ---
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_kontrol() {
    $gelen = $_POST['csrf'] ?? '';
    if (!hash_equals(csrf_token(), $gelen)) {
        http_response_code(400);
        exit('Geçersiz istek.');
    }
}

// --- Admin oturumu ---
function admin_mi() {
    return !empty($_SESSION['admin']);
}

function admin_zorunlu() {
    if (!admin_mi()) {
        header('Location: giris.php');
        exit;
    }
}

// --- Randevu saat hesaplamaları ---

// "09:30" -> 570 (dakika)
function dakikaya_cevir($saat) {
    [$s, $d] = explode(':', $saat);
    return (int)$s * 60 + (int)$d;
}

// 570 -> "09:30"
function saate_cevir($dakika) {
    return sprintf('%02d:%02d', intdiv($dakika, 60), $dakika % 60);
}

function hizmet_bul($id) {
    foreach (json_oku('hizmetler.json') as $h) {
        if ($h['id'] === $id) {
            return $h;
        }
    }
    return null;
}

// Birden fazla hizmet seçimi: id listesinden geçerli hizmetleri döndürür (sıra hizmet listesindeki gibi)
function hizmetleri_bul($idler) {
    $idler = array_filter(array_map('strval', (array)$idler));
    return array_values(array_filter(json_oku('hizmetler.json'), fn($h) => in_array($h['id'], $idler, true)));
}

// Seçilen hizmetlerin toplam süresi, fiyatı ve birleşik adı
function hizmet_toplami($secilenler) {
    return [
        'sure' => array_sum(array_column($secilenler, 'sure')),
        'fiyat' => array_sum(array_column($secilenler, 'fiyat')),
        'ad' => implode(' + ', array_column($secilenler, 'ad')),
        'idler' => array_column($secilenler, 'id'),
    ];
}

// Müşterinin randevu alabileceği günler: bugünden başlayarak en yakın N açık gün
// (Pazar gibi kapalı günler sayılmaz, N ayarlar.json içindeki "randevu_gun_sayisi")
function izinli_gunler() {
    $ayar = json_oku('ayarlar.json');
    $adet = (int)($ayar['randevu_gun_sayisi'] ?? 3);
    $gunler = [];
    $t = strtotime(date('Y-m-d'));
    // Dükkân bugün için kapandıysa (son randevu saati geçtiyse) saymaya yarından başla
    if (dakikaya_cevir(date('H:i')) >= dakikaya_cevir($ayar['kapanis']) - (int)$ayar['slot_dakika']) {
        $t = strtotime('+1 day', $t);
    }
    while (count($gunler) < $adet) {
        if (!in_array((int)date('w', $t), $ayar['kapali_gunler'])) {
            $gunler[] = date('Y-m-d', $t);
        }
        $t = strtotime('+1 day', $t);
    }
    return $gunler;
}

// Verilen tarih ve hizmet süresi için alınabilecek başlangıç saatlerini döndürür
// $herGun = true: admin tarafı için 3 gün sınırını uygulama
function bos_saatler($tarih, $sure, $herGun = false) {
    $ayar = json_oku('ayarlar.json');
    if (!$herGun && !in_array($tarih, izinli_gunler(), true)) {
        return []; // en yakın 3 günün dışındaki tarihler için randevu yok
    }
    $adim = (int)$ayar['slot_dakika'];
    $acilis = dakikaya_cevir($ayar['acilis']);
    $kapanis = dakikaya_cevir($ayar['kapanis']);

    $gun = (int)date('w', strtotime($tarih));
    if (in_array($gun, $ayar['kapali_gunler'])) {
        return [];
    }
    if ($tarih < date('Y-m-d')) {
        return [];
    }

    // O günkü iptal edilmemiş randevuların kapladığı aralıklar
    $dolu = [];
    foreach (json_oku('randevular.json') as $r) {
        if ($r['tarih'] === $tarih && $r['durum'] !== 'iptal') {
            $bas = dakikaya_cevir($r['saat']);
            $dolu[] = [$bas, $bas + (int)$r['sure']];
        }
    }

    // Bugünse geçmiş saatler alınamaz
    $simdi = ($tarih === date('Y-m-d')) ? dakikaya_cevir(date('H:i')) : -1;

    $sonuc = [];
    for ($t = $acilis; $t + $sure <= $kapanis; $t += $adim) {
        if ($t <= $simdi) {
            continue;
        }
        $cakisma = false;
        foreach ($dolu as [$db, $ds]) {
            if ($t < $ds && $t + $sure > $db) { // aralıklar çakışıyor mu?
                $cakisma = true;
                break;
            }
        }
        if (!$cakisma) {
            $sonuc[] = saate_cevir($t);
        }
    }
    return $sonuc;
}

// Admin "Saatler" sayfası için: günün tüm saatlerini durumlarıyla döndürür
// durum: bos | online (müşteri randevusu) | elle (admin kapattı) | gecmis | kapali
function gun_slotlari($tarih) {
    $ayar = json_oku('ayarlar.json');
    $adim = (int)$ayar['slot_dakika'];
    $acilis = dakikaya_cevir($ayar['acilis']);
    $kapanis = dakikaya_cevir($ayar['kapanis']);
    $kapaliGun = in_array((int)date('w', strtotime($tarih)), $ayar['kapali_gunler']);
    $simdi = ($tarih === date('Y-m-d')) ? dakikaya_cevir(date('H:i')) : ($tarih < date('Y-m-d') ? PHP_INT_MAX : -1);

    $gunun = array_filter(json_oku('randevular.json'),
        fn($r) => $r['tarih'] === $tarih && $r['durum'] !== 'iptal');

    $slotlar = [];
    for ($t = $acilis; $t < $kapanis; $t += $adim) {
        $slot = ['saat' => saate_cevir($t), 'durum' => 'bos', 'kayit' => null];
        foreach ($gunun as $r) {
            $bas = dakikaya_cevir($r['saat']);
            if ($t >= $bas && $t < $bas + (int)$r['sure']) {
                $slot['durum'] = (($r['tur'] ?? '') === 'elle') ? 'elle' : 'online';
                $slot['kayit'] = $r;
                break;
            }
        }
        if ($slot['durum'] === 'bos') {
            if ($kapaliGun) $slot['durum'] = 'kapali';
            elseif ($t <= $simdi) $slot['durum'] = 'gecmis';
        }
        $slotlar[] = $slot;
    }
    return $slotlar;
}

function durum_etiketi($durum) {
    $etiketler = ['bekliyor' => 'Bekliyor', 'onaylandi' => 'Onaylandı', 'iptal' => 'İptal'];
    return $etiketler[$durum] ?? $durum;
}
