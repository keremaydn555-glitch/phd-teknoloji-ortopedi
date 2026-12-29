(function () {
  'use strict';

  const BASE = '/phd-teknoloji-ortopedi';
  const CMS_KEY = 'phd_custom_cms_v1';
  const AUTH_KEY = 'phd_custom_cms_auth';
  const AUTH_USER_KEY = 'phd_custom_cms_user';
  const VALID_USER = 'admin';
  const VALID_PASS = 'phd2026';
  const CRM_KEY = 'phd_crm_static_v3';

  let cms = null;

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showToast(msg) {
    const t = document.getElementById('cmsToast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 2600);
  }

  function safeStorageGet(store, key) {
    try {
      return store.getItem(key);
    } catch {
      return null;
    }
  }

  function safeStorageSet(store, key, val) {
    try {
      store.setItem(key, val);
    } catch {}
  }

  function safeStorageRemove(store, key) {
    try {
      store.removeItem(key);
    } catch {}
  }

  function getDefaultFallbackCms() {
    return {
      settings: {
        brandName: 'PHD Teknoloji',
        slogan: 'Right Choice Turkiye',
        domain: 'www.rightchoiceturkiye.com',
        phone: '+90 (850) 777 00 22',
        email: 'info@rightchoiceturkiye.com',
        address: 'Şişli / İstanbul',
        tr: { topbarNotice: '', heroTitle: '', heroSubtitle: '' },
        en: { topbarNotice: '', heroTitle: '', heroSubtitle: '' },
      },
      pages: [],
      articles: [],
      doctors: [],
      media: [],
      customGallery: [],
    };
  }

  function saveCms() {
    cms.updatedAt = new Date().toISOString();
    safeStorageSet(localStorage, CMS_KEY, JSON.stringify(cms));
  }

  async function loadInitialCms() {
    try {
      const raw = safeStorageGet(localStorage, CMS_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && parsed.settings && Array.isArray(parsed.pages)) {
          return parsed;
        }
      }
    } catch {}

    const stamp = Date.now();
    const candidates = [
      `../data/cms-seed.json?v=${stamp}`,
      `${BASE}/data/cms-seed.json?v=${stamp}`,
    ];
    for (const url of candidates) {
      try {
        const res = await fetch(url);
        if (!res.ok) continue;
        const seed = await res.json();
        if (seed && seed.settings && Array.isArray(seed.pages)) {
          safeStorageSet(localStorage, CMS_KEY, JSON.stringify(seed));
          return seed;
        }
      } catch {}
    }

    return getDefaultFallbackCms();
  }

  function loadCrmPatients() {
    try {
      const raw = safeStorageGet(localStorage, CRM_KEY);
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed.patients) ? parsed.patients : [];
    } catch {
      return [];
    }
  }

  window.switchCmsTab = function (tabId) {
    document.querySelectorAll('.cms-tab').forEach((el) => el.classList.remove('active'));
    document.querySelectorAll('.cms-nav-btn').forEach((b) => {
      b.classList.toggle('active', b.getAttribute('data-tab') === tabId);
    });
    const pane = document.getElementById('tab-' + tabId);
    if (pane) pane.classList.add('active');
    try {
      window.location.hash = tabId;
    } catch {}
  };

  function renderDashboardAndPills() {
    const crmList = loadCrmPatients();
    document.getElementById('pillPages').textContent = cms.pages.length;
    document.getElementById('pillArticles').textContent = cms.articles.length;
    document.getElementById('pillDoctors').textContent = cms.doctors.length;
    document.getElementById('pillMedia').textContent = cms.media.length;
    document.getElementById('pillLeads').textContent = crmList.length;

    document.getElementById('kpiPages').textContent = cms.pages.length;
    document.getElementById('kpiArticles').textContent = cms.articles.length;
    document.getElementById('kpiDoctors').textContent = cms.doctors.length;
    document.getElementById('kpiMedia').textContent = cms.media.length;
    document.getElementById('kpiCrmSync').textContent = crmList.length
      ? `CRM Senkronize: ${crmList.length} aktif hasta`
      : 'CRM Portalına bağlı (örnek veriler hazır)';
  }

  function renderSettings() {
    const s = cms.settings;
    document.getElementById('set_brand').value = s.brandName || '';
    document.getElementById('set_slogan').value = s.slogan || '';
    document.getElementById('set_domain').value = s.domain || '';
    document.getElementById('set_phone').value = s.phone || '';
    document.getElementById('set_email').value = s.email || '';
    document.getElementById('set_address').value = s.address || '';
    document.getElementById('set_tr_notice').value = s.tr?.topbarNotice || '';
    document.getElementById('set_tr_hero_title').value = s.tr?.heroTitle || '';
    document.getElementById('set_tr_hero_sub').value = s.tr?.heroSubtitle || '';
    document.getElementById('set_en_notice').value = s.en?.topbarNotice || '';
    document.getElementById('set_en_hero_title').value = s.en?.heroTitle || '';
    document.getElementById('set_en_hero_sub').value = s.en?.heroSubtitle || '';

    document.getElementById('pagesCountBadge').textContent = `${cms.pages.length} Sayfa`;
    const tbody = document.querySelector('#cmsPagesTable tbody');
    tbody.innerHTML = cms.pages
      .map(
        (pg, i) => `
      <tr>
        <td>${i + 1}</td>
        <td><span class="cms-badge ${pg.lang === 'en' ? 'b-en' : 'b-tr'}">${pg.lang.toUpperCase()}</span></td>
        <td><strong>${esc(pg.title)}</strong></td>
        <td><code>${esc(pg.route)}</code></td>
        <td>${esc(pg.type)}</td>
        <td><span class="cms-badge b-ok">${esc(pg.status)}</span></td>
        <td><a class="cms-btn cms-btn-ghost cms-btn-sm" href="${esc(pg.route)}" target="_blank">Canlı Gör ↗</a></td>
      </tr>`
      )
      .join('');
  }

  function renderArticles() {
    const filter = document.getElementById('articleLangFilter').value;
    const list = cms.articles.filter((a) => !filter || a.lang === filter);
    const tbody = document.querySelector('#cmsArticlesTable tbody');
    tbody.innerHTML = list
      .map(
        (a) => `
      <tr>
        <td><span class="cms-badge ${a.lang === 'en' ? 'b-en' : 'b-tr'}">${a.lang.toUpperCase()}</span></td>
        <td><img src="${esc(a.image)}" alt="" style="width:72px;height:46px;object-fit:cover;border-radius:8px;"></td>
        <td>
          <strong>${esc(a.title)}</strong>
          ${a.isCustom ? ' <span class="cms-badge b-ok">Yeni</span>' : ''}
          <div style="font-size:0.76rem;color:#64748b;margin-top:3px;">${esc((a.excerpt || '').slice(0, 95))}...</div>
        </td>
        <td><span class="cms-badge b-cyan">${esc(a.category)}</span></td>
        <td style="font-size:0.76rem;color:#475569;">${(a.tags || []).map((t) => '#' + esc(t)).join(', ')}</td>
        <td style="font-size:0.8rem;">${esc(a.author || '-')}</td>
        <td style="white-space:nowrap;">
          <button type="button" class="cms-btn cms-btn-ghost cms-btn-sm" onclick="openArticleModal(${a.id})">✏️</button>
          <button type="button" class="cms-btn cms-btn-danger cms-btn-sm" onclick="deleteCmsArticle(${a.id})">🗑️</button>
        </td>
      </tr>`
      )
      .join('');
  }

  window.openArticleModal = function (id) {
    document.getElementById('cmsArticleForm').reset();
    if (!id) {
      document.getElementById('art_id').value = '';
      document.getElementById('artModalTitle').textContent = '+ Yeni Makale Yayınla';
    } else {
      const a = cms.articles.find((x) => x.id === id);
      if (!a) return;
      document.getElementById('artModalTitle').textContent = '✏️ Makaleyi Düzenle';
      document.getElementById('art_id').value = a.id;
      document.getElementById('art_lang').value = a.lang;
      document.getElementById('art_cat').value = a.category || '';
      document.getElementById('art_title').value = a.title || '';
      document.getElementById('art_author').value = a.author || '';
      document.getElementById('art_image').value = a.image || `${BASE}/assets/media/robotic-ortho-surgery.jpg`;
      document.getElementById('art_tags').value = (a.tags || []).join(', ');
      document.getElementById('art_excerpt').value = a.excerpt || '';
      document.getElementById('art_content').value = a.content || '';
    }
    document.getElementById('cmsArticleModal').classList.add('open');
  };

  window.deleteCmsArticle = function (id) {
    if (!confirm('Bu makaleyi silmek istediğinize emin misiniz?')) return;
    cms.articles = cms.articles.filter((x) => x.id !== id);
    saveCms();
    renderAll();
    showToast('✓ Makale silindi');
  };

  function renderDoctors() {
    const grid = document.getElementById('cmsDoctorsGrid');
    grid.innerHTML = cms.doctors
      .map(
        (d) => `
      <div class="cms-media-card">
        <div class="cms-media-thumb" style="height:210px;">
          <img src="${esc(d.image)}" alt="${esc(d.name)}" style="object-position:top center;">
        </div>
        <div class="cms-media-body" style="display:flex;flex-direction:column;gap:6px;flex:1;">
          <span class="cms-badge b-cyan" style="align-self:flex-start;">${esc(d.experience || '-')}</span>
          <strong style="font-size:0.95rem;color:#071e3d;">${esc(d.name)}</strong>
          <div style="font-size:0.78rem;color:#0284c7;font-weight:700;">${esc(d.title_tr)}</div>
          <div style="font-size:0.75rem;color:#64748b;">${esc(d.education || '')}</div>
          <div style="margin-top:auto;padding-top:8px;display:flex;gap:6px;">
            <button type="button" class="cms-btn cms-btn-ghost cms-btn-sm" onclick="openDoctorModal(${d.id})">✏️ Düzenle</button>
            <button type="button" class="cms-btn cms-btn-danger cms-btn-sm" onclick="deleteCmsDoctor(${d.id})">🗑️</button>
          </div>
        </div>
      </div>`
      )
      .join('');
  }

  window.openDoctorModal = function (id) {
    document.getElementById('cmsDoctorForm').reset();
    if (!id) {
      document.getElementById('doc_id').value = '';
      document.getElementById('docModalTitle').textContent = '+ Yeni Uzman Doktor Ekle';
    } else {
      const d = cms.doctors.find((x) => x.id === id);
      if (!d) return;
      document.getElementById('docModalTitle').textContent = '✏️ Doktor Bilgilerini Düzenle';
      document.getElementById('doc_id').value = d.id;
      document.getElementById('doc_name').value = d.name || '';
      document.getElementById('doc_exp').value = d.experience || '';
      document.getElementById('doc_title_tr').value = d.title_tr || '';
      document.getElementById('doc_title_en').value = d.title_en || '';
      document.getElementById('doc_edu').value = d.education || '';
      document.getElementById('doc_langs').value = d.languages || '';
      document.getElementById('doc_img').value = d.image || `${BASE}/assets/media/doctor-1.jpg`;
      document.getElementById('doc_spec_tr').value = d.specialty_tr || '';
    }
    document.getElementById('cmsDoctorModal').classList.add('open');
  };

  window.deleteCmsDoctor = function (id) {
    if (!confirm('Bu doktor kaydını silmek istediğinize emin misiniz?')) return;
    cms.doctors = cms.doctors.filter((x) => x.id !== id);
    saveCms();
    renderAll();
    showToast('✓ Doktor kaydı silindi');
  };

  function renderMedia() {
    const sel = document.getElementById('gal_url');
    sel.innerHTML = cms.media
      .filter((m) => m.type === 'image')
      .map((m) => `<option value="${esc(m.url)}">${esc(m.title)}</option>`)
      .join('');

    document.getElementById('mediaCountBadge').textContent = `${cms.media.length} Dosya`;
    const customWrap = document.getElementById('cmsCustomGalleryWrap');
    if (customWrap) {
      const customList = Array.isArray(cms.customGallery) ? cms.customGallery : [];
      if (!customList.length) {
        customWrap.innerHTML = '';
      } else {
        customWrap.innerHTML = `
          <div style="font-size:0.8rem;font-weight:800;color:var(--navy-dark);margin-bottom:8px;">Eklenen Galeri Öğeleri (${customList.length})</div>
          <div class="cms-grid-4">
            ${customList
              .map(
                (item, idx) => `
              <div class="cms-media-card">
                <div class="cms-media-thumb" style="height:105px;">
                  <img src="${esc(item.url)}" alt="${esc(item.title)}" loading="lazy">
                </div>
                <div class="cms-media-body" style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                  <div style="min-width:0;">
                    <strong style="display:block;font-size:0.78rem;color:#071e3d;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(item.title)}</strong>
                    <div style="font-size:0.7rem;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(item.desc || '')}</div>
                  </div>
                  <button type="button" class="cms-btn cms-btn-danger cms-btn-sm" onclick="deleteCustomGalleryItem(${idx})">🗑️</button>
                </div>
              </div>`
              )
              .join('')}
          </div>`;
      }
    }

    const grid = document.getElementById('cmsMediaGrid');
    grid.innerHTML = cms.media
      .map(
        (m) => `
      <div class="cms-media-card">
        <div class="cms-media-thumb">
          ${
            m.type === 'video'
              ? `<video src="${esc(m.url)}" controls preload="metadata"></video>`
              : `<img src="${esc(m.url)}" alt="${esc(m.title)}" loading="lazy">`
          }
        </div>
        <div class="cms-media-body">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
            <span class="cms-badge ${m.type === 'video' ? 'b-tr' : 'b-cyan'}">${esc(m.category)}</span>
            <span style="font-size:0.72rem;color:#64748b;">${m.sizeKB} KB</span>
          </div>
          <strong style="display:block;color:#071e3d;font-size:0.8rem;">${esc(m.title)}</strong>
          <div style="font-size:0.71rem;color:#64748b;word-break:break-all;margin-top:2px;">${esc(m.filename)}</div>
        </div>
      </div>`
      )
      .join('');
  }

  function renderLeads() {
    const list = loadCrmPatients();
    const tbody = document.querySelector('#cmsLeadsTable tbody');
    if (!list.length) {
      tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;color:#64748b;padding:24px;">Henüz tarayıcıda kaydedilmiş form başvurusu yok. <a href="${BASE}/crm/" style="color:#0284c7;font-weight:700;">CRM Panelini açarak</a> başlangıç hasta dosyalarını görebilir veya <a href="${BASE}/randevu/" style="color:#0284c7;font-weight:700;">Online Randevu</a> formundan test başvurusu gönderebilirsiniz.</td></tr>`;
      return;
    }
    tbody.innerHTML = list
      .map(
        (p) => `
      <tr>
        <td><strong>${esc(p.patient_code)}</strong></td>
        <td><strong>${esc(p.full_name)}</strong></td>
        <td>${esc(p.country)}</td>
        <td>${esc(p.treatment)}</td>
        <td>${esc(p.doctor)}</td>
        <td><span class="cms-badge b-cyan">${esc(p.stage)}</span></td>
        <td style="font-size:0.78rem;color:#64748b;">${esc(p.referral_source)}</td>
      </tr>`
      )
      .join('');
  }

  function renderAll() {
    renderDashboardAndPills();
    renderSettings();
    renderArticles();
    renderDoctors();
    renderMedia();
    renderLeads();
  }

  let cmsReadyPromise = null;

  async function showApp() {
    if (!cms && cmsReadyPromise) {
      cms = await cmsReadyPromise;
    }
    if (!cms) {
      cms = getDefaultFallbackCms();
    }
    document.getElementById('cmsLoginView').style.display = 'none';
    document.getElementById('cmsAppShell').classList.add('active');
    renderAll();
    if (window.location.hash) {
      const h = window.location.hash.replace('#', '');
      if (document.getElementById('tab-' + h)) window.switchCmsTab(h);
    }
  }

  function initAdmin() {
    // Load CMS data in the background so login buttons are always interactive immediately
    cmsReadyPromise = loadInitialCms().then((data) => {
      cms = data;
      return data;
    });

    // Wire sidebar navigation
    document.querySelectorAll('.cms-nav-btn').forEach((btn) => {
      btn.addEventListener('click', () => window.switchCmsTab(btn.getAttribute('data-tab')));
    });

    // Login / Logout
    const loginForm = document.getElementById('cmsLoginForm');
    const loginCard = document.querySelector('.cms-login-card');
    const loginUser = document.getElementById('login_user');
    const loginPass = document.getElementById('login_pass');
    const loginError = document.getElementById('loginError');
    const btnTogglePass = document.getElementById('btnTogglePass');
    const btnFillDemo = document.getElementById('btnFillDemo');
    const btnLoginSubmit = document.getElementById('btnLoginSubmit');

    btnTogglePass.addEventListener('click', () => {
      const isHidden = loginPass.type === 'password';
      loginPass.type = isHidden ? 'text' : 'password';
      btnTogglePass.textContent = isHidden ? '🙈' : '👁️';
    });

    btnFillDemo.addEventListener('click', () => {
      loginUser.value = VALID_USER;
      loginPass.value = VALID_PASS;
      loginError.style.display = 'none';
      loginError.textContent = '';
      btnLoginSubmit.focus();
    });

    loginForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const user = loginUser.value.trim();
      const pass = loginPass.value;
      if (user.toLowerCase() === VALID_USER && pass === VALID_PASS) {
        loginError.style.display = 'none';
        loginError.textContent = '';
        loginPass.value = '';
        loginPass.type = 'password';
        btnTogglePass.textContent = '👁️';
        safeStorageSet(sessionStorage, AUTH_KEY, '1');
        safeStorageSet(sessionStorage, AUTH_USER_KEY, user);
        const origText = btnLoginSubmit.textContent;
        if (!cms) {
          btnLoginSubmit.disabled = true;
          btnLoginSubmit.textContent = 'Yükleniyor...';
        }
        try {
          await showApp();
        } finally {
          btnLoginSubmit.disabled = false;
          btnLoginSubmit.textContent = origText;
        }
      } else {
        loginError.textContent = 'Hatalı kullanıcı adı veya şifre. Lütfen tekrar deneyin.';
        loginError.style.display = 'block';
        loginCard.classList.remove('shake');
        void loginCard.offsetWidth;
        loginCard.classList.add('shake');
        loginPass.value = '';
        loginPass.focus();
      }
    });

    document.getElementById('btnLogout').addEventListener('click', () => {
      safeStorageRemove(sessionStorage, AUTH_KEY);
      safeStorageRemove(sessionStorage, AUTH_USER_KEY);
      loginForm.reset();
      loginPass.type = 'password';
      btnTogglePass.textContent = '👁️';
      loginError.style.display = 'none';
      loginError.textContent = '';
      document.getElementById('cmsAppShell').classList.remove('active');
      document.getElementById('cmsLoginView').style.display = 'flex';
    });

    // Settings form submit
    document.getElementById('cmsSettingsForm').addEventListener('submit', (e) => {
      e.preventDefault();
      cms.settings = {
        brandName: document.getElementById('set_brand').value.trim(),
        slogan: document.getElementById('set_slogan').value.trim(),
        domain: document.getElementById('set_domain').value.trim(),
        phone: document.getElementById('set_phone').value.trim(),
        email: document.getElementById('set_email').value.trim(),
        address: document.getElementById('set_address').value.trim(),
        tr: {
          topbarNotice: document.getElementById('set_tr_notice').value.trim(),
          heroTitle: document.getElementById('set_tr_hero_title').value.trim(),
          heroSubtitle: document.getElementById('set_tr_hero_sub').value.trim(),
        },
        en: {
          topbarNotice: document.getElementById('set_en_notice').value.trim(),
          heroTitle: document.getElementById('set_en_hero_title').value.trim(),
          heroSubtitle: document.getElementById('set_en_hero_sub').value.trim(),
        },
      };
      saveCms();
      showToast('✓ Site ayarları kaydedildi ve canlı sayfalara yansıtıldı!');
    });

    // Article filter & submit
    document.getElementById('articleLangFilter').addEventListener('change', renderArticles);
    document.getElementById('cmsArticleForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const idVal = parseInt(document.getElementById('art_id').value || '0', 10);
      const payload = {
        lang: document.getElementById('art_lang').value,
        category: document.getElementById('art_cat').value.trim(),
        title: document.getElementById('art_title').value.trim(),
        author: document.getElementById('art_author').value.trim() || 'PHD Teknoloji',
        image: document.getElementById('art_image').value,
        tags: document.getElementById('art_tags').value
          .split(',')
          .map((x) => x.trim())
          .filter(Boolean),
        excerpt: document.getElementById('art_excerpt').value.trim(),
        content: document.getElementById('art_content').value.trim(),
        date: new Date().toISOString().slice(0, 10),
        isCustom: true,
      };
      if (idVal) {
        const idx = cms.articles.findIndex((x) => x.id === idVal);
        if (idx !== -1) cms.articles[idx] = Object.assign({}, cms.articles[idx], payload);
      } else {
        const maxId = cms.articles.reduce((m, a) => Math.max(m, a.id || 0), 0);
        cms.articles.unshift(Object.assign({ id: maxId + 1 }, payload));
      }
      saveCms();
      document.getElementById('cmsArticleModal').classList.remove('open');
      renderAll();
      showToast('✓ Makale kaydedildi ve /makaleler/ sayfasında yayınlandı!');
    });

    // Doctor submit
    document.getElementById('cmsDoctorForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const idVal = parseInt(document.getElementById('doc_id').value || '0', 10);
      const payload = {
        name: document.getElementById('doc_name').value.trim(),
        experience: document.getElementById('doc_exp').value.trim(),
        title_tr: document.getElementById('doc_title_tr').value.trim(),
        title_en: document.getElementById('doc_title_en').value.trim() || document.getElementById('doc_title_tr').value.trim(),
        education: document.getElementById('doc_edu').value.trim(),
        languages: document.getElementById('doc_langs').value.trim(),
        image: document.getElementById('doc_img').value,
        specialty_tr: document.getElementById('doc_spec_tr').value.trim(),
        specialty_en: document.getElementById('doc_spec_tr').value.trim(),
        isCustom: true,
      };
      if (idVal) {
        const idx = cms.doctors.findIndex((x) => x.id === idVal);
        if (idx !== -1) cms.doctors[idx] = Object.assign({}, cms.doctors[idx], payload);
      } else {
        const maxId = cms.doctors.reduce((m, d) => Math.max(m, d.id || 0), 0);
        cms.doctors.push(Object.assign({ id: maxId + 1 }, payload));
      }
      saveCms();
      document.getElementById('cmsDoctorModal').classList.remove('open');
      renderAll();
      showToast('✓ Doktor kaydı güncellendi!');
    });

    // Gallery add & delete
    window.deleteCustomGalleryItem = function (idx) {
      if (!Array.isArray(cms.customGallery)) return;
      cms.customGallery.splice(idx, 1);
      saveCms();
      renderMedia();
      showToast('✓ Galeri öğesi silindi');
    };

    document.getElementById('cmsGalleryAddForm').addEventListener('submit', (e) => {
      e.preventDefault();
      cms.customGallery = cms.customGallery || [];
      cms.customGallery.push({
        title: document.getElementById('gal_title').value.trim(),
        url: document.getElementById('gal_url').value,
        desc: document.getElementById('gal_desc').value.trim(),
      });
      saveCms();
      renderMedia();
      e.target.reset();
      showToast('✓ Yeni galeri öğesi /galeri/ sayfasına eklendi!');
    });

    // JSON Backup Export / Import / Reset
    document.getElementById('btnExportJson').addEventListener('click', () => {
      const blob = new Blob([JSON.stringify(cms, null, 2)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'phd-custom-cms-backup.json';
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
      showToast('✓ CMS JSON yedeği indirildi!');
    });

    document.getElementById('inputImportJson').addEventListener('change', async (e) => {
      const file = e.target.files?.[0];
      if (!file) return;
      try {
        const parsed = JSON.parse(await file.text());
        if (!parsed.settings || !Array.isArray(parsed.articles)) throw new Error('Invalid JSON');
        cms = parsed;
        saveCms();
        renderAll();
        showToast('✓ JSON yedeği başarıyla geri yüklendi!');
      } catch {
        alert('Geçersiz CMS JSON yedek dosyası.');
      }
      e.target.value = '';
    });

    document.getElementById('btnResetCms').addEventListener('click', async () => {
      if (!confirm('Tüm Özel CMS değişiklikleri sıfırlanıp varsayılan içerikler yüklensin mi?')) return;
      safeStorageRemove(localStorage, CMS_KEY);
      cms = await loadInitialCms();
      renderAll();
      showToast('✓ Varsayılan CMS verileri geri yüklendi!');
    });

    // Auto-open if already authenticated in this tab session
    if (safeStorageGet(sessionStorage, AUTH_KEY) === '1') {
      showApp();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdmin);
  } else {
    initAdmin();
  }
})();
