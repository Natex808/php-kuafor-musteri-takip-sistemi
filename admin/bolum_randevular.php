<?php
// SEKME: Randevular — listeleme, onaylama, iptal etme, silme
if (!defined('PANEL')) exit;

// --- İşlem ---
$hata = $flash['randevular']['hata'] ?? '';
if ($aktifBolum === 'randevular' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $islem = $_POST['islem'] ?? '';
    $liste = json_oku('randevular.json');
    $bulundu = false;
    if (!in_array($islem, ['onayla', 'iptal', 'sil'], true)) {
        $hata = 'Geçersiz işlem.';
    } else {
        foreach ($liste as $i => $r) {
            if ($r['id'] !== $id) continue;
            $bulundu = true;
            if ($islem === 'onayla') {
                $liste[$i]['durum'] = 'onaylandi';
                $mesajlar['randevular'] = "{$r['ad']} adlı müşterinin randevusu onaylandı.";
            } elseif ($islem === 'iptal') {
                $liste[$i]['durum'] = 'iptal';
                $mesajlar['randevular'] = "{$r['ad']} adlı müşterinin randevusu iptal edildi, saat tekrar boşa çıktı.";
            } else {
                unset($liste[$i]);
                $mesajlar['randevular'] = "{$r['ad']} adlı müşterinin randevusu silindi.";
            }
            break;
        }
        if ($bulundu) {
            json_yaz('randevular.json', array_values($liste));
        } else {
            $hata = 'Randevu bulunamadı (silinmiş olabilir). Hiçbir değişiklik yapılmadı.';
        }
    }
}

// --- Veri ---
// Elle kapatılan saatler "Saatler" sekmesinde yönetilir, burada sadece gerçek randevular listelenir
$randevular = array_filter(json_oku('randevular.json'), fn($r) => ($r['tur'] ?? '') !== 'elle');
$bugun = date('Y-m-d');
$bugunku = array_filter($randevular, fn($r) => $r['tarih'] === $bugun && $r['durum'] !== 'iptal');
$bekleyen = array_filter($randevular, fn($r) => $r['durum'] === 'bekliyor' && $r['tarih'] >= $bugun);
$ciro = array_sum(array_map(fn($r) => $r['fiyat'], array_filter($bugunku, fn($r) => $r['durum'] === 'onaylandi')));
usort($randevular, fn($a, $b) => strcmp($a['tarih'] . $a['saat'], $b['tarih'] . $b['saat']));
?>
<section class="sekme-icerik" id="sekme-randevular" data-sekme="randevular"<?= $acikSekme === 'randevular' ? '' : ' hidden' ?>>
    <div class="baslik">
        <h1>Randevular</h1>
        <p class="soluk">Telefonla aldığınız randevular için <a href="?sekme=saatler" data-sekme-git="saatler">Saatler</a> sekmesinden saat kapatabilirsiniz.</p>
        <div class="ozet">
            <div><strong><?= count($bugunku) ?></strong><span>Bugünkü randevu</span></div>
            <div><strong><?= count($bekleyen) ?></strong><span>Onay bekleyen</span></div>
            <div><strong><?= number_format($ciro, 0, ',', '.') ?> ₺</strong><span>Bugün onaylı tutar</span></div>
        </div>
    </div>

    <?php if (!empty($mesajlar['randevular'])): ?><div class="uyari bilgi"><?= e($mesajlar['randevular']) ?></div><?php endif; ?>
    <?php if ($hata): ?><div class="uyari hata"><?= e($hata) ?></div><?php endif; ?>

    <div class="kart">
        <!-- Filtreler JavaScript ile çalışır, son seçim localStorage'da saklanır -->
        <div class="filtre">
            <label>Tarih <input type="date" id="filtreTarih"></label>
            <label>Durum
                <select id="filtreDurum">
                    <option value="">Tümü</option>
                    <option value="bekliyor">Bekliyor</option>
                    <option value="onaylandi">Onaylandı</option>
                    <option value="iptal">İptal</option>
                </select>
            </label>
            <button type="button" class="buton gri" id="filtreTemizle">Temizle</button>
        </div>

        <?php if (!$randevular): ?>
            <p class="soluk">Henüz randevu eklenmedi. Müşteri sayfasından deneme randevusu alabilirsiniz.</p>
        <?php else: ?>
        <div class="tablo-kap">
            <table>
                <thead>
                    <tr><th>Tarih</th><th>Saat</th><th>Müşteri</th><th>Hizmet</th><th>Durum</th><th></th></tr>
                </thead>
                <tbody id="randevuTablosu">
                <?php foreach ($randevular as $r): ?>
                    <tr data-tarih="<?= e($r['tarih']) ?>" data-durum="<?= e($r['durum']) ?>">
                        <td><?= e(date('d.m.Y', strtotime($r['tarih']))) ?></td>
                        <td><?= e($r['saat']) ?></td>
                        <td><?= e($r['ad']) ?><br><small class="soluk"><?= e($r['telefon']) ?></small></td>
                        <td><?= e($r['hizmet_ad']) ?><br><small class="soluk"><?= (int)$r['sure'] ?> dk · <?= number_format($r['fiyat'], 0, ',', '.') ?> ₺</small></td>
                        <td><span class="rozet <?= e($r['durum']) ?>"><?= e(durum_etiketi($r['durum'])) ?></span></td>
                        <td class="islemler">
                            <?php foreach (['onayla' => ['yesil', 'Onayla'], 'iptal' => ['kirmizi', 'İptal'], 'sil' => ['gri', 'Sil']] as $islem => [$renk, $yazi]):
                                if ($islem === 'onayla' && $r['durum'] === 'onaylandi') continue;
                                if ($islem === 'iptal' && $r['durum'] === 'iptal') continue; ?>
                                <form method="post"<?= $islem === 'sil' ? ' onsubmit="return confirm(\'Randevu silinsin mi?\')"' : '' ?>>
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="bolum" value="randevular">
                                    <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                    <button name="islem" value="<?= $islem ?>" class="buton kucuk <?= $renk ?>"><?= $yazi ?></button>
                                </form>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p class="soluk" id="sonucYok" hidden>Uygun randevu bulunamadı. Filtreyi değiştirin ya da “Temizle”ye basın.</p>
        </div>
        <?php endif; ?>
    </div>
</section>
