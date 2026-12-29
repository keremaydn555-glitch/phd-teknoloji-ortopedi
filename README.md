# PHD Teknoloji — "Right Choice Turkiye" Özel CMS Ortopedik Cerrahi Sağlık Turizmi Web Sitesi & CRM v3.0

[![Canlı Site — GitHub Pages](https://img.shields.io/badge/Canlı%20Site-GitHub%20Pages-0284c7?style=for-the-badge&logo=github)](https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/)
[![Özel CMS Paneli](https://img.shields.io/badge/Özel%20CMS%20Paneli-%2Fadmin%2F-0f3868?style=for-the-badge)](https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/admin/)
[![Canlı CRM v3.0](https://img.shields.io/badge/Sağlık%20CRM%20v3.0-Canlı%20Panel-059669?style=for-the-badge)](https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/crm/)

> **Öğrenci:** Kerem Aydın (`20251129063`)  
> **Ders:** İçerik Yönetim Sistemleri (MBIL 215) — Final Projesi  
> **Öğretim Görevlisi:** Erokan Canbazoğlu  
> **Firma / Marka:** **PHD Teknoloji** — *"Right Choice Turkiye"*  
> **Konu:** **Sağlık Turizmi → Ortopedik Cerrahi**  
> **Altyapı:** **%100 Özel CMS (Hazır CMS kullanılmamıştır — HTML5 / CSS3 RWD / Vanilla ES6+ JavaScript / JSON / `localStorage`)**  
> **İletişim (Kurumsal Kimlik):** `www.rightchoiceturkiye.com` · `info@rightchoiceturkiye.com` · `+90 (850) 777 00 22`

---

## 🌐 Canlı Yayın Bağlantıları

- 🇹🇷 **Türkçe Anasayfa:** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/
- 🇬🇧 **İngilizce Anasayfa (Manuel Çift Dil):** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/en/home/
- ⚙️ **Özel CMS Yönetim Paneli (`/admin/`):** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/admin/
- 📊 **Sağlık Turizmi CRM v3.0 (TR):** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/crm/
- 📊 **Health Tourism CRM v3.0 (EN):** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/en/crm-portal/
- 📅 **Online Ücretsiz Randevu Sistemi:** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/randevu/
- 🎬 **Galeri & Tanıtım Videosu:** https://keremaydn555-glitch.github.io/phd-teknoloji-ortopedi/galeri/

---

## 🧩 Kullanılan Teknolojiler ve Yapay Zekâ Araçları

Bu projede **hiçbir hazır CMS kullanılmamıştır**. Tamamı sıfırdan kurgulanmış modern istemci taraflı özel içerik yönetim mimarisi:

| Katman | Teknoloji / Araç |
| :--- | :--- |
| **Arayüz & Responsive Tasarım** | HTML5, CSS3 (Grid / Flexbox — Masaüstü, Tablet, Mobil RWD) |
| **Özel CMS Veri Motoru** | `docs/data/cms-seed.json` + `docs/assets/js/cms-runtime.js` (`localStorage` canlı senkron) |
| **Özel CMS Yönetim Paneli** | `docs/admin/index.html` + `docs/assets/js/cms-admin.js` (6 modüllü dashboard, CRUD, JSON yedek/geri yükle) |
| **Sağlık Turizmi CRM v3.0** | `docs/assets/js/crm-engine.js` (5 modül, Kanban sürükle-bırak, WhatsApp şablonları, Proforma Teklif PDF, Turquality hesaplayıcı, Excel/CSV dışa aktarım) |
| **Çoklu Dil Sistemi** | Manuel eşleştirilmiş **11 TR + 11 EN** sayfa çifti ve dil değiştirici (otomatik çeviri eklentisi yok) |
| **Medya & Video** | AI görsel üretimi (hastane/birim ve doktor portreleri), FFmpeg (`phd-orthopedics-promo.mp4` HD 21 sn) |
| **Barındırma & Yayın** | GitHub Pages (HTTPS • `/docs` kaynağı) |

---

## ⚙️ Özel CMS Yönetim Paneli Modülleri (`/admin/`)

Yönetim paneline tek tıkla **Demo Yönetici Girişi** ile erişilebilir (kullanıcı adı/şifre gerektirmez):

1. **Genel Bakış (Dashboard):** Yayınlanan sayfa sayısı (`22`), makale, doktor, medya dosyası ve canlı CRM hasta sayısı KPI kartları; JSON yedek indir / geri yükle ve varsayılana sıfırla.
2. **Site Ayarları & Sayfa Editörü (TR/EN):** Slogan, üst bant duyurusu, TR/EN Hero başlığı & açıklaması, telefon, e-posta ve adres düzenlemesi *(kaydettiğiniz an canlı sayfalara yansır)* + 22 sayfalık TR/EN sayfa haritası.
3. **Makale Yönetimi (CRUD):** Türkçe ve İngilizce blog yazıları için kategori ve etiket destekli ekleme, düzenleme ve silme *(yeni makaleler `/makaleler/` ve `/en/articles/` üzerinde canlı görünür ve modal okuyucu ile açılır)*.
4. **Uzman Doktorlar (CRUD):** Cerrah profillerini ekleme, düzenleme, silme *(canlı `/doktorlar/` sayfasıyla senkronize)*.
5. **Medya & Galeri Kütüphanesi:** `docs/assets/media/` altındaki tüm 14 görsel/video varlığının önizlemesi + `/galeri/` sayfasına yeni öğe ekleme.
6. **Gelen Formlar & CRM Köprüsü:** `/iletisim/` ve `/randevu/` üzerinden gönderilen hasta taleplerinin canlı listesi ve doğrudan CRM v3.0 bağlantısı.

---

## 📸 Ekran Görüntüleri

### Özel CMS v1.0 Yönetim Paneli (`/admin/`)

| 1. Genel Bakış (Dashboard) | 2. Site Ayarları & Çift Dil Editör |
| :---: | :---: |
| ![CMS Dashboard](screenshots/cms-admin-dashboard.png) | ![CMS Ayarlar & Sayfalar](screenshots/cms-admin-pages.png) |

| 5. Medya & Galeri Kütüphanesi (14 Dosya) | Canlı TR Anasayfa (`CMS Paneli` Entegreli) |
| :---: | :---: |
| ![CMS Medya Kütüphanesi](screenshots/cms-admin-media.png) | ![Anasayfa TR](screenshots/anasayfa.png) |

### Web Sitesi Sayfaları

| İngilizce Anasayfa (Çift Dil EN) | Kurumsal |
| :---: | :---: |
| ![Home EN](screenshots/en-home.png) | ![Kurumsal](screenshots/kurumsal.png) |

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
├── README.md
├── screenshots/                               # Dokümantasyon ekran görüntüleri
└── docs/                                      # GitHub Pages canlı yayın kökü (%100 Özel CMS)
    ├── .nojekyll
    ├── index.html                             # TR Anasayfa
    ├── admin/index.html                       # Özel CMS v1.0 Yönetim Paneli (/admin/)
    ├── crm/index.html                         # Sağlık Turizmi CRM v3.0 (TR)
    ├── kurumsal/, tibbi-birimler/, doktorlar/
    ├── galeri/, makaleler/, iletisim/, randevu/
    ├── en/                                    # İngilizce sayfa çiftleri & /en/crm-portal/
    ├── data/
    │   └── cms-seed.json                      # Başlangıç CMS veri tabanı (JSON)
    └── assets/
        ├── css/main.css                       # Responsive kurumsal tema stilleri
        ├── js/
        │   ├── cms-runtime.js                 # Canlı sayfa hidrasyonu & makale okuyucu
        │   ├── cms-admin.js                   # 6 modüllü özel CMS panel motoru
        │   └── crm-engine.js                  # Form, randevu & CRM v3.0 motoru
        └── media/                             # Logolar, doktor/hastane görselleri & 21 sn HD video
```

---

## 👤 Hazırlayan

**Kerem Aydın** — Öğrenci No: `20251129063`  
Ders: İçerik Yönetim Sistemleri (MBIL 215) — Öğr. Gör. Erokan Canbazoğlu  
GitHub: [@keremaydn555-glitch](https://github.com/keremaydn555-glitch)
