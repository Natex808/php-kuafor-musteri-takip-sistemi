// Admin paneli: sekmeler aynı sayfada açılır + randevu filtresi
// Son açılan sekme ve son filtre localStorage'da saklanır

// ---------- Sekmeler ----------
const sekmeCubugu = document.getElementById('sekmeler');
const SEKME_ANAHTAR = 'kuafor_admin_sekme';

function sekmeAc(ad) {
    const icerik = document.getElementById('sekme-' + ad);
    if (!icerik) return;
    document.querySelectorAll('.sekme-icerik').forEach(s => s.hidden = (s !== icerik));
    document.querySelectorAll('.sekme').forEach(a => a.classList.toggle('aktif', a.dataset.sekmeGit === ad));

    // Adres çubuğunu güncelle (sayfa yenilenince aynı sekme açık kalsın), ama sayfayı yeniden yükleme
    const url = new URL(location.href);
    url.searchParams.set('sekme', ad);
    history.replaceState(null, '', url);
    try { localStorage.setItem(SEKME_ANAHTAR, ad); } catch (e) { }
}

if (sekmeCubugu) {
    // Sekme bağlantılarına tıklanınca sayfa değişmesin, içerik aynı sayfada değişsin
    document.querySelectorAll('[data-sekme-git]').forEach((link) => {
        link.addEventListener('click', (olay) => {
            olay.preventDefault();
            sekmeAc(link.dataset.sekmeGit);
            window.scrollTo({ top: 0 });
        });
    });

    // Açılışta: adreste sekme varsa o, yoksa son kullanılan sekme
    const adrestekiSekme = new URL(location.href).searchParams.get('sekme');
    let acilacak = sekmeCubugu.dataset.acik;
    if (!adrestekiSekme) {
        try { acilacak = localStorage.getItem(SEKME_ANAHTAR) || acilacak; } catch (e) { }
    }
    sekmeAc(acilacak);
}

// ---------- Randevu filtresi ----------
const tarih = document.getElementById('filtreTarih');
const durum = document.getElementById('filtreDurum');
const temizle = document.getElementById('filtreTemizle');
const sonucYok = document.getElementById('sonucYok');
const FILTRE_ANAHTAR = 'kuafor_admin_filtre';

function filtrele() {
    let gorunen = 0;
    document.querySelectorAll('#randevuTablosu tr').forEach((satir) => {
        const uygun = (!tarih.value || satir.dataset.tarih === tarih.value)
                   && (!durum.value || satir.dataset.durum === durum.value);
        satir.hidden = !uygun;
        if (uygun) gorunen++;
    });
    if (sonucYok) sonucYok.hidden = gorunen > 0;
    try {
        localStorage.setItem(FILTRE_ANAHTAR, JSON.stringify({ tarih: tarih.value, durum: durum.value }));
    } catch (e) { }
}

if (tarih && durum) {
    try {
        const kayitli = JSON.parse(localStorage.getItem(FILTRE_ANAHTAR));
        if (kayitli) {
            tarih.value = kayitli.tarih || '';
            durum.value = kayitli.durum || '';
        }
    } catch (e) { }
    tarih.addEventListener('change', filtrele);
    durum.addEventListener('change', filtrele);
    temizle.addEventListener('click', () => { tarih.value = ''; durum.value = ''; filtrele(); });
    filtrele();
}
