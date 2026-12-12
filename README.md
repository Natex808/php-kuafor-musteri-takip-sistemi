# Shima Men · Kuaför Online Randevu Sistemi

İzmir Ekonomi Üniversitesi · İnternet Programcılığı II dönem projesi.
PHP + JSON dosyaları + localStorage ile yazılmış, veritabanı ve framework kullanmayan bir kuaför randevu uygulaması.

**GitHub:** https://github.com/KULLANICI-ADI/kuafor  ← *(kendi repo bağlantınızı yazın)*

## Projenin amacı

Kuaför randevuları bugün çoğunlukla telefon veya WhatsApp ile alınıyor; aynı saate iki kişi yazılabiliyor ve müşteri boş saatleri bilmiyor.
Bu uygulamada müşteri boş saatleri görüp kendi randevusunu alır; kuaför tüm randevuları tek panelden yönetir.

## Çalışan özellikler

**Müşteri sayfası (`index.php`)**
- Fiyat listesi ve ekip tanıtımı (veriler JSON'dan gelir).
- Randevu alma: hizmet → gün → boş saat → ad/telefon.
  - Bir ana hizmet seçilir; "ek hizmet" olarak işaretli olanlar (Saç Boyama) yanına eklenebilir. Süre ve fiyat toplanır.
  - Yalnızca en yakın 3 açık gün seçilebilir (Pazar kapalı).
  - Dolu, geçmiş ve elle kapatılmış saatler gösterilmez; çakışma kontrolü hizmet süresine göre yapılır.

**Yönetim paneli (`admin/`, giriş gerekli)** — tek sayfa, üç sekme:
- **Randevular:** listeleme, tarih/durum filtresi, onaylama, iptal etme, silme.
- **Saatler:** telefonla/dükkânda alınan randevular için saatleri tek tıkla "dolu" yapma ve geri açma.
- **Hizmetler:** hizmet ekleme, ad/süre/fiyat güncelleme, silme (tam CRUD).

## CRUD işlemleri nerede?

| İşlem | Hizmetler (admin) | Randevular |
|---|---|---|
| Ekleme | Hizmetler sekmesi → "Yeni hizmet ekle" | Müşteri sayfası → randevu formu |
| Listeleme | Hizmetler sekmesi tablosu, müşteri fiyat listesi | Randevular sekmesi tablosu |
| Güncelleme | Satırdaki alanları değiştir → "Kaydet" | "Onayla" / "İptal" (durum güncellenir) |
| Silme | Satırdaki "Sil" | Satırdaki "Sil" |

Her kayıt değişmeyen bir `id` ile bulunur (liste sırası kullanılmaz). Aynı adlı iki kayıtta doğru kayıt değişir.

## Çalıştırma

### XAMPP (Windows / macOS)
1. Proje klasörünü (`kuafor`) XAMPP'in `htdocs` klasörüne kopyalayın:
   - Windows: `C:\xampp\htdocs\kuafor`
   - macOS: `/Applications/XAMPP/htdocs/kuafor`
2. XAMPP Control Panel'den **Apache**'yi başlatın.
3. Tarayıcıda açın: **http://localhost/kuafor/**

### MAMP (macOS)
1. Klasörü `/Applications/MAMP/htdocs/kuafor` konumuna kopyalayın.
2. MAMP'ı açıp **Start** deyin.
3. Tarayıcıda açın: **http://localhost:8888/kuafor/** (MAMP'ın varsayılan Apache portu 8888)

### PHP dahili sunucusu (alternatif, kurulum gerektirmez)
Proje klasöründe terminal açıp:
```
php -S localhost:8080 router.php
```
Tarayıcıda: **http://localhost:8080**

> `router.php` önemlidir: PHP'nin dahili sunucusu `.htaccess` okumaz. Router olmadan `data/` klasöründeki
> dosyalar (müşteri telefonları, şifre hash'i) tarayıcıdan açılabilir. XAMPP/MAMP'ta bu korumayı `.htaccess` dosyaları yapar.

**Gereksinim:** PHP 8.0 veya üzeri. `data/` klasörüne yazma izni olmalıdır
(macOS'ta XAMPP "yazılamadı" hatası verirse: `chmod -R 777 data`).

## Deneme hesabı (yalnızca bu projeye ait)

| Kullanıcı adı | Şifre |
|---|---|
| `admin` | `admin123` |

Panele müşteri sayfasının en altındaki küçük **"Yönetim"** bağlantısından veya `/admin/giris.php` adresinden girilir.
Giriş sayfasındaki "Demo hesap" kutusuna tıklayınca bilgiler otomatik dolar.

Şifre hiçbir yerde düz metin olarak saklanmaz: `data/kullanicilar.json` içinde `password_hash` ile üretilmiş hash durur,
girişte `password_verify` ile kontrol edilir. Yeni şifre hash'i üretmek için:
```
php -r 'echo password_hash("yeniSifre", PASSWORD_DEFAULT);'
```

## JSON dosyaları (veritabanı yerine)

Hepsi `data/` klasöründedir ve yalnızca PHP tarafından okunup yazılır:

| Dosya | İçerik |
|---|---|
| `data/randevular.json` | Müşteri randevuları ve elle kapatılan saatler (`"tur": "elle"`) |
| `data/hizmetler.json` | Hizmet adı, süre (dk), fiyat, `ek` (diğerleriyle birlikte seçilebilir mi) |
| `data/kullanicilar.json` | Yönetici hesabı ve şifre hash'i |
| `data/ayarlar.json` | İşletme adı, çalışma saatleri, kapalı günler, randevu gün sınırı (3) |
| `data/ekip.json` | Ana sayfadaki ekip kartları |

Depodaki veriler **sentetik örnek verilerdir**, gerçek kişi bilgisi içermez.

**Veri güvenliği:**
- Dosya okunamazsa veya JSON bozuksa işlem durdurulur ve hata gösterilir; mevcut veri boş listeyle ezilmez.
- Yazma önce geçici dosyaya yapılır, sonra yerine taşınır (yazma yarıda kesilirse eski dosya bozulmaz).
- `data/` ve `inc/` dışarıdan erişime kapalıdır (`.htaccess` ve `router.php`).

## localStorage'da saklanan tercihler

Uygulama yeniden açıldığında bu değerler okunup arayüze uygulanır:

| Anahtar | Nerede | Ne işe yarar |
|---|---|---|
| `kuafor_admin_filtre` | Admin → Randevular | Son seçilen tarih/durum filtresi; panel açılınca tablo bu filtreyle gelir |
| `kuafor_admin_sekme` | Admin paneli | Son açılan sekme; panel tekrar açılınca o sekme gelir |
| `kuafor_musteri` | Müşteri randevu formu | "Bilgilerimi hatırla" işaretliyse ad ve telefon bir sonraki randevuda forma dolar |

Şifre, şifre hash'i veya giriş yetkisi localStorage'da **saklanmaz**; giriş durumu PHP session ile tutulur.

## Doğrulama ve mesajlar

- Tüm alanlar HTML'e ek olarak **PHP tarafında** da kontrol edilir: boş ad, 05 ile başlamayan telefon,
  negatif/harf içeren fiyat, 30 dakikanın katı olmayan süre, 3 gün dışındaki tarih, dolu saat vb.
  Hata mesajı hangi bilginin düzeltilmesi gerektiğini söyler.
- Başarılı işlemlerde sonuç mesajı gösterilir ("… eklendi", "… onaylandı").
- Boş liste: "Henüz randevu eklenmedi" / "Henüz hizmet eklenmedi"; filtre sonucu yoksa "Uygun randevu bulunamadı".
- Olmayan (silinmiş) bir kayıt üzerinde işlem denenirse veri değiştirilmez, "bulunamadı" hatası gösterilir.
- Form gönderildikten sonra yönlendirme yapılır (Post/Redirect/Get): F5'e basınca işlem tekrarlanmaz.
- Admin sayfaları ve veri değiştiren tüm admin işlemleri sunucuda oturum kontrolünden geçer; formlarda CSRF token vardır.

## Dosya yapısı

```
index.php                  Müşteri sayfası (fiyatlar, ekip, randevu formu)
api/bos_saatler.php        Seçilen gün + hizmetler için boş saatleri JSON döndürür (fetch ile)
admin/giris.php            Yönetici girişi
admin/index.php            Tek sayfa, sekmeli yönetim paneli
admin/bolum_randevular.php Sekme: randevular
admin/bolum_saatler.php    Sekme: saat kapatma/açma
admin/bolum_hizmetler.php  Sekme: hizmet CRUD
admin/cikis.php            Oturumu kapatır
inc/fonksiyonlar.php       JSON okuma/yazma, saat hesapları, oturum, CSRF
assets/app.js              Müşteri sayfası JS (boş saatler, toplam, localStorage)
assets/admin.js            Panel JS (sekmeler, filtre, localStorage)
assets/style.css           Tasarım
router.php                 Yalnızca "php -S" için: data/ ve inc/ klasörlerini kapatır
data/*.json                Kalıcı veriler
```

## Bilinen eksikler

- Üyelik ekranı yok; tek, önceden hazırlanmış yönetici hesabı kullanılır.
- Müşteri randevusunu kendisi iptal edemez (kuaföre ulaşması gerekir).
- JSON dosyası tek kullanıcılı küçük bir sistem için uygundur; aynı saniyede gelen iki yazma işleminde biri diğerini ezebilir. Gerçek kullanımda veritabanı tercih edilmelidir.
- Ana sayfa fotoğrafı Unsplash'ten alınmıştır (ücretsiz lisans); Google Fonts bağlantısı için internet gerekir, yoksa sistem yazı tipine düşer.
