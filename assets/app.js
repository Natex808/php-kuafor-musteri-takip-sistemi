// Müşteri sayfası: boş saatleri getirir ve müşteri bilgisini localStorage'da saklar

const form = document.getElementById('randevuFormu');

if (form) {
    const saatInput = document.getElementById('saat');
    const saatlerKutusu = document.getElementById('saatler');
    const adInput = document.getElementById('ad');
    const telInput = document.getElementById('telefon');
    const hatirla = document.getElementById('hatirla');

    // --- localStorage: kayıtlı müşteri bilgisini forma doldur ---
    const ANAHTAR = 'kuafor_musteri';
    try {
        const kayitli = JSON.parse(localStorage.getItem(ANAHTAR));
        if (kayitli) {
            if (!adInput.value) adInput.value = kayitli.ad || '';
            if (!telInput.value) telInput.value = kayitli.telefon || '';
        }
    } catch (e) { /* localStorage kullanılamıyorsa formu boş bırak */ }

    // Form gönderilirken bilgiyi kaydet ya da sil
    form.addEventListener('submit', (olay) => {
        if (!saatInput.value) {
            olay.preventDefault();
            alert('Lütfen boş saatlerden birini seçin.');
            return;
        }
        try {
            if (hatirla.checked) {
                localStorage.setItem(ANAHTAR, JSON.stringify({
                    ad: adInput.value.trim(),
                    telefon: telInput.value.trim()
                }));
            } else {
                localStorage.removeItem(ANAHTAR);
            }
        } catch (e) { }
    });

    // --- Boş saatleri sunucudan getir ---
    async function saatleriGetir() {
        const secilenler = [...form.querySelectorAll('input[name="hizmet[]"]:checked')];
        const gun = form.querySelector('input[name="tarih"]:checked');
        saatInput.value = '';
        if (secilenler.length === 0 || !gun) {
            saatlerKutusu.innerHTML = '<p class="soluk">Önce hizmet ve gün seçin.</p>';
            return;
        }
        saatlerKutusu.innerHTML = '<p class="soluk">Yükleniyor…</p>';

        const url = `api/bos_saatler.php?tarih=${gun.value}&hizmet=${secilenler.map(h => h.value).join(',')}`;
        let veri;
        try {
            const cevap = await fetch(url);
            veri = await cevap.json();
            if (!cevap.ok) throw new Error(veri.hata || 'Sunucu hatası');
        } catch (hata) {
            saatlerKutusu.innerHTML = '<p class="soluk">Saatler yüklenemedi. Lütfen sayfayı yenileyin.</p>';
            return;
        }

        if (veri.saatler.length === 0) {
            saatlerKutusu.innerHTML = '<p class="soluk">Bu gün için seçtiğiniz hizmetlere yetecek boş saat kalmadı. Başka bir gün seçin.</p>';
            return;
        }

        saatlerKutusu.innerHTML = '';
        veri.saatler.forEach((saat) => {
            const buton = document.createElement('button');
            buton.type = 'button';
            buton.className = 'saat';
            buton.textContent = saat;
            buton.addEventListener('click', () => {
                saatlerKutusu.querySelectorAll('.saat').forEach(b => b.classList.remove('secili'));
                buton.classList.add('secili');
                saatInput.value = saat;
            });
            saatlerKutusu.appendChild(buton);
        });
    }

    form.querySelectorAll('input[name="tarih"]').forEach(r => r.addEventListener('change', saatleriGetir));
    // Seçilen hizmetlerin toplam süresi ve fiyatı
    function toplamiGoster() {
        const secilenler = [...form.querySelectorAll('input[name="hizmet[]"]:checked')];
        const kutu = document.getElementById('toplam');
        kutu.hidden = secilenler.length === 0;
        const sure = secilenler.reduce((t, h) => t + Number(h.dataset.sure), 0);
        const fiyat = secilenler.reduce((t, h) => t + Number(h.dataset.fiyat), 0);
        document.getElementById('toplamAd').textContent =
            secilenler.map(h => h.closest('.hizmet').querySelector('.hizmet-ad').textContent).join(' + ');
        document.getElementById('toplamSure').textContent = sure;
        document.getElementById('toplamFiyat').textContent = fiyat.toLocaleString('tr-TR');
    }

    form.querySelectorAll('input[name="hizmet[]"]').forEach(c => c.addEventListener('change', () => {
        // Ek hizmet olmayanlardan (Saç Kesimi, Sakal...) yalnızca biri seçili kalabilir
        if (c.checked && c.dataset.ek !== '1') {
            form.querySelectorAll('input[name="hizmet[]"][data-ek="0"]').forEach(d => { if (d !== c) d.checked = false; });
        }
        toplamiGoster();
        saatleriGetir();
    }));
    toplamiGoster();
    saatleriGetir();
}

// Sayfa kaydırılınca üst menünün arka planı dolsun
const ustMenu = document.getElementById('ustMenu');
if (ustMenu) {
    const menuGuncelle = () => ustMenu.classList.toggle('dolu', window.scrollY > 40);
    window.addEventListener('scroll', menuGuncelle);
    menuGuncelle();
}
