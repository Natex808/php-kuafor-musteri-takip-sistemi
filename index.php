<?php
// ÖZELLİK 1: Müşteri randevu alma sayfası
require __DIR__ . '/inc/fonksiyonlar.php';

$ayar = json_oku('ayarlar.json');
$hizmetler = json_oku('hizmetler.json');
$hatalar = [];
$basarili = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();

    $ad = trim($_POST['ad'] ?? '');
    $telefon = preg_replace('/\D/', '', $_POST['telefon'] ?? '');
    // Birden fazla hizmet seçilebilir (örn. Saç Kesimi + Saç Boyama): süre ve fiyat toplanır
    $secilenler = hizmetleri_bul($_POST['hizmet'] ?? []);
    $toplam = hizmet_toplami($secilenler);
    $tarih = $_POST['tarih'] ?? '';
    $saat = $_POST['saat'] ?? '';

    if (mb_strlen($ad) < 3) $hatalar[] = 'Ad soyad en az 3 karakter olmalı.';
    elseif (mb_strlen($ad) > 60) $hatalar[] = 'Ad soyad en fazla 60 karakter olabilir.';
    if (!preg_match('/^0?5\d{9}$/', $telefon)) $hatalar[] = 'Telefon numarası 05 ile başlayan 11 haneli bir cep numarası olmalı (örn. 0555 123 45 67).';
    if (!$secilenler) $hatalar[] = 'Lütfen en az bir hizmet seçin.';
    elseif (count(array_filter($secilenler, fn($h) => empty($h['ek']))) > 1) $hatalar[] = 'Saç Boyama dışındaki hizmetlerden yalnızca birini seçebilirsiniz.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih)) $hatalar[] = 'Lütfen bir gün seçin.';
    elseif (!in_array($tarih, izinli_gunler(), true)) $hatalar[] = 'Randevu yalnızca en yakın ' . count(izinli_gunler()) . ' gün için alınabilir.';
    if ($saat === '') $hatalar[] = 'Lütfen boş saatlerden birini seçin.';

    // Saat hâlâ boş mu? (iki kişi aynı anda aynı saati seçmiş olabilir)
    if (!$hatalar && !in_array($saat, bos_saatler($tarih, $toplam['sure']), true)) {
        $hatalar[] = 'Seçtiğiniz saat artık dolu. Lütfen başka bir saat seçin.';
    }

    if (!$hatalar) {
        $randevular = json_oku('randevular.json');
        $basarili = [
            'id' => yeni_id(),
            'ad' => $ad,
            'telefon' => $telefon,
            'hizmet_id' => implode(',', $toplam['idler']),
            'hizmet_ad' => $toplam['ad'],
            'fiyat' => $toplam['fiyat'],
            'sure' => $toplam['sure'],
            'tarih' => $tarih,
            'saat' => $saat,
            'durum' => 'bekliyor',
            'olusturma' => date('Y-m-d H:i'),
        ];
        $randevular[] = $basarili;
        json_yaz('randevular.json', $randevular);
        // Onay ekranına yönlendir: sayfa yenilenirse form tekrar gönderilmez
        $_SESSION['son_randevu'] = $basarili;
        header('Location: index.php?tamam=1');
        exit;
    }
}

// Yönlendirme sonrası onay ekranı (bilgi bir kez gösterilir)
if (isset($_GET['tamam']) && !empty($_SESSION['son_randevu'])) {
    $basarili = $_SESSION['son_randevu'];
    unset($_SESSION['son_randevu']);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($ayar['isletme_adi']) ?> · Online Randevu</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="ust" id="ustMenu">
    <div class="kapsayici">
        <a href="index.php" class="logo" lang="en"><?= e($ayar['isletme_adi']) ?></a>
        <nav>
            <a href="index.php#fiyatlar" class="ust-link">Fiyatlar</a>
            <a href="index.php#ekip" class="ust-link">Ekip</a>
            <a href="index.php#iletisim" class="ust-link">İletişim</a>
            <a href="index.php#randevu" class="ust-link koyu">Randevu Al</a>
        </nav>
    </div>
</header>

<?php if ($basarili): ?>
<section class="onay-bolum">
    <div class="kapsayici onay">
        <div class="tik">✓</div>
        <h1>Randevunuz alındı</h1>
        <p class="ozet-satir"><strong><?= e($basarili['hizmet_ad']) ?></strong></p>
        <p class="ozet-satir soluk"><?= (int)$basarili['sure'] ?> dk · <?= number_format($basarili['fiyat'], 0, ',', '.') ?> TL</p>
        <p class="ozet-satir"><?= e(date('d.m.Y', strtotime($basarili['tarih']))) ?> · saat <?= e($basarili['saat']) ?></p>
        <p class="soluk">Randevunuz kuaför onayından sonra kesinleşecek. Değişiklik için bizi arayabilirsiniz.</p>
        <a href="index.php" class="buton">Ana sayfaya dön</a>
    </div>
</section>
<?php else: ?>

<section class="hero">
    <div class="kapsayici">
        <p class="ust-baslik"><span lang="en"><?= e($ayar['isletme_adi']) ?></span> · <?= e($ayar['adres']) ?></p>
        <h1><?= e($ayar['slogan']) ?></h1>
        <p class="hero-alt"><?= e($ayar['alt_slogan']) ?></p>
        <div class="hero-butonlar">
            <a href="#randevu" class="buton">Randevu Al</a>
            <a href="#fiyatlar" class="buton cerceve">Fiyatları Gör</a>
        </div>
    </div>
</section>

<section class="bolum" id="fiyatlar">
    <div class="kapsayici">
        <div class="bolum-ust">
            <p class="ust-baslik">Hizmetlerimiz</p>
            <h2 class="bolum-baslik">Fiyat Listemiz</h2>
            <p>Tüm hizmetler için online randevu alabilirsiniz.</p>
        </div>
        <?php if (!$hizmetler): ?><p class="soluk" style="text-align:center">Henüz hizmet eklenmedi.</p><?php endif; ?>
        <div class="fiyat-grid">
            <?php foreach ($hizmetler as $h): ?>
                <div class="fiyat-kart">
                    <h3><?= e($h['ad']) ?></h3>
                    <span class="sure"><?= (int)$h['sure'] ?> dakika</span>
                    <p class="tutar"><?= number_format($h['fiyat'], 0, ',', '.') ?><small>TL</small></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="bolum koyu" id="ekip">
    <div class="kapsayici">
        <div class="bolum-ust">
            <p class="ust-baslik">Ustalarımız</p>
            <h2 class="bolum-baslik">Ekip</h2>
        </div>
        <div class="ekip">
            <?php foreach (json_oku('ekip.json') as $k): ?>
                <div class="ekip-kart">
                    <div class="avatar"><?= e(mb_substr($k['ad'], 0, 1)) ?></div>
                    <h3><?= e($k['ad']) ?></h3>
                    <p class="unvan"><?= e($k['unvan']) ?></p>
                    <p class="soluk"><?= e($k['aciklama']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="bolum" id="randevu">
    <div class="kapsayici form-kap">
        <div class="bolum-ust">
            <p class="ust-baslik">Sıra beklemeden</p>
            <h2 class="bolum-baslik">Online Randevu</h2>
            <p>Çalışma saatlerimiz <?= e($ayar['acilis']) ?>–<?= e($ayar['kapanis']) ?>, Pazar kapalı.</p>
        </div>

        <?php if ($hatalar): ?>
            <div class="uyari hata" id="hataKutusu">
                <?php foreach ($hatalar as $h): ?><div><?= e($h) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="index.php#randevu" class="kart" id="randevuFormu">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <h2>1. Hizmet seçin <small class="soluk h2-not">bir hizmet seçin, Saç Boyama'yı yanına ekleyebilirsiniz</small></h2>
            <div class="hizmetler">
                <?php foreach ($hizmetler as $h): ?>
                    <label class="hizmet">
                        <input type="checkbox" name="hizmet[]" value="<?= e($h['id']) ?>"
                               data-sure="<?= (int)$h['sure'] ?>" data-fiyat="<?= (int)$h['fiyat'] ?>" data-ek="<?= !empty($h['ek']) ? 1 : 0 ?>"
                            <?= in_array($h['id'], (array)($_POST['hizmet'] ?? []), true) ? 'checked' : '' ?>>
                        <span class="hizmet-ic">
                            <span class="hizmet-ad"><?= e($h['ad']) ?></span>
                            <?php if (!empty($h['ek'])): ?><span class="ek-etiket">+ eklenebilir</span><?php endif; ?>
                            <span class="soluk"><?= (int)$h['sure'] ?> dk</span>
                            <span class="fiyat"><?= number_format($h['fiyat'], 0, ',', '.') ?> TL</span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="toplam" id="toplam" hidden>
                <span id="toplamAd"></span>
                <span><strong id="toplamSure">0</strong> dk · <strong id="toplamFiyat">0</strong> TL</span>
            </div>

            <h2>2. Gün ve saat</h2>
            <p class="soluk gun-not">Randevular en yakın <?= count(izinli_gunler()) ?> gün için alınabilir.</p>
            <div class="gunler">
                <?php
                $gunAdlari = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
                $aylar = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
                foreach (izinli_gunler() as $g):
                    $ts = strtotime($g);
                    $etiket = $g === date('Y-m-d') ? 'Bugün' : ($g === date('Y-m-d', strtotime('+1 day')) ? 'Yarın' : $gunAdlari[(int)date('w', $ts)]); ?>
                    <label class="gun">
                        <input type="radio" name="tarih" value="<?= $g ?>" <?= (($_POST['tarih'] ?? '') === $g) ? 'checked' : '' ?>>
                        <span class="gun-ic">
                            <span class="gun-ad"><?= $etiket ?></span>
                            <strong><?= date('j', $ts) ?></strong>
                            <span class="soluk"><?= $aylar[(int)date('n', $ts)] ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="saat" id="saat">
            <div id="saatler" class="saatler"><p class="soluk">Önce hizmet ve gün seçin.</p></div>

            <h2>3. İletişim bilgileri</h2>
            <div class="iki-kolon">
                <label>Ad soyad
                    <input type="text" name="ad" id="ad" value="<?= e($_POST['ad'] ?? '') ?>" required>
                </label>
                <label>Telefon
                    <input type="tel" name="telefon" id="telefon" placeholder="05xx xxx xx xx"
                           value="<?= e($_POST['telefon'] ?? '') ?>" required>
                </label>
            </div>
            <label class="onay-kutusu">
                <input type="checkbox" id="hatirla" checked> Bilgilerimi bu tarayıcıda hatırla
            </label>

            <button type="submit" class="buton tam">Randevuyu Onayla</button>
        </form>
    </div>
</section>
<?php endif; ?>

<footer class="alt" id="iletisim">
    <div class="kapsayici">
        <div class="iletisim">
            <span class="tel"><?= e($ayar['telefon']) ?></span>
            <span class="adres"><?= e($ayar['adres']) ?></span>
            <span class="saat-bilgi">Pzt–Cts <?= e($ayar['acilis']) ?>–<?= e($ayar['kapanis']) ?> | Pazar kapalı</span>
        </div>
        <div class="alt-son">
            <span>© <?= date('Y') ?> <?= e($ayar['isletme_adi']) ?></span>
            <a href="admin/giris.php" class="gizli-giris" title="Yönetici girişi">Yönetim</a>
        </div>
    </div>
</footer>

<script src="assets/app.js"></script>
</body>
</html>
