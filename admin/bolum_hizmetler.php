<?php
// SEKME (ÖZELLİK 3): Hizmet ve fiyat yönetimi — ekle, güncelle, sil
if (!defined('PANEL')) exit;

$mesaj = $flash['hizmetler']['mesaj'] ?? '';
$hata = $flash['hizmetler']['hata'] ?? '';

if ($aktifBolum === 'hizmetler' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $hizmetler = json_oku('hizmetler.json');
    $islem = $_POST['islem'] ?? '';

    $ad = trim($_POST['ad'] ?? '');
    $sureHam = trim($_POST['sure'] ?? '');
    $fiyatHam = trim($_POST['fiyat'] ?? '');
    $ek = !empty($_POST['ek']); // diğer hizmetlerle birlikte seçilebilir mi (örn. Saç Boyama)
    $adim = (int)$ayar['slot_dakika'];
    $id = $_POST['id'] ?? '';

    // PHP tarafında alan kontrolleri (HTML kontrolleri atlatılsa bile çalışır)
    if (in_array($islem, ['ekle', 'guncelle'], true)) {
        if ($ad === '') $hata = 'Hizmet adı boş bırakılamaz.';
        elseif (mb_strlen($ad) > 40) $hata = 'Hizmet adı en fazla 40 karakter olabilir.';
        elseif (!ctype_digit($sureHam)) $hata = 'Süre yalnızca rakamlardan oluşan bir sayı olmalı (dakika).';
        elseif ((int)$sureHam < $adim || (int)$sureHam % $adim !== 0 || (int)$sureHam > 480) $hata = "Süre $adim dakikanın katı ve en fazla 480 dakika olmalı (örn. 30, 60, 90).";
        elseif (!ctype_digit($fiyatHam)) $hata = 'Fiyat negatif olamaz ve yalnızca rakamlardan oluşmalı (örn. 300).';
        elseif ((int)$fiyatHam <= 0 || (int)$fiyatHam > 100000) $hata = 'Fiyat 1 ile 100.000 TL arasında olmalı.';
    } elseif ($islem !== 'sil') {
        $hata = 'Geçersiz işlem.';
    }
    $sure = (int)$sureHam;
    $fiyat = (int)$fiyatHam;

    if (!$hata) {
        $degisti = false;
        if ($islem === 'ekle') {
            $hizmetler[] = ['id' => yeni_id(), 'ad' => $ad, 'sure' => $sure, 'fiyat' => $fiyat, 'ek' => $ek];
            $mesaj = "“{$ad}” eklendi.";
            $degisti = true;
        } else {
            foreach ($hizmetler as $i => $h) {
                if ($h['id'] !== $id) continue;   // kayıt sıraya göre değil, değişmeyen id ile bulunur
                if ($islem === 'guncelle') {
                    $hizmetler[$i] = ['id' => $h['id'], 'ad' => $ad, 'sure' => $sure, 'fiyat' => $fiyat, 'ek' => $ek];
                    $mesaj = "“{$ad}” güncellendi.";
                } else {
                    $mesaj = "“{$h['ad']}” silindi.";
                    unset($hizmetler[$i]);
                }
                $degisti = true;
                break;
            }
            if (!$degisti) {
                $hata = 'Hizmet bulunamadı (silinmiş olabilir). Hiçbir değişiklik yapılmadı.';
            }
        }
        if ($degisti) {
            json_yaz('hizmetler.json', array_values($hizmetler));
        }
    }
}

$hizmetler = json_oku('hizmetler.json');
?>
<section class="sekme-icerik" id="sekme-hizmetler" data-sekme="hizmetler"<?= $acikSekme === 'hizmetler' ? '' : ' hidden' ?>>
<div class="baslik">
    <h1>Hizmetler ve fiyatlar</h1>
    <p class="soluk">"Ek hizmet" işaretli olanlar (örn. Saç Boyama) diğer hizmetlerin yanına eklenebilir. Diğer hizmetlerden müşteri yalnızca birini seçebilir.<br>Burada yaptığınız değişiklikler müşteri sayfasındaki fiyat listesine ve randevu formuna hemen yansır.</p>
</div>

<?php if ($mesaj): ?><div class="uyari bilgi"><?= e($mesaj) ?></div><?php endif; ?>
<?php if ($hata): ?><div class="uyari hata"><?= e($hata) ?></div><?php endif; ?>

<section class="kart">
    <h2>Yeni hizmet ekle</h2>
    <form method="post" class="satir-form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="bolum" value="hizmetler">
        <label>Hizmet adı <input type="text" name="ad" placeholder="örn. Çocuk Saç Kesimi" required></label>
        <label>Süre (dk) <input type="number" name="sure" value="30" step="<?= (int)$ayar['slot_dakika'] ?>" min="<?= (int)$ayar['slot_dakika'] ?>" required></label>
        <label>Fiyat (₺) <input type="number" name="fiyat" min="1" required></label>
        <button name="islem" value="ekle" class="buton">Ekle</button>
        <label class="onay-kutusu ek-kutu"><input type="checkbox" name="ek" value="1"> Diğer hizmetlerle birlikte seçilebilir (ek hizmet)</label>
    </form>
</section>

<section class="kart">
    <h2>Mevcut hizmetler</h2>
    <?php if (!$hizmetler): ?>
        <p class="soluk">Henüz hizmet eklenmedi. Yukarıdaki formdan ilk hizmeti ekleyin.</p>
    <?php else: ?>
    <div class="tablo-kap">
        <table>
            <thead><tr><th>Hizmet adı</th><th>Süre (dk)</th><th>Fiyat (₺)</th><th title="Diğer hizmetlerle birlikte seçilebilir">Ek hizmet</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($hizmetler as $h): $form = 'f' . e($h['id']); ?>
                <tr>
                    <td><input type="text" name="ad" value="<?= e($h['ad']) ?>" form="<?= $form ?>" required></td>
                    <td><input type="number" name="sure" value="<?= (int)$h['sure'] ?>" step="<?= (int)$ayar['slot_dakika'] ?>" min="<?= (int)$ayar['slot_dakika'] ?>" form="<?= $form ?>"></td>
                    <td><input type="number" name="fiyat" value="<?= (int)$h['fiyat'] ?>" min="1" form="<?= $form ?>"></td>
                    <td><input type="checkbox" class="ek-onay" name="ek" value="1" form="<?= $form ?>" <?= !empty($h['ek']) ? 'checked' : '' ?>></td>
                    <td class="islemler">
                        <form method="post" id="<?= $form ?>">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="bolum" value="hizmetler">
                            <input type="hidden" name="id" value="<?= e($h['id']) ?>">
                            <button name="islem" value="guncelle" class="buton kucuk yesil">Kaydet</button>
                            <button name="islem" value="sil" class="buton kucuk kirmizi" formnovalidate
                                    onclick="return confirm('Bu hizmet silinsin mi?')">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
</section>
