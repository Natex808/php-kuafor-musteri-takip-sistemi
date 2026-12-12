<?php
// ÖZELLİK 2: Admin paneli — tek sayfa, sekmeli (Randevular / Saatler / Hizmetler)
require __DIR__ . '/../inc/fonksiyonlar.php';
admin_zorunlu();
define('PANEL', true);

$ayar = json_oku('ayarlar.json');
$sekmeler = ['randevular' => 'Randevular', 'saatler' => 'Saatler', 'hizmetler' => 'Hizmetler'];
$mesajlar = [];

// Form gönderildiyse: işlemi o sekmenin dosyası yapar, sonuç mesajı oturuma yazılır ve
// sayfa aynı sekmeye yönlendirilir. Böylece F5'e basınca işlem ikinci kez yapılmaz (Post/Redirect/Get).
$aktifBolum = '';
$flash = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $aktifBolum = $_POST['bolum'] ?? '';
    if (isset($sekmeler[$aktifBolum])) {
        $flash = [];
        $mesaj = $hata = '';
        $acikSekme = $aktifBolum;
        ob_start();                                   // sekmenin HTML çıktısı burada kullanılmıyor
        require __DIR__ . "/bolum_{$aktifBolum}.php";
        ob_end_clean();
        $_SESSION['flash'][$aktifBolum] = [
            'mesaj' => $mesajlar[$aktifBolum] ?? $mesaj,
            'hata' => $hata ?? '',
        ];
    }
    $hedef = '?sekme=' . urlencode($aktifBolum ?: 'randevular');
    if ($aktifBolum === 'saatler' && !empty($_POST['tarih'])) $hedef .= '&tarih=' . urlencode($_POST['tarih']);
    header('Location: index.php' . $hedef);
    exit;
}
$mesajlar['randevular'] = $flash['randevular']['mesaj'] ?? '';

// Hangi sekme açık gelsin: adresteki ?sekme= > Randevular
$acikSekme = $_GET['sekme'] ?? 'randevular';
if (!isset($sekmeler[$acikSekme])) $acikSekme = 'randevular';

$baslik = 'Yönetim paneli';
require __DIR__ . '/ust.php';
?>
<nav class="sekmeler" id="sekmeler" data-acik="<?= e($acikSekme) ?>">
    <?php foreach ($sekmeler as $anahtar => $ad): ?>
        <a href="?sekme=<?= $anahtar ?>" class="sekme<?= $anahtar === $acikSekme ? ' aktif' : '' ?>"
           data-sekme-git="<?= $anahtar ?>"><?= $ad ?></a>
    <?php endforeach; ?>
</nav>

<?php
require __DIR__ . '/bolum_randevular.php';
require __DIR__ . '/bolum_saatler.php';
require __DIR__ . '/bolum_hizmetler.php';
?>

<script src="../assets/admin.js"></script>
</main>
</body>
</html>
