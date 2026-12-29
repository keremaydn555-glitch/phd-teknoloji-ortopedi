(function () {
  'use strict';

  const CMS_KEY = 'phd_custom_cms_v1';
  const BASE = '/phd-teknoloji-ortopedi';
  const isEn = window.location.pathname.includes('/en/');

  function loadCms() {
    try {
      const raw = localStorage.getItem(CMS_KEY);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      return parsed && typeof parsed === 'object' ? parsed : null;
    } catch {
      return null;
    }
  }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function openArticleModal(article) {
    let bg = document.getElementById('phdCmsArticleModal');
    if (!bg) {
      bg = document.createElement('div');
      bg.id = 'phdCmsArticleModal';
      bg.style.cssText =
        'position:fixed;inset:0;background:rgba(7,30,61,0.82);display:flex;align-items:center;justify-content:center;z-index:9999;padding:20px;';
      bg.addEventListener('click', (e) => {
        if (e.target === bg) bg.remove();
      });
      document.body.appendChild(bg);
    }
    const tagsHtml = (article.tags || [])
      .map((t) => `<span class="phd-tag-badge">#${esc(t)}</span>`)
      .join(' ');
    bg.innerHTML = `
      <div style="background:#fff;border-radius:20px;max-width:780px;width:100%;max-height:90vh;overflow-y:auto;padding:28px;box-shadow:0 24px 60px rgba(0,0,0,0.35);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <span class="phd-cat-badge">${esc(article.category || '')}</span>
          <button type="button" class="phd-btn phd-btn-light" onclick="document.getElementById('phdCmsArticleModal').remove()">✕ ${isEn ? 'Close' : 'Kapat'}</button>
        </div>
        <img src="${esc(article.image || BASE + '/assets/media/robotic-ortho-surgery.jpg')}" alt="${esc(article.title)}" style="width:100%;height:260px;object-fit:cover;border-radius:14px;margin-bottom:16px;">
        <h2 style="margin:0 0 8px;color:#071e3d;">${esc(article.title)}</h2>
        <div style="font-size:0.86rem;color:#64748b;margin-bottom:16px;">✍️ ${esc(article.author || 'PHD Teknoloji')} • 📅 ${esc(article.date || '')}</div>
        <p style="line-height:1.75;color:#1e293b;white-space:pre-line;">${esc(article.content || article.excerpt || '')}</p>
        ${tagsHtml ? `<div class="phd-tax-row" style="margin-top:16px;padding-top:12px;border-top:1px solid #e2e8f0;">${tagsHtml}</div>` : ''}
      </div>
    `;
  }

  function applySettings(settings) {
    if (!settings) return;
    const langCfg = isEn ? settings.en : settings.tr;

    if (settings.slogan) {
      document.querySelectorAll('.phd-topbar .phd-slogan-pill').forEach((el) => {
        el.textContent = `★ ${settings.slogan}`;
      });
    }
    if (langCfg && langCfg.topbarNotice) {
      const topNotice = document.querySelector('.phd-topbar-inner > div:first-child > span:nth-child(2)');
      if (topNotice) topNotice.textContent = langCfg.topbarNotice;
    }
    if (settings.phone) {
      const telClean = settings.phone.replace(/[^+\d]/g, '');
      document.querySelectorAll('a[href^="tel:"]').forEach((a) => {
        a.href = `tel:${telClean}`;
        a.textContent = (a.textContent.includes('📞') ? '📞 ' : '') + settings.phone;
      });
    }
    if (settings.email) {
      document.querySelectorAll('a[href^="mailto:"]').forEach((a) => {
        a.href = `mailto:${settings.email}`;
        a.textContent = (a.textContent.includes('✉️') ? '✉️ ' : '') + settings.email;
      });
    }

    // Hero overrides on homepages
    const heroH1 = document.querySelector('.phd-hero h1');
    const heroP = document.querySelector('.phd-hero p');
    if (heroH1 && langCfg && langCfg.heroTitle) heroH1.textContent = langCfg.heroTitle;
    if (heroP && langCfg && langCfg.heroSubtitle) heroP.textContent = langCfg.heroSubtitle;
  }

  function injectCustomArticles(cms) {
    const p = window.location.pathname;
    if (!p.includes('/makaleler/') && !p.includes('/en/articles/')) return;
    const grid = document.querySelector('.phd-section .phd-grid-2');
    if (!grid || !Array.isArray(cms.articles)) return;

    const targetLang = isEn ? 'en' : 'tr';
    const customList = cms.articles.filter((a) => a.lang === targetLang && a.isCustom);
    if (!customList.length) return;

    customList.forEach((art) => {
      const el = document.createElement('article');
      el.className = 'phd-card phd-cms-custom-article';
      const tagsHtml = (art.tags || [])
        .map((t) => `<span class="phd-tag-badge">#${esc(t)}</span>`)
        .join(' ');
      el.innerHTML = `
        <a href="#read-article" class="phd-cms-open-art">
          <img class="phd-card-img" src="${esc(art.image || BASE + '/assets/media/robotic-ortho-surgery.jpg')}" alt="${esc(art.title)}" style="height:250px;">
        </a>
        <div class="phd-card-body">
          <div class="phd-tax-row">
            <strong>${isEn ? 'Category:' : 'Kategorisi:'}</strong>
            <span class="phd-cat-badge">${esc(art.category || (isEn ? 'Orthopedics' : 'Ortopedi'))}</span>
            <span class="phd-cat-badge" style="background:#ecfdf5;color:#047857;">CMS Yeni</span>
          </div>
          <h3><a href="#read-article" class="phd-cms-open-art" style="color:var(--phd-navy-dark);">${esc(art.title)}</a></h3>
          <p>${esc(art.excerpt || (art.content || '').slice(0, 140))}</p>
          ${tagsHtml ? `<div class="phd-tax-row" style="margin-top:auto;padding-top:10px;border-top:1px solid var(--phd-border);"><strong>${isEn ? 'Tags:' : 'Etiketler:'}</strong> ${tagsHtml}</div>` : ''}
          <div style="margin-top:16px;">
            <a class="phd-btn phd-btn-light phd-cms-open-art" href="#read-article">${isEn ? 'Read Full Article →' : 'Makalenin Tamamını Oku →'}</a>
          </div>
        </div>
      `;
      el.querySelectorAll('.phd-cms-open-art').forEach((link) => {
        link.addEventListener('click', (e) => {
          e.preventDefault();
          openArticleModal(art);
        });
      });
      grid.insertBefore(el, grid.firstChild);
    });
  }

  function injectCustomDoctors(cms) {
    const p = window.location.pathname;
    if (!p.includes('/doktorlar/') && !p.includes('/en/doctors/')) return;
    const grid = document.querySelector('.phd-section .phd-grid-4');
    if (!grid || !Array.isArray(cms.doctors)) return;

    const customDocs = cms.doctors.filter((d) => d.isCustom);
    customDocs.forEach((doc) => {
      const card = document.createElement('div');
      card.className = 'phd-card phd-cms-custom-doctor';
      card.innerHTML = `
        <img alt="${esc(doc.name)}" class="phd-doctor-img" src="${esc(doc.image || BASE + '/assets/media/doctor-1.jpg')}">
        <div class="phd-card-body">
          <div class="phd-doc-role">${esc(isEn ? doc.title_en || doc.title_tr : doc.title_tr)}</div>
          <h3>${esc(doc.name)}</h3>
          <p>${esc(isEn ? doc.specialty_en || doc.specialty_tr : doc.specialty_tr)}</p>
          <ul class="phd-doc-meta">
            <li><strong>${isEn ? 'Experience:' : 'Deneyim:'}</strong> ${esc(doc.experience || '-')}</li>
            <li><strong>${isEn ? 'Education:' : 'Eğitim:'}</strong> ${esc(doc.education || '-')}</li>
            <li><strong>${isEn ? 'Languages:' : 'Diller:'}</strong> ${esc(doc.languages || 'Türkçe, İngilizce')}</li>
          </ul>
        </div>
      `;
      grid.appendChild(card);
    });
  }

  function injectCustomGallery(cms) {
    const p = window.location.pathname;
    if (!p.includes('/galeri/') && !p.includes('/en/gallery/')) return;
    const grid = document.querySelector('.phd-section .phd-grid-3');
    if (!grid || !Array.isArray(cms.customGallery) || !cms.customGallery.length) return;

    cms.customGallery.forEach((item) => {
      const card = document.createElement('div');
      card.className = 'phd-card';
      card.innerHTML = `
        <a href="${esc(item.url)}" class="phd-gallery-trigger" data-full="${esc(item.url)}" data-title="${esc(item.title)}" data-desc="${esc(item.desc || '')}">
          <img class="phd-card-img" src="${esc(item.url)}" alt="${esc(item.title)}">
        </a>
        <div class="phd-card-body">
          <h3>${esc(item.title)}</h3>
          <p>${esc(item.desc || '')}</p>
        </div>
      `;
      grid.appendChild(card);
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const cms = loadCms();
    if (!cms) return;
    applySettings(cms.settings);
    injectCustomArticles(cms);
    injectCustomDoctors(cms);
    injectCustomGallery(cms);
  });
})();
