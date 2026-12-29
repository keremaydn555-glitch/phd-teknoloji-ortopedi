(function () {
  'use strict';

  const CMS_KEY = 'phd_custom_cms_v1';
  const BASE = '/phd-teknoloji-ortopedi';
  const isEn = window.location.pathname.includes('/en/');
  const ORIGINAL_TITLE = document.title;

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

  function normalizeDomainUrl(domain) {
    const clean = String(domain || '').trim();
    if (!clean) return '#';
    return /^https?:\/\//i.test(clean) ? clean : `https://${clean}`;
  }

  function openLightboxFromTrigger(trigger) {
    const lb = document.getElementById('phdLightbox');
    if (!lb) return;
    const img = document.getElementById('phdLightboxImg');
    const title = document.getElementById('phdLightboxTitle');
    const desc = document.getElementById('phdLightboxDesc');
    const full = trigger.getAttribute('data-full') || trigger.querySelector('img')?.getAttribute('src') || '';
    const t = trigger.getAttribute('data-title') || trigger.querySelector('h3')?.textContent || '';
    const d = trigger.getAttribute('data-desc') || trigger.querySelector('p')?.textContent || '';
    if (img) {
      img.src = full;
      img.alt = t;
    }
    if (title) title.textContent = t;
    if (desc) desc.textContent = d;
    lb.classList.add('open');
  }

  function bindGlobalLightbox() {
    if (window.__phdLightboxBound) return;
    window.__phdLightboxBound = true;
    document.addEventListener('click', (e) => {
      const trigger = e.target.closest && e.target.closest('.phd-gallery-trigger');
      if (!trigger) return;
      e.preventDefault();
      openLightboxFromTrigger(trigger);
    });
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
    const brandName = (settings.brandName || '').trim();
    const slogan = (settings.slogan || '').trim();
    const domain = (settings.domain || '').trim();
    const phone = (settings.phone || '').trim();
    const email = (settings.email || '').trim();
    const address = (settings.address || '').trim();

    // Slogan badges & brand subtitle
    if (slogan) {
      document.querySelectorAll('.phd-topbar .phd-slogan-pill').forEach((el) => {
        el.textContent = `★ ${slogan}`;
      });
      document.querySelectorAll('.phd-footer .phd-slogan-pill, .phd-contact-card .phd-slogan-pill').forEach((el) => {
        el.textContent = slogan;
      });
      document.querySelectorAll('.phd-brand-sub').forEach((el) => {
        el.textContent = `${slogan} • ${isEn ? 'Orthopedic Surgery' : 'Ortopedik Cerrahi'}`;
      });
      const heroBadge = document.querySelector('.phd-hero .phd-badge');
      if (heroBadge) {
        heroBadge.textContent = `★ ${slogan} • ${isEn ? 'International Medical Tourism' : 'Uluslararası Sağlık Turizmi'}`;
      }
    }

    // Brand name & title
    if (brandName) {
      if (ORIGINAL_TITLE.includes('PHD Teknoloji')) {
        document.title = ORIGINAL_TITLE.replace(/PHD Teknoloji/g, brandName);
      }
      document.querySelectorAll('.phd-brand img, .phd-footer-logo').forEach((img) => {
        img.alt = slogan ? `${brandName} - ${slogan}` : brandName;
      });
      document.querySelectorAll('.phd-contact-card h3').forEach((h3) => {
        h3.textContent = `${brandName} ${isEn ? 'Contact Information' : 'İletişim Bilgileri'}`;
      });
      const footerCopy = document.querySelector('.phd-footer-bottom > div:first-child');
      if (footerCopy) {
        const sloganPart = slogan ? ` — <em>"${esc(slogan)}"</em>` : '';
        footerCopy.innerHTML = `© 2026 <strong>${esc(brandName)}</strong>${sloganPart}. ${isEn ? 'All Rights Reserved.' : 'Tüm Hakları Saklıdır.'}`;
      }
    }

    // Topbar notice
    if (langCfg && langCfg.topbarNotice) {
      const topNotice = document.querySelector('.phd-topbar-inner > div:first-child > span:nth-child(2)');
      if (topNotice) topNotice.textContent = langCfg.topbarNotice;
    }

    // Phone
    if (phone) {
      const telClean = phone.replace(/[^+\d]/g, '');
      document.querySelectorAll('a[href^="tel:"]').forEach((a) => {
        a.href = `tel:${telClean}`;
        a.textContent = (a.textContent.includes('📞') ? '📞 ' : '') + phone;
      });
      document.querySelectorAll('.phd-contact-card p').forEach((p) => {
        if (p.textContent.includes('📞')) {
          p.innerHTML = `<strong>📞 ${isEn ? 'Phone:' : 'Telefon:'}</strong> ${esc(phone)}`;
        }
      });
    }

    // Email
    if (email) {
      document.querySelectorAll('a[href^="mailto:"]').forEach((a) => {
        a.href = `mailto:${email}`;
        a.textContent = (a.textContent.includes('✉️') ? '✉️ ' : '') + email;
      });
      document.querySelectorAll('.phd-contact-card p').forEach((p) => {
        if (p.textContent.includes('✉️')) {
          p.innerHTML = `<strong>✉️ ${isEn ? 'Email:' : 'E-Posta:'}</strong> ${esc(email)}`;
        }
      });
    }

    // Domain
    if (domain) {
      const domainUrl = normalizeDomainUrl(domain);
      const displayDomain = domain.replace(/^https?:\/\//i, '');
      document.querySelectorAll('.phd-topbar-contacts a, .phd-footer a').forEach((a) => {
        const href = a.getAttribute('href') || '';
        const text = a.textContent || '';
        if (a.matches('a[href*="rightchoiceturkiye.com"]') || text.includes('🌐') || a.getAttribute('data-phd-domain-link') === '1') {
          if (href.startsWith('mailto:') || href.startsWith('tel:')) return;
          a.setAttribute('data-phd-domain-link', '1');
          a.href = domainUrl;
          a.textContent = (text.includes('🌐') ? '🌐 ' : '') + displayDomain;
        }
      });
      document.querySelectorAll('.phd-contact-card p').forEach((p) => {
        if (p.textContent.includes('🌐')) {
          p.innerHTML = `<strong>🌐 Web:</strong> ${esc(displayDomain)}`;
        }
      });
      document.querySelectorAll('.phd-contact-item').forEach((item) => {
        const strong = item.querySelector('strong');
        const span = item.querySelector('span');
        if (strong && span && strong.textContent.includes('🌐')) {
          const parts = span.innerHTML.split(/<br\s*\/?>/i);
          parts[0] = esc(displayDomain);
          span.innerHTML = parts.join('<br>');
        }
      });
    }

    // Address
    if (address) {
      document.querySelectorAll('.phd-footer-grid li').forEach((li) => {
        if (li.textContent.trim().startsWith('📍')) {
          li.textContent = `📍 ${address}`;
        }
      });
      document.querySelectorAll('.phd-contact-card p').forEach((p) => {
        if (p.textContent.includes('📍')) {
          p.innerHTML = `<strong>📍 ${isEn ? 'Address:' : 'Adres:'}</strong> ${esc(address)}`;
        }
      });
      document.querySelectorAll('.phd-contact-item').forEach((item) => {
        const strong = item.querySelector('strong');
        const span = item.querySelector('span');
        if (strong && span && strong.textContent.includes('📍')) {
          const labelBrand = brandName || 'PHD Teknoloji';
          span.innerHTML = `${esc(labelBrand)}<br>${esc(address)}`;
        }
      });
    }

    // Footer bottom contact line
    const footerMeta = document.querySelector('.phd-footer-bottom > div:last-child');
    if (footerMeta) {
      const displayDomain = domain.replace(/^https?:\/\//i, '');
      const parts = [displayDomain, email, phone].filter(Boolean);
      if (parts.length) footerMeta.textContent = parts.join(' | ');
    }

    // Hero overrides on homepages
    const heroH1 = document.querySelector('.phd-hero h1');
    const heroP = document.querySelector('.phd-hero p');
    if (heroH1 && langCfg && langCfg.heroTitle) heroH1.textContent = langCfg.heroTitle;
    if (heroP && langCfg && langCfg.heroSubtitle) heroP.textContent = langCfg.heroSubtitle;
  }

  function syncArticles(cms) {
    const p = window.location.pathname;
    if (!p.includes('/makaleler/') && !p.includes('/en/articles/')) return;
    const grid = document.querySelector('.phd-section .phd-grid-2');
    if (!grid || !Array.isArray(cms.articles)) return;

    const targetLang = isEn ? 'en' : 'tr';
    const list = cms.articles.filter((a) => a.lang === targetLang);

    if (!list.length) {
      grid.innerHTML = `
        <div class="phd-card" style="grid-column:1/-1;text-align:center;padding:36px;">
          <h3 style="margin:0 0 8px;">${isEn ? 'No articles published yet' : 'Henüz yayınlanmış makale yok'}</h3>
          <p style="margin:0;color:var(--phd-muted);">${isEn ? 'You can add a new article from the CMS Admin Panel.' : 'Özel CMS Yönetim Panelinden yeni makale ekleyebilirsiniz.'}</p>
        </div>
      `;
      return;
    }

    grid.innerHTML = '';
    list.forEach((art) => {
      const el = document.createElement('article');
      el.className = 'phd-card phd-cms-article-card';
      const useModal = Boolean(art.isCustom || !art.slug);
      const href = useModal ? '#read-article' : art.slug;
      const linkClass = useModal ? 'phd-cms-open-art' : '';
      const badgeLabel = art.isCustom ? (isEn ? 'CMS Updated' : 'CMS Güncel') : '';
      const tagsHtml = (art.tags || [])
        .map((t) => `<span class="phd-tag-badge">#${esc(t)}</span>`)
        .join(' ');
      el.innerHTML = `
        <a href="${esc(href)}" class="${linkClass}">
          <img class="phd-card-img" src="${esc(art.image || BASE + '/assets/media/robotic-ortho-surgery.jpg')}" alt="${esc(art.title)}" style="height:250px;">
        </a>
        <div class="phd-card-body">
          <div class="phd-tax-row">
            <strong>${isEn ? 'Category:' : 'Kategorisi:'}</strong>
            <span class="phd-cat-badge">${esc(art.category || (isEn ? 'Orthopedics' : 'Ortopedi'))}</span>
            ${badgeLabel ? `<span class="phd-cat-badge" style="background:#ecfdf5;color:#047857;">${badgeLabel}</span>` : ''}
          </div>
          <h3><a href="${esc(href)}" class="${linkClass}" style="color:var(--phd-navy-dark);">${esc(art.title)}</a></h3>
          <p>${esc(art.excerpt || (art.content || '').slice(0, 140))}</p>
          ${tagsHtml ? `<div class="phd-tax-row" style="margin-top:auto;padding-top:10px;border-top:1px solid var(--phd-border);"><strong>${isEn ? 'Tags:' : 'Etiketler:'}</strong> ${tagsHtml}</div>` : ''}
          <div style="margin-top:16px;">
            <a class="phd-btn phd-btn-light ${linkClass}" href="${esc(href)}">${isEn ? 'Read Full Article →' : 'Makalenin Tamamını Oku →'}</a>
          </div>
        </div>
      `;
      if (useModal) {
        el.querySelectorAll('.phd-cms-open-art').forEach((link) => {
          link.addEventListener('click', (e) => {
            e.preventDefault();
            openArticleModal(art);
          });
        });
      }
      grid.appendChild(el);
    });
  }

  function syncSingleArticlePage(cms) {
    if (!Array.isArray(cms.articles)) return;
    const norm = (s) => String(s || '').replace(/\/+$/, '');
    const currentPath = norm(window.location.pathname);
    const art = cms.articles.find((a) => a.slug && norm(a.slug) === currentPath && a.isCustom);
    if (!art) return;

    const h1 = document.querySelector('.phd-page-banner h1') || document.querySelector('main h1');
    if (h1 && art.title) h1.textContent = art.title;

    const metaP = document.querySelector('.phd-page-banner p');
    if (metaP && (art.date || art.author)) {
      metaP.textContent = [art.date, art.author].filter(Boolean).join(' • ');
    }

    const img = document.querySelector('.phd-article-shell > img');
    if (img && art.image) {
      img.src = art.image;
      img.alt = art.title || '';
    }

    const body = document.querySelector('.phd-article-content');
    if (body && art.content) {
      body.innerHTML = `<p style="white-space:pre-line;">${esc(art.content)}</p>`;
    }

    const taxRows = document.querySelectorAll('.phd-article-shell .phd-tax-row');
    if (taxRows.length >= 1 && art.category) {
      taxRows[0].innerHTML = `<strong>${isEn ? 'Category:' : 'Kategorisi:'}</strong> <span class="phd-cat-badge">${esc(art.category)}</span>`;
    }
    if (taxRows.length >= 2 && Array.isArray(art.tags) && art.tags.length) {
      const tagsHtml = art.tags.map((t) => `<span class="phd-tag-badge">#${esc(t)}</span>`).join(' ');
      taxRows[1].innerHTML = `<strong>${isEn ? 'Tags:' : 'Etiketler:'}</strong> ${tagsHtml}`;
    }
  }

  function syncDoctors(cms) {
    const p = window.location.pathname;
    if (!p.includes('/doktorlar/') && !p.includes('/en/doctors/')) return;
    const grid = document.querySelector('.phd-section .phd-grid-4');
    if (!grid || !Array.isArray(cms.doctors)) return;

    if (!cms.doctors.length) {
      grid.innerHTML = `
        <div class="phd-card" style="grid-column:1/-1;text-align:center;padding:36px;">
          <h3 style="margin:0 0 8px;">${isEn ? 'No doctors listed' : 'Listelenecek doktor bulunamadı'}</h3>
          <p style="margin:0;color:var(--phd-muted);">${isEn ? 'You can add doctors from the CMS Admin Panel.' : 'Özel CMS Yönetim Panelinden yeni doktor ekleyebilirsiniz.'}</p>
        </div>
      `;
      return;
    }

    grid.innerHTML = cms.doctors
      .map(
        (doc) => `
      <div class="phd-card phd-cms-doctor-card">
        <img alt="${esc(doc.name)}" class="phd-doctor-img" src="${esc(doc.image || BASE + '/assets/media/doctor-1.jpg')}">
        <div class="phd-card-body">
          <div class="phd-doc-role">${esc(isEn ? doc.title_en || doc.title_tr : doc.title_tr)}</div>
          <h3>${esc(doc.name)}</h3>
          <p>${esc(isEn ? doc.specialty_en || doc.specialty_tr : doc.specialty_tr)}</p>
          <ul class="phd-doc-meta">
            <li><strong>${isEn ? 'Experience:' : 'Deneyim:'}</strong> ${esc(doc.experience || '-')}</li>
            <li><strong>${isEn ? 'Education:' : 'Eğitim:'}</strong> ${esc(doc.education || '-')}</li>
            <li><strong>${isEn ? 'Languages:' : 'Diller:'}</strong> ${esc(doc.languages || (isEn ? 'Turkish, English' : 'Türkçe, İngilizce'))}</li>
          </ul>
        </div>
      </div>`
      )
      .join('');
  }

  function syncGallery(cms) {
    const p = window.location.pathname;
    if (!p.includes('/galeri/') && !p.includes('/en/gallery/')) return;
    const grid = document.querySelector('.phd-section .phd-grid-3');
    if (!grid) return;

    grid.querySelectorAll('.phd-cms-custom-gallery').forEach((el) => el.remove());
    if (!Array.isArray(cms.customGallery) || !cms.customGallery.length) return;

    const items = cms.customGallery.slice().reverse();
    items.forEach((item) => {
      const card = document.createElement('div');
      card.className = 'phd-card phd-gallery-trigger phd-cms-custom-gallery';
      card.setAttribute('data-full', item.url || '');
      card.setAttribute('data-title', item.title || '');
      card.setAttribute('data-desc', item.desc || '');
      card.innerHTML = `
        <img class="phd-card-img" src="${esc(item.url)}" alt="${esc(item.title)}">
        <div class="phd-card-body">
          <span class="phd-cat-badge" style="background:#ecfdf5;color:#047857;align-self:flex-start;margin-bottom:8px;">${isEn ? 'CMS New' : 'CMS Yeni'}</span>
          <h3>${esc(item.title)}</h3>
          <p>${esc(item.desc || '')}</p>
        </div>
      `;
      grid.insertBefore(card, grid.firstChild);
    });
  }

  function syncFromCms() {
    bindGlobalLightbox();
    const cms = loadCms();
    if (!cms) return;
    applySettings(cms.settings);
    syncArticles(cms);
    syncSingleArticlePage(cms);
    syncDoctors(cms);
    syncGallery(cms);
  }

  window.addEventListener('storage', (e) => {
    if (!e.key || e.key === CMS_KEY) syncFromCms();
  });
  window.addEventListener('pageshow', () => syncFromCms());

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', syncFromCms);
  } else {
    syncFromCms();
  }
})();
