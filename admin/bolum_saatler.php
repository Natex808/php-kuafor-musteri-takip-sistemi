<?php
// SEKME: Saatler — telefonla / dükkânda alınan randevular için saatleri elle "dolu" yapma
if (!defined('PANEL')) exit;

$adim = (int)$ayar['slot_dakika'];
$tarih = $_GET['tarih'] ?? $_POST['tarih'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih)) $tarih = date('Y-m-d');
$mesaj = $flash['saatler']['mesaj'] ?? '';
$hata = $flash['saatler']['hata'] ?? '';

if ($aktifBolum === 'saatler' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';
    $not = trim($_POST['not'] ?? '');
    $randevular = json_oku('randevular.json');

    // Elle kapatılmış bir saati kayıt olarak ekler
    $kapat = function ($saat) use (&$randevular, $tarih, $adim, $not) {
        $randevular[] = [
            'id' => yeni_id(),
            'tur' => 'elle',
            'ad' => $not !== '' ? $not : 'Elle kapatıldı',
            'telefon' => '',
            'hizmet_id' => '',
            'hizmet_ad' => 'Dolu (elle)',
            'fiyat' => 0,
            'sure' => $adim,
            'tarih' => $tarih,
            'saat' => $saat,
            'durum' => 'onaylandi',
            'olusturma' => date('Y-m-d H:i'),
        ];
    };

    $slotlar = gun_slotlari($tarih);

    if ($islem === 'tikla') {
        // Tek saati aç / kapat
        $saat = $_POST['saat'] ?? '';
        $mesaj = '';
        foreach ($slotlar as $s) {
            if ($s['saat'] !== $saat) continue;
            if ($s['durum'] === 'bos') {
                $kapat($saat);
                $mesaj = "$saat dolu olarak işaretlendi.";
            } elseif ($s['durum'] === 'elle') {
                $id = $s['kayit']['id'];
                $randevular = array_filter($randevular, fn($r) => $r['id'] !== $id);
                $mesaj = "$saat tekrar boşa çıkarıldı.";
            }
            break;
        }
        if ($mesaj === '') {
            $hata = "$saat saati değiştirilemez (geçmiş, kapalı ya da müşteri randevusu olan bir saat).";
        }
    } elseif ($islem === 'tumunu_kapat') {
        $sayi = 0;
        foreach ($slotlar as $s) {
            if ($s['durum'] === 'bos') { $kapat($s['saat']); $sayi++; }
        }
        $mesaj = "$sayi boş saat dolu yapıldı.";
    } elseif ($islem === 'tumunu_ac') {
        $once = count($randevular);
        $randevular = array_filter($randevular,
            fn($r) => !($r['tarih'] === $tarih && ($r['tur'] ?? '') === 'elle'));
        $mesaj = ($once - count($randevular)) . ' elle kapatılmış saat açıldı.';
    }

    json_yaz('randevular.json', array_values($randevular));
}

$slotlar = gun_slotlari($tarih);
$sayac = array_count_values(array_column($slotlar, 'durum'));

?>
<section class="sekme-icerik" id="sekme-saatler" data-sekme="saatler"<?= $acikSekme === 'saatler' ? '' : ' hidden' ?>>
<div class="baslik">
    <h1>Saat yönetimi</h1>
    <p class="soluk">Telefonla ya da dükkânda alınan randevular için saatleri buradan dolu yapın.
        Boş bir saate tıklayınca dolu olur, müşteriler o saati göremez. Elle kapattığınız bir saate tekrar tıklayınca açılır.</p>
</div>

<?php if ($mesaj): ?><div class="uyari bilgi"><?= e($mesaj) ?></div><?php endif; ?>
<?php if ($hata): ?><div class="uyari hata"><?= e($hata) ?></div><?php endif; ?>

<section class="kart">
    <div class="gun-sec">
        <a class="buton gri kucuk" href="?sekme=saatler&tarih=<?= date('Y-m-d', strtotime($tarih . ' -1 day')) ?>">← Önceki gün</a>
        <form method="get" class="gun-form">
            <input type="hidden" name="sekme" value="saatler">
            <input type="date" name="tarih" value="<?= e($tarih) ?>" onchange="this.form.submit()">
        </form>
        <a class="buton gri kucuk" href="?sekme=saatler&tarih=<?= date('Y-m-d', strtotime($tarih . ' +1 day')) ?>">Sonraki gün →</a>
        <a class="buton cerceve kucuk" href="?sekme=saatler&tarih=<?= date('Y-m-d') ?>">Bugün</a>
    </div>

    <h2 class="gun-baslik"><?= e(date('d.m.Y', strtotime($tarih))) ?>
        <span class="soluk">· <?= ['Pazar','Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi'][(int)date('w', strtotime($tarih))] ?></span></h2>

    <div class="lejant">
        <span><i class="nokta bos"></i> Boş (<?= $sayac['bos'] ?? 0 ?>)</span>
        <span><i class="nokta elle"></i> Elle dolu (<?= $sayac['elle'] ?? 0 ?>)</span>
        <span><i class="nokta online"></i> Online randevu (<?= $sayac['online'] ?? 0 ?>)</span>
        <span><i class="nokta gecmis"></i> Geçmiş / kapalı</span>
    </div>

    <?php if (($sayac['kapali'] ?? 0) === count($slotlar)): ?>
        <p class="soluk">Bu gün kapalı günlerden (Pazar). Randevu alınmıyor.</p>
    <?php else: ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="bolum" value="saatler">
        <input type="hidden" name="tarih" value="<?= e($tarih) ?>">
        <input type="hidden" name="islem" value="tikla">

        <label class="not-alani">Not (isteğe bağlı, kapatacağınız saate yazılır)
            <input type="text" name="not" placeholder="örn. Telefonla — Mehmet Bey, saç kesimi" maxlength="60">
        </label>

        <div class="slot-grid">
            <?php foreach ($slotlar as $s):
                $tiklanir = in_array($s['durum'], ['bos', 'elle']);
                $alt = match ($s['durum']) {
                    'bos' => 'Boş',
                    'elle' => $s['kayit']['ad'],
                    'online' => $s['kayit']['ad'] . ' · ' . $s['kayit']['hizmet_ad'],
                    'gecmis' => 'Geçti',
                    default => 'Kapalı',
                }; ?>
                <button type="submit" name="saat" value="<?= e($s['saat']) ?>"
                        class="slot <?= e($s['durum']) ?>" <?= $tiklanir ? '' : 'disabled' ?>
                        title="<?= e($alt) ?>">
                    <strong><?= e($s['saat']) ?></strong>
                    <small><?= e($alt) ?></small>
                </button>
            <?php endforeach; ?>
        </div>
    </form>

    <div class="toplu">
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="bolum" value="saatler">
        <input type="hidden" name="tarih" value="<?= e($tarih) ?>">
            <button name="islem" value="tumunu_kapat" class="buton kucuk kirmizi"
                    onclick="return confirm('Bu günün tüm boş saatleri dolu yapılsın mı?')">Tüm boş saatleri kapat</button>
            <button name="islem" value="tumunu_ac" class="buton kucuk gri">Elle kapatılanların hepsini aç</button>
        </form>
    </div>
    <?php endif; ?>
</section>
</section>
