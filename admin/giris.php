<?php
// Yönetici giriş sayfası
require __DIR__ . '/../inc/fonksiyonlar.php';

if (admin_mi()) {
    header('Location: index.php');
    exit;
}

$ayar = json_oku('ayarlar.json');
$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $kullanici = trim($_POST['kullanici'] ?? '');
    $sifre = $_POST['sifre'] ?? '';

    if ($kullanici === '' || $sifre === '') {
        $hata = 'Kullanıcı adı ve şifre boş bırakılamaz.';
    } else {
        // Kullanıcılar data/kullanicilar.json içinde; şifre düz metin değil, password_hash ile üretilmiş hash olarak saklanır
        foreach (json_oku('kullanicilar.json') as $k) {
            if ($k['kullanici_adi'] === $kullanici && password_verify($sifre, $k['sifre_hash'])) {
                session_regenerate_id(true);          // oturum sabitleme saldırısına karşı yeni oturum kimliği
                $_SESSION['admin'] = true;
                $_SESSION['kullanici_id'] = $k['id'];
                header('Location: index.php');
                exit;
            }
        }
        $hata = 'Kullanıcı adı veya şifre hatalı.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetici girişi · <?= e($ayar['isletme_adi']) ?></title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="giris-sayfa">
<main>
    <form method="post" class="kart giris-kutu">
        <h1>Yönetici girişi</h1>
        <p class="soluk"><?= e($ayar['isletme_adi']) ?> paneli</p>
        <?php if ($hata): ?><div class="uyari hata"><?= e($hata) ?></div><?php endif; ?>
        <button type="button" class="demo-bilgi" id="doldur" title="Tıklayınca giriş bilgileri otomatik dolar">
            <span class="demo-ust">
                <span class="demo-etiket">Demo hesap</span>
                <span class="demo-eylem">Otomatik doldur <span aria-hidden="true">→</span></span>
            </span>
            <span class="demo-satirlar">
                <span><small>Kullanıcı</small> admin</span>
                <span><small>Şifre</small> admin123</span>
            </span>
        </button>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label>Kullanıcı adı <input type="text" name="kullanici" required autofocus></label>
        <label>Şifre <input type="password" name="sifre" required></label>
        <button class="buton tam">Giriş yap</button>
        <p><a href="../index.php">← Siteye dön</a></p>
    </form>
</main>
<script>
document.getElementById('doldur').addEventListener('click', (olay) => {
    document.querySelector('input[name=kullanici]').value = 'admin';
    document.querySelector('input[name=sifre]').value = 'admin123';
    const kutu = olay.currentTarget;
    kutu.classList.add('dolduruldu');
    kutu.querySelector('.demo-eylem').textContent = 'Dolduruldu ✓';
});
</script>
</body>
</html>
