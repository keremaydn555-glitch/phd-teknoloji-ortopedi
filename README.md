# PHD Teknoloji — "Right Choice Turkiye" Ortopedik Cerrahi Sağlık Turizmi Web Sitesi & CRM v3.0

[![Canlı Demo — GitHub Pages](https://img.shields.io/badge/Canlı%20Site-GitHub%20Pages-0284c7?style=for-the-badge&logo=github)](https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/)
[![Canlı CRM v3.0](https://img.shields.io/badge/Sağlık%20CRM%20v3.0-Canlı%20Panel-059669?style=for-the-badge)](https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/crm/)
[![English Site](https://img.shields.io/badge/Language-TR%20%7C%20EN-0f3868?style=for-the-badge)](https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/en/home/)
[![WordPress](https://img.shields.io/badge/CMS-WordPress%207.1.4-21759b?style=for-the-badge&logo=wordpress)](./wordpress/)

> **Öğrenci:** Kerem Aydın (`20251129063`)  
> **Ders:** İçerik Yönetim Sistemleri (Final Projesi) & Multimedya Uygulamaları  
> **Firma / Marka:** **PHD Teknoloji** — *"Right Choice Turkiye"*  
> **Konu:** **Ortopedik Cerrahi** (Uluslararası Sağlık Turizmi)  
> **İletişim Bilgileri (Kurumsal Kimlik):** `www.rightchoiceturkiye.com` · `info@rightchoiceturkiye.com` · `+90 (850) 777 00 22`

---

## 🌐 Canlı Yayın Bağlantıları

GitHub Pages statik barındırma altyapısı üzerinde **22 TR/EN sayfa** canlı olarak yayınlanmaktadır. İletişim formu, online randevu sistemi ve **5 modüllü Sağlık Turizmi CRM v3.0** paneli, istemci taraflı `static-demo.js` katmanı sayesinde PHP/MySQL olmadan da **`localStorage` üzerinden tam etkileşimli** çalışır:

- 🇹🇷 **Türkçe Anasayfa (Canlı):** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/
- 🇬🇧 **İngilizce Anasayfa (Canlı):** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/en/home/
- 📊 **Sağlık Turizmi CRM v3.0 Paneli (TR):** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/crm/
- 📊 **Health Tourism CRM v3.0 Portal (EN):** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/en/crm-portal/
- 📅 **Online Ücretsiz Randevu Sistemi:** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/randevu/
- 🎬 **Galeri & Tanıtım Videosu:** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/galeri/

> **Not:** Canlı demoda `/randevu/` veya `/iletisim/` üzerinden form gönderdiğinizde üretilen takip kodu (`PHD-2026-XXXX`) ile başvuru doğrudan tarayıcınızdaki CRM paneline (`/crm/`) düşer. CRM üst çubuğundaki **"🔄 Demo Verilerini Sıfırla"** düğmesi ile istediğiniz an başlangıç verilerine dönebilirsiniz.

---

## 📋 Proje Özeti ve Final Kriterlerine Uyum Tablosu

Bu proje, **İçerik Yönetim Sistemleri** dersi final yönergesindeki tüm kurallara birebir uyularak WordPress üzerinde geliştirilmiştir.

| Final Kriteri | Uygulanan Çözüm | Durum |
| :--- | :--- | :---: |
| **İYS / CMS Platformu** | WordPress (LocalWP: Nginx + PHP 8.2.29 + MySQL 8.4.0) | ✅ |
| **Çift Dil (TR/EN)** | **Polylang** eklentisi ile **tamamen manuel** çevrilip eşleştirilmiş sayfalar, yazılar, kategoriler, etiketler ve menüler | ✅ |
| **Otomatik Çeviri Yasağı** | GTranslate / Google Translate gibi hiçbir otomatik çeviri eklentisi kullanılmadı | ✅ |
| **Firma Adı & Slogan** | **PHD Teknoloji** — *"Right Choice Turkiye"* | ✅ |
| **Orijinal Logo & Kurumsal Kimlik** | `phd-logolar.psd` dosyasından çıkarılan şeffaf koyu/beyaz PNG logolar ve favicon | ✅ |
| **Seçilen Sağlık Turizmi Konusu** | **Ortopedik Cerrahi** (Robotik Diz/Kalça Protezi, 4K Artroskopi, Omurga & Skolyoz, El Mikrocerrahisi, Rehabilitasyon) | ✅ |
| **Zorunlu Sayfalar (TR & EN)** | Anasayfa, Kurumsal (tablo + listeler), Tıbbi Birimler, Doktorlar, Galeri (lightbox + video), Makaleler, İletişim (form + Google Maps) + **ek olarak Online Randevu & CRM Portalı** | ✅ |
| **Blog Makaleleri & Taksonomi** | Her dilde **2'şer özgün ortopedi makalesi**, gerçek WordPress **Kategori** ve **Etiket** ilişkileriyle | ✅ |
| **Responsive Tasarım** | Masaüstü, tablet ve mobil ekranlara tam uyumlu özel CSS Grid/Flexbox tema (`phd-orthopedics`) | ✅ |
| **Sağlık Turizmi CRM Sistemi** | 3 özel MySQL tablosu ve 5 modüle sahip tam etkileşimli özel eklenti (`phd-health-crm` v3.0.0) | ✅ |
| **Canlı Yayın & Belgeleme** | GitHub Pages (`/docs`) canlı statik ayna + gerçek WordPress kaynak kodu (`/wordpress`) + detaylı `README.md` | ✅ |

---

## 🛠️ Neyi, Nasıl ve Hangi Araçlarla Yaptık?

Projeyi sıfırdan yayına alana kadar izlediğimiz teknik adımlar aşağıdadır:

### 1. Yerel WordPress Altyapısı ve Marka Kimliği
- **LocalWP** ortamında Nginx (`1.26.1`), PHP (`8.2.29`), MySQL (`8.4.0`) ve **WordPress 7.1.4** kurulumu yapıldı (`localhost:10022`).
- `wp-config.php` dosyasındaki UTF-8 BOM sorunu temizlendi; `DB_HOST` ve `WP_HOME`/`WP_SITEURL` ayarları farklı port ve ortamlarda sorunsuz çalışması için dinamik hale getirildi.
- `phd-logolar.psd` dosyasındaki vektör/piksel katmanlar ayrıştırılarak şeffaf zeminli koyu logo (`phd-logo-dark.png`), beyaz logo (`phd-logo-white.png`) ve site ikonu (`phd-favicon.png`) üretildi.

### 2. Özel Responsive WordPress Teması (`phd-orthopedics`)
- Hazır tema bağımlılığı olmadan, tamamen projeye özgü **`wordpress/themes/phd-orthopedics/`** teması sıfırdan kodlandı.
- **Güvenli Kısa Kodlar (Shortcodes):** WordPress editörünün (`wp_kses_post`) `<iframe>` ve `<video><source>` etiketlerini silmesini kalıcı olarak önlemek amacıyla:
  - `[phd_articles_grid]` — Aktif Polylang diline göre makaleleri kategori ve etiket rozetleriyle listeler.
  - `[phd_google_map]` — Şişli / İstanbul konumunu gösteren etkileşimli Google Maps gömmesini oluşturur.
  - `[phd_promo_video]` — H.264/AAC formatındaki hastane tanıtım videosunu (`phd-orthopedics-promo.mp4`) güvenli şekilde oynatır.
- **Lightbox Galeri:** Harici ağır kütüphane gerektirmeyen hafif JavaScript lightbox modalı doğrudan tema altbilgisine (`footer.php`) entegre edildi.

### 3. Çift Dil Mimarisi (Polylang — TR/EN)
- Zorunlu **Polylang** eklentisi ile **Türkçe (varsayılan)** ve **İngilizce** dilleri tanımlandı.
- Hiçbir otomatik çeviri aracı kullanılmadan **8 sayfa + 2 makale** her iki dilde ayrı ayrı hazırlandı ve birbirine karşılık (translation link) olarak bağlandı.
- Kategoriler, etiketler ve üst/alt navigasyon menüleri TR ve EN için ayrı tanımlandı; üst çubuktaki dil değiştirici her sayfada doğrudan o sayfanın diğer dildeki karşılığına yönlendirir.

### 4. Özel İletişim & Online Randevu Eklentisi (`phd-contact-form`)
- Popüler form eklentilerindeki PHP 8.2/8.3 uyumluluk sorunlarından kaçınmak için **`wordpress/plugins/phd-contact-form/`** (v1.1.0) eklentisi geliştirildi.
- `[phd_contact_form]` (`/iletisim/` & `/en/contact/`) ve `[phd_appointment_form]` (`/randevu/` & `/en/appointment/`) kısa kodlarını sunar.
- Formlar Polylang aktif dilini otomatik algılar, `wp_nonce` güvenlik doğrulaması yapar, online randevularda benzersiz takip kodu (`PHD-2026-XXXX`) üretir ve **her başvuruyu anında CRM veritabanına (`wp_phd_crm_patients` + `wp_phd_crm_notes`) aktarır**.

### 5. 5 Modüllü Sağlık Turizmi CRM v3.0 (`phd-health-crm`)
- **`wordpress/plugins/phd-health-crm/`** (v3.0.0) eklentisi hem `/crm/` (ve `/en/crm-portal/`) adreslerinde bağımsız bir portal olarak hem de `wp-admin` içinde **PHD Sağlık CRM** menüsü altında çalışır.
- **3 Özel MySQL Tablosu:**
  1. `wp_phd_crm_patients` — Hasta kimlik, tedavi, cerrah, uçuş, 5★ otel, VIP transfer, paket/ödeme ve referans bilgileri.
  2. `wp_phd_crm_notes` — WhatsApp, telefon, e-posta ve web formu görüşme geçmişi.
  3. `wp_phd_crm_tasks` — Personel görev atamaları ve öncelik takibi.
- **5 Ana Modül:**
  1. **Ana Yönetim Paneli (Executive Dashboard):** Aktif hasta sayısı, toplam ciro (€), planlı ameliyatlar, açık görevler, aylık gelir grafiği, satış hunisi, cerrah performansı ve ülke dağılımı.
  2. **Hasta Yönetimi + WhatsApp + Teklif PDF:** Anlık arama ve aşama/doktor filtresi, tam ekleme/düzenleme/silme (CRUD), hazır İngilizce/Türkçe şablonlu WhatsApp sohbet geçmişi ve **yazdırılabilir resmi Proforma Tedavi Planı & Teklif PDF**.
  3. **Sürükle-Bırak (Drag & Drop) Kanban Panosu:** *Yeni Talep → Teklif Gönderildi → Uçuş & Vize → Ameliyat Planlandı → Taburcu Edildi* sütunları arasında fareyle kart taşıma ve canlı toplam tutar güncellemesi.
  4. **Takvim, Uçuş, Otel & Görevler:** **Aralık 2026** görsel ameliyat/uçuş takvimi, personel görev kontrol listesi ve değiştirilebilir canlı VIP Mercedes Vito transfer durumları.
  5. **Ödeme Defteri, Referans & Turquality Teşvik Hesaplayıcı:** Parçalı tahsilat ekleme, acente referans primi (**%10**) hesabı, **5448 → 10962** sayılı karar kapsamında etkileşimli **Turquality Devlet Teşviki Hesaplayıcı** ve Türkçe karakter uyumlu (UTF-8 BOM) **Excel/CSV dışa aktarım**.

### 6. Görsel, Tanıtım Videosu & Multimedya Animasyon Pipeline'ı
- Hastane dış cephesi, robotik ortopedi ameliyathanesi, artroskopi, omurga cerrahisi, fizik tedavi/rehabilitasyon, VIP hasta süiti görselleri ve 4 uzman doktor portresi yüksek çözünürlüklü olarak üretilip `wp-content/uploads/phd/` klasörüne optimize edilerek yerleştirildi.
- **Site İçi Tanıtım Videosu (`phd-orthopedics-promo.mp4`):** FFmpeg kullanılarak `yuv420p`, `1280×720`, `25 fps`, H.264 video + AAC stereo ses formatında 21 saniyelik (`1.65 MB`) hızlı yüklenen tanıtım filmi oluşturuldu.
- **Multimedya Uygulamaları Dersi Animasyon Filmi:** Aynı sağlık turizmi konseptiyle **HyperFrames** ve **Google Flow (Veo 3.1 Lite)** klipleri birleştirilerek **92 saniyelik (`1:32`, `1920×1080`, `30 fps`, `139.3 MB`)** sinematik bir tanıtım animasyonu kurgulandı. *(GitHub'ın 100 MB dosya boyutu sınırı nedeniyle 139.3 MB'lık ana film bu depoya eklenmemiş, site içi 1.65 MB'lık HD tanıtım videosu dahil edilmiştir.)*

### 7. GitHub Pages Canlı Yayın Mimarisi (`docs/` + `static-demo.js`)
GitHub Pages yalnızca statik HTML/CSS/JS dosyalarını barındırdığı için projede **çift katmanlı bir yapı** kurduk:
- **`/wordpress` klasörü:** Gerçek PHP/MySQL WordPress teması, iki özel eklenti ve güncel `local.sql` veritabanı yedeğini içerir (WordPress çekirdek dosyaları ve gizli `wp-config.php` dahil edilmemiştir).
- **`/docs` klasörü (GitHub Pages kaynağı):** Özel Node.js tarayıcı/dönüştürücü betiğiyle canlı `localhost:10022` üzerindeki **22 TR/EN sayfa** eksiksiz dışa aktarıldı; tüm URL'ler `/phd-teknoloji-ortopedi/...` alt yoluna göre yeniden yazıldı ve sıfır kırık bağlantı / sıfır `localhost` kalıntısı doğrulandı.
- **`docs/assets/static-demo.js`:** Canlı demoda `/iletisim/`, `/randevu/`, `/crm/` ve İngilizce karşılıklarındaki form gönderimleri, Kanban sürükle-bırak, WhatsApp mesajları, hasta CRUD, görevler, tahsilat ve Excel/CSV indirme işlemlerini `fetch` interceptor + `localStorage` ile kesintisiz çalıştırır.

---

## 📸 Sayfa ve Modül Ekran Görüntüleri

| Türkçe Anasayfa | İngilizce Anasayfa (Polylang EN) |
| :---: | :---: |
| ![Anasayfa TR](screenshots/anasayfa.png) | ![Home EN](screenshots/en-home.png) |

| Kurumsal | Tıbbi Birimler |
| :---: | :---: |
| ![Kurumsal](screenshots/kurumsal.png) | ![Tıbbi Birimler](screenshots/tibbi-birimler.png) |

| Uzman Doktorlar | Galeri & Lightbox |
| :---: | :---: |
| ![Doktorlar](screenshots/doktorlar.png) | ![Galeri](screenshots/galeri.png) |

| Makaleler (Kategori & Etiketli) | İletişim Formu & Google Maps |
| :---: | :---: |
| ![Makaleler](screenshots/makaleler.png) | ![İletişim](screenshots/iletisim.png) |

### Sağlık Turizmi CRM v3.0 Ekranları

| 1. Ana Yönetim Paneli (Dashboard) | 2. WhatsApp Sohbet & Şablonlar |
| :---: | :---: |
| ![CRM Dashboard](screenshots/crm-dashboard.png) | ![CRM WhatsApp](screenshots/crm-whatsapp.png) |

| 3. Sürükle-Bırak Kanban Panosu | 4. Aralık 2026 Takvim & Görevler |
| :---: | :---: |
| ![CRM Kanban](screenshots/crm-kanban.png) | ![CRM Takvim](screenshots/crm-calendar.png) |

| 5. Turquality Teşvik & Finans Defteri | Yazdırılabilir Proforma Teklif PDF |
| :---: | :---: |
| ![CRM Finans](screenshots/crm-finance.png) | ![CRM Proforma Teklif](screenshots/crm-quote.png) |

---

## 📂 Klasör Yapısı

```text
phd-teknoloji-ortopedi/
├── .gitignore
├── README.md                                  # Detaylı proje dokümantasyonu ("Neyi Nasıl Yaptık?")
├── docs/                                      # GitHub Pages canlı statik yayın kökü
│   ├── .nojekyll
│   ├── index.html                             # TR Anasayfa
│   ├── kurumsal/, tibbi-birimler/, doktorlar/
│   ├── galeri/, makaleler/, iletisim/, randevu/, crm/
│   ├── en/                                    # Polylang EN karşılık sayfaları & /en/crm-portal/
│   ├── assets/
│   │   └── static-demo.js                     # Form & CRM v3.0 için localStorage canlı demo katmanı
│   └── wp-content/
│       ├── themes/phd-orthopedics/style.css   # Ana tema stilleri
│       └── uploads/phd/                       # Logolar, hastane & doktor görselleri, 1.65 MB tanıtım videosu
├── screenshots/                               # README içinde gömülü 14 ekran görüntüsü
└── wordpress/                                 # Gerçek WordPress kaynak kodu ve veritabanı yedeği
    ├── themes/
    │   └── phd-orthopedics/                   # Özel responsive tema (PHP/CSS)
    ├── plugins/
    │   ├── phd-contact-form/                  # İletişim & online randevu eklentisi
    │   └── phd-health-crm/                    # 5 modüllü Sağlık Turizmi CRM v3.0 eklentisi
    └── sql/
        └── local.sql                          # MySQL veritabanı yedeği (15 tablo — CRM tabloları dahil)
```

---

## 💻 Yerel WordPress Kurulumu

Tam PHP/MySQL WordPress sürümünü kendi bilgisayarınızda çalıştırmak için:

1. **LocalWP** (veya XAMPP/Laragon) ile yeni bir WordPress sitesi oluşturun (Önerilen: PHP `8.2+`, MySQL `8.0+`).
2. Bu depodaki dosyaları sitenizin `wp-content/` dizinine kopyalayın:
   - `wordpress/themes/phd-orthopedics/` → `wp-content/themes/phd-orthopedics/`
   - `wordpress/plugins/phd-contact-form/` → `wp-content/plugins/phd-contact-form/`
   - `wordpress/plugins/phd-health-crm/` → `wp-content/plugins/phd-health-crm/`
   - `docs/wp-content/uploads/phd/` → `wp-content/uploads/phd/`
3. `wordpress/sql/local.sql` dosyasını veritabanına içe aktarın (Adminer / phpMyAdmin veya `mysql` CLI ile).
   - Site URL'sini kendi yerel adresinize göre güncelleyin (gerekirse `wp search-replace 'http://localhost:10022' 'http://yeni-adresiniz'`).
4. WordPress yönetim panelinden (`/wp-admin/`):
   - **Polylang** eklentisini kurup etkinleştirin.
   - `phd-orthopedics` temasını ve `phd-contact-form` + `phd-health-crm` eklentilerini etkinleştirin.
   - **Ayarlar → Kalıcı Bağlantılar** bölümünden *Yazı İsmi* seçeneğini kaydedin.
   - **Yerel test yönetici bilgileri:** `admin` / `admin` *(gerçek sunucu ortamına alırken şifreyi mutlaka değiştirin)*.

---

## 👤 Hazırlayan

**Kerem Aydın** — Öğrenci No: `20251129063`  
GitHub: [@keremaydn555-glitch](https://github.com/keremaydn555-glitch)
