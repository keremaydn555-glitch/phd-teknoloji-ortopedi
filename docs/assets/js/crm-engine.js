(function () {
  'use strict';

  const BASE = '/phd-teknoloji-ortopedi';
  const STORE_KEY = 'phd_crm_static_v3';
  const isEn = window.location.pathname.includes('/en/');

  const STAGE_LABELS = isEn
    ? {
        lead: 'New Lead',
        proposal: 'Quote Sent',
        travel: 'Flight & Visa',
        surgery: 'Surgery Scheduled',
        completed: 'Discharged',
      }
    : {
        lead: 'Yeni Talep',
        proposal: 'Teklif Gönderildi',
        travel: 'Uçuş & Vize Planlandı',
        surgery: 'Ameliyat Planlandı',
        completed: 'Taburcu Edildi',
      };

  const TR_OPTIONS = [
    'Teklif Bekleniyor',
    'Uçuş Bileti Bekleniyor',
    'IST Havalimanı Karşılama Onaylı',
    'VIP Mercedes Vito Planlandı',
    'VIP Transfer Onaylandı',
    '5★ Otele Yerleşti',
    'Taburcu VIP Transfer Tamamlandı',
  ];

  function escHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function fmtEur(n) {
    return Math.round(Number(n || 0)).toLocaleString('tr-TR');
  }

  function calcPayStatus(pkg, paid) {
    if (pkg > 0 && paid >= pkg) return 'paid';
    if (paid > 0) return 'deposit';
    return 'pending';
  }

  function nowMysql() {
    const d = new Date();
    const pad = (x) => String(x).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
  }

  function defaultFutureDate(days) {
    const d = new Date(Date.now() + days * 86400000);
    const pad = (x) => String(x).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  }

  function loadRawStore() {
    try {
      const raw = localStorage.getItem(STORE_KEY);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      return parsed && typeof parsed === 'object' ? parsed : null;
    } catch {
      return null;
    }
  }

  function saveStore(store) {
    try {
      localStorage.setItem(STORE_KEY, JSON.stringify(store));
    } catch (e) {
      console.warn('localStorage save failed:', e);
    }
  }

  function pushWebLead(lead) {
    let store = loadRawStore();
    if (!store) {
      store = {
        seeded: false,
        patients: [],
        notes: {},
        tasks: [],
        pendingWebLeads: [],
        nextPatientId: 1000,
        nextNoteId: 5000,
        nextTaskId: 100,
      };
    }

    if (store.seeded) {
      const pid = store.nextPatientId++;
      const code = lead.code || 'PHD-WEB-' + Math.floor(1000 + Math.random() * 9000);
      const patient = {
        id: String(pid),
        patient_code: code,
        full_name: lead.name || 'Web Ziyaretçisi',
        country: lead.country || 'Türkiye / Uluslararası',
        phone: lead.phone || '',
        email: lead.email || '',
        treatment: lead.treatment || 'Ortopedik Ön Değerlendirme',
        doctor: lead.doctor || 'Prof. Dr. Selim Karahan',
        stage: 'lead',
        surgery_date: lead.date || defaultFutureDate(5),
        flight_code: 'Web Başvurusu (Bekleniyor)',
        hotel_name: 'Planlanacak',
        transfer_status: 'Yeni Web Talebi',
        package_eur: '6500.00',
        paid_eur: '0.00',
        payment_status: 'pending',
        referral_source: lead.source || 'Web Sitesi Online Randevu',
        turquality_eligible: '1',
        clinical_notes: lead.notes || '',
      };
      store.patients.unshift(patient);
      store.notes[pid] = [
        {
          id: store.nextNoteId++,
          patient_id: pid,
          channel: 'Web Formu',
          author: 'rightchoiceturkiye.com Otomasyon',
          note_text: 'Web sitesi üzerinden canlı başvuru düştü: ' + (lead.notes || 'Ön görüşme talebi.'),
          created_at: nowMysql(),
        },
      ];
    } else {
      store.pendingWebLeads = store.pendingWebLeads || [];
      store.pendingWebLeads.push(lead);
    }

    saveStore(store);
  }

  /* =========================================================
     1. CONTACT & APPOINTMENT FORM SHIMS
     ========================================================= */
  function initContactForm() {
    const nameInput = document.querySelector('input[name="phd_name"]');
    if (!nameInput) return;
    const form = nameInput.closest('form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const fd = new FormData(form);
      const name = String(fd.get('phd_name') || '').trim();
      const phone = String(fd.get('phd_phone') || '').trim();
      const email = String(fd.get('phd_email') || '').trim();
      const unit = String(fd.get('phd_unit') || '').trim();
      const message = String(fd.get('phd_message') || '').trim();
      const code = 'PHD-WEB-' + Math.floor(1000 + Math.random() * 9000);

      pushWebLead({
        code,
        name,
        phone,
        email,
        country: isEn ? 'International (Web Form)' : 'Türkiye / Uluslararası',
        treatment: unit,
        notes: message,
        source: isEn ? 'Website Contact Form' : 'Web İletişim Formu',
      });

      const oldBanner = form.parentElement.querySelector('.phd-static-confirm');
      if (oldBanner) oldBanner.remove();

      const crmHref = isEn ? `${BASE}/en/crm-portal/` : `${BASE}/crm/`;
      const banner = document.createElement('div');
      banner.className = 'phd-static-confirm';
      banner.style.cssText =
        'background:#ecfdf5;border:1.5px solid #10b981;color:#065f46;padding:16px 20px;border-radius:12px;margin-bottom:20px;font-weight:600;';
      banner.innerHTML = isEn
        ? `✓ Thank you, ${escHtml(name)}! Your orthopedic consultation request (<strong>${escHtml(code)}</strong>) has been received and synced to our CRM Portal. Our International Patient Desk (+90 850 777 00 22) will contact you shortly.<div style="margin-top:8px;"><a href="${crmHref}" style="color:#0284c7;text-decoration:underline;font-weight:700;">→ View Lead in Live CRM Portal</a></div>`
        : `✓ Teşekkür ederiz, ${escHtml(name)}! İletişim ve ücretsiz ortopedik ön değerlendirme talebiniz (<strong>${escHtml(code)}</strong>) alınarak Sağlık CRM sistemine aktarılmıştır. Uluslararası Hasta Danışmanlarımız en kısa sürede sizinle iletişime geçecektir.<div style="margin-top:8px;"><a href="${crmHref}" style="color:#0284c7;text-decoration:underline;font-weight:700;">→ Talebi Canlı CRM Panelinde Görüntüle</a></div>`;

      form.parentElement.insertBefore(banner, form);
      form.reset();
      banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  }

  function initAppointmentForm() {
    const nameInput = document.querySelector('input[name="appt_name"]');
    if (!nameInput) return;
    const form = nameInput.closest('form');
    if (!form) return;

    const dateInput = form.querySelector('input[name="appt_date"]');
    if (dateInput && !dateInput.value) {
      dateInput.value = defaultFutureDate(1);
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const fd = new FormData(form);
      const code = 'PHD-' + new Date().getFullYear() + '-' + Math.floor(1000 + Math.random() * 9000);
      const name = String(fd.get('appt_name') || '').trim();
      const phone = String(fd.get('appt_phone') || '').trim();
      const email = String(fd.get('appt_email') || '').trim();
      const country = String(fd.get('appt_country') || '').trim() || (isEn ? 'International' : 'Türkiye / Uluslararası');
      const unit = String(fd.get('appt_unit') || '').trim();
      const doctor = String(fd.get('appt_doctor') || '').trim();
      const date = String(fd.get('appt_date') || '').trim() || defaultFutureDate(1);
      const time = String(fd.get('appt_time') || '').trim();
      const type = String(fd.get('appt_type') || '').trim();
      const notes = String(fd.get('appt_notes') || '').trim();

      pushWebLead({
        code,
        name,
        phone,
        email,
        country,
        treatment: unit,
        doctor,
        date,
        notes: `${type} (${time}) — ${notes}`,
        source: isEn ? 'Online Appointment System' : 'Online Randevu Sistemi',
      });

      const oldBanner = form.parentElement.querySelector('.phd-static-confirm');
      if (oldBanner) oldBanner.remove();

      const crmHref = isEn ? `${BASE}/en/crm-portal/` : `${BASE}/crm/`;
      const banner = document.createElement('div');
      banner.className = 'phd-static-confirm';
      banner.style.cssText =
        'background:#ecfdf5;border:2px solid #059669;color:#064e3b;padding:26px;border-radius:16px;margin-bottom:26px;';
      banner.innerHTML = `
        <div style="display:inline-block;background:#059669;color:#fff;padding:4px 12px;border-radius:999px;font-size:0.8rem;font-weight:700;margin-bottom:10px;">
          ${isEn ? '✓ APPOINTMENT CONFIRMED' : '✓ RANDEVUNUZ ONAYLANDI'}
        </div>
        <h3 style="margin:0 0 8px;color:#064e3b;font-size:1.4rem;">
          ${isEn ? 'Tracking Code: ' : 'Randevu Takip Kodu: '}
          <span style="color:#0284c7;">${escHtml(code)}</span>
        </h3>
        <p style="margin:0 0 14px;">
          ${
            isEn
              ? `Dear ${escHtml(name)}, your free orthopedic consultation appointment has been registered and synced to our CRM Portal.`
              : `Sayın ${escHtml(name)}, ücretsiz ortopedik ön değerlendirme randevunuz başarıyla oluşturulmuş ve CRM sistemine aktarılmıştır.`
          }
        </p>
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;background:#ffffff;padding:16px;border-radius:12px;border:1px solid #a7f3d0;font-size:0.92rem;">
          <div><strong>${isEn ? 'Department:' : 'Tıbbi Birim:'}</strong> ${escHtml(unit)}</div>
          <div><strong>${isEn ? 'Surgeon:' : 'Seçilen Hekim:'}</strong> ${escHtml(doctor)}</div>
          <div><strong>${isEn ? 'Date & Time:' : 'Tarih & Saat:'}</strong> ${escHtml(date + ' / ' + time)}</div>
          <div><strong>${isEn ? 'Consultation Type:' : 'Görüşme Tipi:'}</strong> ${escHtml(type)}</div>
        </div>
        <div style="margin-top:12px;font-size:0.9rem;font-weight:700;">
          <a href="${crmHref}" style="color:#0284c7;text-decoration:underline;">
            ${isEn ? '→ View This Patient in Live CRM Portal' : '→ Bu Hasta Kaydını Canlı CRM Panelinde Görüntüle'}
          </a>
        </div>
      `;

      form.parentElement.insertBefore(banner, form);
      form.reset();
      if (dateInput) dateInput.value = defaultFutureDate(1);
      banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  }

  /* =========================================================
     2. HEALTH TOURISM CRM v3.0 CLIENT-SIDE SHIM
     ========================================================= */
  function parseTasksFromDom() {
    const items = [];
    document.querySelectorAll('.crm-task-item').forEach((el, idx) => {
      const cb = el.querySelector('input[type="checkbox"]');
      const titleEl = el.querySelector('.crm-task-title');
      const metaEl = titleEl ? titleEl.nextElementSibling : null;
      const badgeEl = el.querySelector('.crm-badge');
      const onChangeAttr = cb ? cb.getAttribute('onchange') || '' : '';
      const idMatch = onChangeAttr.match(/toggleCrmTask\((\d+)/);
      const id = idMatch ? parseInt(idMatch[1], 10) : idx + 1;
      const metaTxt = metaEl ? metaEl.textContent : '';
      const parts = metaTxt.split('•');
      const assignee = (parts[0] || '').replace('👤', '').trim() || 'Uluslararası Hasta Masası';
      const due = (parts[1] || '').replace('📅', '').trim() || defaultFutureDate(2);
      const prio = badgeEl ? badgeEl.textContent.trim().toLowerCase() : 'high';
      items.push({
        id,
        title: titleEl ? titleEl.textContent.trim() : '',
        assignee,
        due_date: due,
        priority: prio,
        is_done: cb && cb.checked ? 1 : 0,
      });
    });
    return items;
  }

  function exportCsvFromPatients(patients) {
    const header = [
      'Dosya Kodu',
      'Hasta Adi',
      'Ulke',
      'Telefon',
      'E-Posta',
      'Ortopedik Tedavi',
      'Doktor',
      'Asama',
      'Ameliyat Tarihi',
      'Ucus Kodu',
      'Otel',
      'VIP Transfer',
      'Paket (EUR)',
      'Odenen (EUR)',
      'Kalan (EUR)',
      'Odeme Durumu',
      'Referans Kaynagi',
    ];
    const q = (v) => '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"';
    const lines = [header.map(q).join(';')];
    patients.forEach((p) => {
      const pkg = parseFloat(p.package_eur || 0);
      const paid = parseFloat(p.paid_eur || 0);
      const rem = Math.max(0, pkg - paid);
      lines.push(
        [
          p.patient_code,
          p.full_name,
          p.country,
          p.phone,
          p.email,
          p.treatment,
          p.doctor,
          p.stage,
          p.surgery_date,
          p.flight_code,
          p.hotel_name,
          p.transfer_status,
          pkg,
          paid,
          rem,
          p.payment_status,
          p.referral_source,
        ]
          .map(q)
          .join(';')
      );
    });
    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'PHD-Teknoloji-Saglik-Turizmi-CRM-Raporu.csv';
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  function rerenderCrm(store) {
    const patients = store.patients || [];
    const tasks = store.tasks || [];

    // Compute stats
    let totalRev = 0;
    let totalPaid = 0;
    let upcomingCnt = 0;
    const stagesCount = { lead: 0, proposal: 0, travel: 0, surgery: 0, completed: 0 };
    const stagesRev = { lead: 0, proposal: 0, travel: 0, surgery: 0, completed: 0 };
    const byDoctor = {};
    const byCountry = {};
    const byDate = {};

    patients.forEach((p) => {
      const pkg = parseFloat(p.package_eur || 0);
      const paid = parseFloat(p.paid_eur || 0);
      totalRev += pkg;
      totalPaid += paid;
      if (p.stage === 'travel' || p.stage === 'surgery') upcomingCnt++;
      if (stagesCount[p.stage] !== undefined) {
        stagesCount[p.stage]++;
        stagesRev[p.stage] += pkg;
      }
      const doc = p.doctor || 'Belirtilmedi';
      if (!byDoctor[doc]) byDoctor[doc] = { count: 0, rev: 0 };
      byDoctor[doc].count++;
      byDoctor[doc].rev += pkg;

      const cKey = (p.country || 'Diğer').split('(')[0].trim();
      byCountry[cKey] = (byCountry[cKey] || 0) + 1;

      if (p.surgery_date) {
        if (!byDate[p.surgery_date]) byDate[p.surgery_date] = [];
        byDate[p.surgery_date].push(p);
      }
    });

    const openTasksCnt = tasks.filter((t) => Number(t.is_done) !== 1).length;

    // Sidebar pills
    const pPill = document.querySelector('.crm-nav-btn[data-tab="patients"] .crm-nav-pill');
    if (pPill) pPill.textContent = String(patients.length);
    const lPill = document.querySelector('.crm-nav-btn[data-tab="logistics"] .crm-nav-pill');
    if (lPill) lPill.textContent = String(openTasksCnt);

    // Module 1: Dashboard KPIs
    const kpiCards = document.querySelectorAll('#tab-dashboard .crm-kpi');
    if (kpiCards.length >= 4) {
      kpiCards[0].querySelector('.crm-kpi-val').textContent = String(patients.length);
      kpiCards[0].querySelector('.crm-kpi-sub').textContent =
        `↑ ${Object.keys(byCountry).length} ` + (isEn ? 'active countries' : 'farklı ülkeden hasta');

      kpiCards[1].querySelector('.crm-kpi-val').textContent = '€' + fmtEur(totalRev);
      const pctPaid = totalRev > 0 ? Math.round((totalPaid / totalRev) * 100) : 0;
      kpiCards[1].querySelector('.crm-kpi-sub').textContent =
        (isEn ? 'Collected:' : 'Tahsil Edilen:') + ` €${fmtEur(totalPaid)} (${pctPaid}%)`;

      kpiCards[2].querySelector('.crm-kpi-val').textContent = String(upcomingCnt);
      kpiCards[3].querySelector('.crm-kpi-val').textContent = `${openTasksCnt} / ${tasks.length}`;
    }

    // December bar in chart
    const barCols = document.querySelectorAll('#tab-dashboard .crm-bar-col');
    if (barCols.length === 6) {
      const decVal = barCols[5].querySelector('.crm-bar-val');
      if (decVal) decVal.textContent = `€${(totalRev / 1000).toFixed(1).replace(/\.0$/, '')}k`;
    }

    // Funnel bars
    const funnelRows = document.querySelectorAll('#tab-dashboard .crm-grid-2 .crm-panel:nth-child(2) > div[style*="margin-bottom:12px"]');
    const stageKeys = ['lead', 'proposal', 'travel', 'surgery', 'completed'];
    funnelRows.forEach((row, i) => {
      const sk = stageKeys[i];
      if (!sk) return;
      const cnt = stagesCount[sk] || 0;
      const pct = patients.length > 0 ? Math.round((cnt / patients.length) * 100) : 0;
      const spans = row.querySelectorAll('span');
      if (spans.length >= 2) spans[1].textContent = `${cnt} • €${fmtEur(stagesRev[sk])}`;
      const bar = row.querySelector('div[style*="width:"]');
      if (bar) bar.style.width = `${Math.max(8, pct)}%`;
    });

    // Doctor performance
    const docPanel = document.querySelector('#tab-dashboard .crm-grid-equal .crm-panel:nth-child(1)');
    if (docPanel) {
      const head = docPanel.querySelector('.crm-panel-head');
      docPanel.innerHTML = '';
      if (head) docPanel.appendChild(head);
      Object.entries(byDoctor).forEach(([dname, dstat]) => {
        const div = document.createElement('div');
        div.style.cssText =
          'display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid #f1f5f9;font-size:0.86rem;';
        div.innerHTML = `
          <div>
            <strong>${escHtml(dname)}</strong><br>
            <span style="font-size:0.75rem;color:#64748b;">${dstat.count} ${isEn ? 'active patients' : 'aktif hasta dosyası'}</span>
          </div>
          <span class="crm-badge st-lead" style="font-size:0.82rem;">€${fmtEur(dstat.rev)}</span>
        `;
        docPanel.appendChild(div);
      });
    }

    // Country distribution
    const countryGrid = document.querySelector('#tab-dashboard .crm-grid-equal .crm-panel:nth-child(2) > div[style*="flex-wrap"]');
    if (countryGrid) {
      countryGrid.innerHTML = Object.entries(byCountry)
        .map(
          ([cname, ccnt]) => `
        <div style="flex:1 1 45%;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 13px;display:flex;justify-content:space-between;align-items:center;">
          <span style="font-weight:700;font-size:0.85rem;">🌐 ${escHtml(cname)}</span>
          <span class="crm-badge st-completed">${ccnt} ${isEn ? 'Patient' : 'Hasta'}</span>
        </div>`
        )
        .join('');
    }

    // Dashboard recent 5 leads
    const recentBody = document.querySelector('#tab-dashboard .crm-table tbody');
    if (recentBody) {
      recentBody.innerHTML = patients
        .slice(0, 5)
        .map(
          (p) => `
        <tr>
          <td><strong>${escHtml(p.patient_code)}</strong></td>
          <td><strong>${escHtml(p.full_name)}</strong><br><span style="font-size:0.76rem;color:#64748b;">🌍 ${escHtml(p.country)}</span></td>
          <td>${escHtml(p.treatment)}<br><span style="font-size:0.76rem;color:#0284c7;font-weight:700;">${escHtml(p.doctor)}</span></td>
          <td><span class="crm-badge st-${escHtml(p.stage)}">${escHtml(STAGE_LABELS[p.stage] || p.stage)}</span></td>
          <td style="display:flex;gap:6px;flex-wrap:wrap;">
            <button type="button" class="crm-btn crm-btn-emerald crm-btn-sm" onclick="openPatientNotes(${Number(p.id)})">💬 WhatsApp</button>
            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openProformaQuote(${Number(p.id)})">📄 ${isEn ? 'Quote PDF' : 'Teklif PDF'}</button>
            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openPatientFormModal(${Number(p.id)})">✏️</button>
          </td>
        </tr>`
        )
        .join('');
    }

    // Module 2: Full Patients Table
    const patientsBody = document.querySelector('#crmPatientsTable tbody');
    if (patientsBody) {
      patientsBody.innerHTML = patients
        .map(
          (p) => `
        <tr data-stage="${escHtml(p.stage)}" data-doctor="${escHtml(p.doctor)}">
          <td><strong>${escHtml(p.patient_code)}</strong><br><span style="font-size:0.74rem;color:#64748b;">${escHtml(p.country)}</span></td>
          <td>
            <strong>${escHtml(p.full_name)}</strong><br>
            <span style="font-size:0.76rem;color:#64748b;">📞 ${escHtml(p.phone)}<br>✉️ ${escHtml(p.email)}</span>
          </td>
          <td>
            <strong>${escHtml(p.treatment)}</strong><br>
            <span style="font-size:0.77rem;color:#0284c7;font-weight:700;">👨‍⚕️ ${escHtml(p.doctor)}</span>
          </td>
          <td><span class="crm-badge st-${escHtml(p.stage)}">${escHtml(STAGE_LABELS[p.stage] || p.stage)}</span></td>
          <td>
            <strong>€${fmtEur(p.package_eur)}</strong><br>
            <span style="font-size:0.75rem;color:#059669;font-weight:700;">✓ €${fmtEur(p.paid_eur)}</span>
          </td>
          <td>
            <div style="display:flex;gap:5px;flex-wrap:wrap;">
              <button type="button" class="crm-btn crm-btn-emerald crm-btn-sm" onclick="openPatientNotes(${Number(p.id)})">💬 WhatsApp</button>
              <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openProformaQuote(${Number(p.id)})">📄 ${isEn ? 'Quote' : 'Teklif'}</button>
              <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openPaymentPrompt(${Number(p.id)})">💶</button>
              <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openPatientFormModal(${Number(p.id)})">✏️</button>
              <button type="button" class="crm-btn crm-btn-danger crm-btn-sm" onclick="deleteCrmPatient(${Number(p.id)})">🗑️</button>
            </div>
          </td>
        </tr>`
        )
        .join('');
      if (typeof window.filterPatientsTable === 'function') window.filterPatientsTable();
    }

    // Module 3: Kanban Pipeline
    stageKeys.forEach((sk) => {
      const col = document.querySelector(`.crm-k-col[data-stage="${sk}"]`);
      if (!col) return;
      const colItems = patients.filter((x) => x.stage === sk);
      const countEl = col.querySelector('.crm-k-count');
      if (countEl) countEl.textContent = String(colItems.length);
      const subEl = col.querySelector('.crm-k-sub');
      if (subEl) subEl.textContent = `💶 Toplam: €${fmtEur(stagesRev[sk])}`;
      col.querySelectorAll('.crm-k-card').forEach((c) => c.remove());

      colItems.forEach((item) => {
        const card = document.createElement('div');
        card.className = 'crm-k-card';
        card.setAttribute('draggable', 'true');
        card.id = 'kcard-' + item.id;
        card.setAttribute('ondragstart', `onKanbanDragStart(event, ${Number(item.id)})`);
        const opts = stageKeys
          .map(
            (ok) =>
              `<option value="${ok}" ${item.stage === ok ? 'selected' : ''}>${escHtml(STAGE_LABELS[ok])}</option>`
          )
          .join('');
        card.innerHTML = `
          <div style="display:flex;justify-content:space-between;font-size:0.71rem;font-weight:800;color:#0284c7;margin-bottom:3px;">
            <span>${escHtml(item.patient_code)}</span>
            <span>🌍 ${escHtml((item.country || '').split('(')[0].trim())}</span>
          </div>
          <h4>${escHtml(item.full_name)}</h4>
          <div class="crm-k-meta">
            🦴 ${escHtml(item.treatment)}<br>
            👨‍⚕️ ${escHtml(item.doctor)}<br>
            📅 ${escHtml(item.surgery_date || '-')}
          </div>
          <div style="display:flex;gap:5px;margin-bottom:7px;">
            <button type="button" class="crm-btn crm-btn-emerald crm-btn-sm" style="padding:3px 7px;font-size:0.71rem;" onclick="openPatientNotes(${Number(item.id)})">💬 WhatsApp</button>
            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" style="padding:3px 7px;font-size:0.71rem;" onclick="openProformaQuote(${Number(item.id)})">📄 Teklif</button>
          </div>
          <div class="crm-k-foot">
            <strong style="font-size:0.83rem;color:#071e3d;">€${fmtEur(item.package_eur)}</strong>
            <select onchange="updatePatientStage(${Number(item.id)}, this.value)" aria-label="Stage">${opts}</select>
          </div>
        `;
        col.appendChild(card);
      });
    });

    // Module 4: Calendar Chips
    document.querySelectorAll('.crm-cal-day').forEach((cell) => {
      const numEl = cell.querySelector('.crm-cal-num');
      if (!numEl) return;
      const day = parseInt(numEl.textContent.trim(), 10);
      if (isNaN(day)) return;
      const iso = `2026-12-${String(day).padStart(2, '0')}`;
      const evs = byDate[iso] || [];
      cell.classList.toggle('has-event', evs.length > 0);
      cell.querySelectorAll('.crm-cal-chip').forEach((c) => c.remove());
      evs.forEach((ev) => {
        const chip = document.createElement('span');
        chip.className = 'crm-cal-chip';
        chip.title = `${ev.treatment} - ${ev.flight_code}`;
        chip.textContent = `🦴 ${ev.full_name}`;
        chip.setAttribute('onclick', `openPatientNotes(${Number(ev.id)})`);
        cell.appendChild(chip);
      });
    });

    // Module 4: Tasks List
    const tasksWrap = document.querySelector('#tab-logistics div[style*="max-height:380px"]');
    if (tasksWrap) {
      tasksWrap.innerHTML = tasks
        .map((tk) => {
          const done = Number(tk.is_done) === 1;
          const pBadge =
            tk.priority === 'high' ? 'pay-pending' : tk.priority === 'medium' ? 'st-proposal' : 'st-lead';
          return `
          <div class="crm-task-item ${done ? 'done' : ''}">
            <label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer;flex:1;">
              <input type="checkbox" ${done ? 'checked' : ''} onchange="toggleCrmTask(${Number(tk.id)}, this.checked)" style="margin-top:3px;transform:scale(1.2);">
              <div>
                <div class="crm-task-title" style="font-weight:700;font-size:0.84rem;color:#0f172a;">${escHtml(tk.title)}</div>
                <div style="font-size:0.74rem;color:#64748b;margin-top:3px;">👤 ${escHtml(tk.assignee)} • 📅 ${escHtml(tk.due_date)}</div>
              </div>
            </label>
            <span class="crm-badge ${pBadge}">${escHtml(String(tk.priority || 'high').toUpperCase())}</span>
          </div>`;
        })
        .join('');
    }

    // Module 4: VIP Transfers Table
    const transferBody = document.querySelector('#tab-logistics .crm-table tbody');
    if (transferBody) {
      transferBody.innerHTML = patients
        .map((p) => {
          const opts = [
            `<option value="${escHtml(p.transfer_status)}" selected>${escHtml(p.transfer_status)}</option>`,
            ...TR_OPTIONS.filter((o) => o !== p.transfer_status).map(
              (o) => `<option value="${escHtml(o)}">${escHtml(o)}</option>`
            ),
          ].join('');
          return `
          <tr>
            <td><strong>📅 ${escHtml(p.surgery_date || '-')}</strong></td>
            <td><strong>${escHtml(p.full_name)}</strong><br><span style="font-size:0.75rem;color:#64748b;">${escHtml(p.country)}</span></td>
            <td>${escHtml(p.doctor)}</td>
            <td><strong>✈️ ${escHtml(p.flight_code)}</strong></td>
            <td>🏨 ${escHtml(p.hotel_name)}</td>
            <td>
              <select onchange="updateTransferStatus(${Number(p.id)}, this.value)" style="padding:6px 10px;border-radius:8px;border:1.5px solid #c4b5fd;background:#f5f3ff;color:#5b21b6;font-weight:700;font-family:inherit;font-size:0.79rem;">${opts}</select>
            </td>
          </tr>`;
        })
        .join('');
    }

    // Module 5: Payment Ledger
    const financeBody = document.querySelector('#tab-analytics .crm-table tbody');
    if (financeBody) {
      financeBody.innerHTML = patients
        .map((p) => {
          const pkg = parseFloat(p.package_eur || 0);
          const paid = parseFloat(p.paid_eur || 0);
          const rem = Math.max(0, pkg - paid);
          const ref = p.referral_source || '';
          const isAgency = /referans|acente|partner/i.test(ref);
          const comm = isAgency ? Math.round(pkg * 0.1) : 0;
          const pcls =
            p.payment_status === 'paid'
              ? 'pay-paid'
              : p.payment_status === 'deposit'
              ? 'pay-deposit'
              : 'pay-pending';
          const plbl =
            p.payment_status === 'paid'
              ? isEn
                ? 'Paid in Full'
                : 'Tamamı Ödendi'
              : p.payment_status === 'deposit'
              ? isEn
                ? 'Deposit Paid'
                : 'Kapora Alındı'
              : isEn
              ? 'Pending'
              : 'Bekliyor';
          return `
          <tr>
            <td><strong>${escHtml(p.full_name)}</strong><br><span style="font-size:0.74rem;color:#64748b;">${escHtml(p.patient_code)}</span></td>
            <td>
              🔗 ${escHtml(ref)}
              ${comm > 0 ? `<br><span style="font-size:0.74rem;color:#6d28d9;font-weight:700;">★ Referans Primi (%10): €${fmtEur(comm)}</span>` : ''}
            </td>
            <td><strong>€${fmtEur(pkg)}</strong></td>
            <td style="color:#059669;font-weight:700;">€${fmtEur(paid)}</td>
            <td style="color:#b91c1c;font-weight:700;">€${fmtEur(rem)}</td>
            <td style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
              <span class="crm-badge ${pcls}">${escHtml(plbl)}</span>
              ${rem > 0 ? `<button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openPaymentPrompt(${Number(p.id)})">+ € Tahsilat</button>` : ''}
              <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openProformaQuote(${Number(p.id)})">📄 Fatura/Teklif</button>
            </td>
          </tr>`;
        })
        .join('');
    }
  }

  function initCrmApp() {
    if (typeof CRM_PATIENTS === 'undefined' || typeof CRM_NOTES === 'undefined') return;

    let store = loadRawStore();
    if (!store || !store.seeded) {
      const pending = (store && store.pendingWebLeads) || [];
      const seedTasks = parseTasksFromDom();
      const maxPid = CRM_PATIENTS.reduce((m, p) => Math.max(m, parseInt(p.id, 10) || 0), 0);
      let maxNid = 0;
      Object.values(CRM_NOTES).forEach((arr) =>
        (arr || []).forEach((n) => {
          maxNid = Math.max(maxNid, parseInt(n.id, 10) || 0);
        })
      );
      const maxTid = seedTasks.reduce((m, t) => Math.max(m, parseInt(t.id, 10) || 0), 0);

      store = {
        seeded: true,
        patients: JSON.parse(JSON.stringify(CRM_PATIENTS)),
        notes: JSON.parse(JSON.stringify(CRM_NOTES)),
        tasks: seedTasks,
        pendingWebLeads: [],
        nextPatientId: maxPid + 1,
        nextNoteId: maxNid + 1,
        nextTaskId: maxTid + 1,
      };

      // Merge any web leads submitted before first CRM visit
      saveStore(store);
      pending.forEach((lead) => pushWebLead(lead));
      store = loadRawStore();
    } else if (store.pendingWebLeads && store.pendingWebLeads.length > 0) {
      const pending = [...store.pendingWebLeads];
      store.pendingWebLeads = [];
      saveStore(store);
      pending.forEach((lead) => pushWebLead(lead));
      store = loadRawStore();
    }

    // Mutate embedded const bindings in place
    function syncGlobalsFromStore() {
      CRM_PATIENTS.length = 0;
      store.patients.forEach((p) => CRM_PATIENTS.push(p));
      Object.keys(CRM_NOTES).forEach((k) => delete CRM_NOTES[k]);
      Object.keys(store.notes).forEach((k) => {
        CRM_NOTES[k] = store.notes[k];
      });
    }

    syncGlobalsFromStore();
    rerenderCrm(store);

    // Override fetch for __static_crm_ajax__
    const origFetch = window.fetch ? window.fetch.bind(window) : null;
    window.fetch = function (input, init) {
      const url = typeof input === 'string' ? input : input && input.url ? input.url : '';
      if (!url.includes('__static_crm_ajax__')) {
        return origFetch ? origFetch(input, init) : Promise.reject(new Error('fetch unavailable'));
      }

      const fd = init && init.body instanceof FormData ? init.body : new FormData();
      const op = String(fd.get('crm_op') || '');
      let responseData = { ok: true };

      if (op === 'update_stage') {
        const id = parseInt(fd.get('id'), 10);
        const stage = String(fd.get('stage') || 'lead');
        const p = store.patients.find((x) => parseInt(x.id, 10) === id);
        if (p) p.stage = stage;
        responseData = { id, stage };
      } else if (op === 'update_transfer') {
        const id = parseInt(fd.get('id'), 10);
        const tr = String(fd.get('transfer_status') || '');
        const p = store.patients.find((x) => parseInt(x.id, 10) === id);
        if (p && tr) p.transfer_status = tr;
        responseData = { id, transfer_status: tr };
      } else if (op === 'record_payment') {
        const id = parseInt(fd.get('id'), 10);
        const add = parseFloat(fd.get('amount_eur') || 0);
        const p = store.patients.find((x) => parseInt(x.id, 10) === id);
        if (p && add > 0) {
          const pkg = parseFloat(p.package_eur || 0);
          const newPaid = Math.min(pkg, parseFloat(p.paid_eur || 0) + add);
          p.paid_eur = String(newPaid);
          p.payment_status = calcPayStatus(pkg, newPaid);
          if (!store.notes[id]) store.notes[id] = [];
          store.notes[id].push({
            id: store.nextNoteId++,
            patient_id: id,
            channel: 'Muhasebe',
            author: 'Finans Masası',
            note_text: `€${fmtEur(add)} yeni tahsilat işlendi. Güncel toplam ödenen: €${fmtEur(newPaid)}`,
            created_at: nowMysql(),
          });
          responseData = { id, paid_eur: newPaid, payment_status: p.payment_status };
        }
      } else if (op === 'add_patient' || op === 'edit_patient') {
        const editId = parseInt(fd.get('patient_id') || 0, 10);
        const pkg = parseFloat(fd.get('package_eur') || 6500);
        const paid = parseFloat(fd.get('paid_eur') || 0);
        const pstatus = calcPayStatus(pkg, paid);
        const fields = {
          full_name: String(fd.get('full_name') || ''),
          country: String(fd.get('country') || 'Almanya'),
          phone: String(fd.get('phone') || ''),
          email: String(fd.get('email') || ''),
          treatment: String(fd.get('treatment') || 'Robotik Diz Protezi'),
          doctor: String(fd.get('doctor') || 'Prof. Dr. Selim Karahan'),
          stage: String(fd.get('stage') || 'lead'),
          surgery_date: String(fd.get('surgery_date') || defaultFutureDate(7)),
          flight_code: String(fd.get('flight_code') || 'Planlanıyor'),
          hotel_name: String(fd.get('hotel_name') || 'Fairmont Quasar Şişli (5★)'),
          transfer_status: String(fd.get('transfer_status') || 'VIP Transfer Planlandı'),
          package_eur: String(pkg),
          paid_eur: String(paid),
          payment_status: pstatus,
          referral_source: String(fd.get('referral_source') || 'CRM Manuel Kayıt'),
          turquality_eligible: '1',
          clinical_notes: String(fd.get('clinical_notes') || ''),
        };

        if (op === 'edit_patient' && editId > 0) {
          const idx = store.patients.findIndex((x) => parseInt(x.id, 10) === editId);
          if (idx !== -1) {
            store.patients[idx] = Object.assign({}, store.patients[idx], fields);
          }
          responseData = { id: editId, updated: true };
        } else {
          const newId = store.nextPatientId++;
          const code = 'PHD-CRM-' + Math.floor(2000 + Math.random() * 8000);
          const created = Object.assign({ id: String(newId), patient_code: code }, fields);
          store.patients.unshift(created);
          store.notes[newId] = [
            {
              id: store.nextNoteId++,
              patient_id: newId,
              channel: 'CRM Kayıt',
              author: 'PHD Koordinasyon Merkezi',
              note_text: `Yeni uluslararası ortopedi hasta dosyası oluşturuldu (${code}).`,
              created_at: nowMysql(),
            },
          ];
          responseData = created;
        }
      } else if (op === 'add_note') {
        const pid = parseInt(fd.get('patient_id') || 0, 10);
        const channel = String(fd.get('channel') || 'WhatsApp');
        const noteText = String(fd.get('note_text') || '');
        if (pid > 0 && noteText) {
          if (!store.notes[pid]) store.notes[pid] = [];
          const note = {
            id: store.nextNoteId++,
            patient_id: pid,
            channel,
            author: 'Hasta Danışmanı',
            note_text: noteText,
            created_at: nowMysql(),
          };
          store.notes[pid].push(note);
          responseData = note;
        }
      } else if (op === 'delete_patient') {
        const id = parseInt(fd.get('id') || 0, 10);
        store.patients = store.patients.filter((x) => parseInt(x.id, 10) !== id);
        delete store.notes[id];
        responseData = { deleted: id };
      } else if (op === 'add_task') {
        const title = String(fd.get('title') || '').trim();
        const assignee = String(fd.get('assignee') || 'Uluslararası Hasta Masası');
        if (title) {
          const tk = {
            id: store.nextTaskId++,
            title,
            assignee,
            due_date: defaultFutureDate(2),
            priority: 'high',
            is_done: 0,
          };
          store.tasks.unshift(tk);
          responseData = { id: tk.id };
        }
      } else if (op === 'toggle_task') {
        const id = parseInt(fd.get('id') || 0, 10);
        const done = parseInt(fd.get('is_done') || 0, 10) ? 1 : 0;
        const tk = store.tasks.find((x) => parseInt(x.id, 10) === id);
        if (tk) tk.is_done = done;
        responseData = { id, is_done: done };
      }

      saveStore(store);
      syncGlobalsFromStore();

      return Promise.resolve(
        new Response(JSON.stringify({ success: true, data: responseData }), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        })
      );
    };

    // Wire CSV export buttons
    document.addEventListener('click', function (e) {
      const csvBtn = e.target.closest('[data-static-csv="1"]');
      if (!csvBtn) return;
      e.preventDefault();
      exportCsvFromPatients(store.patients);
    });

    // Inject subtle Demo Mode banner + Reset Demo Data button in CRM header
    const actions = document.querySelector('.crm-topbar-actions');
    if (actions && !document.getElementById('phdResetDemoBtn')) {
      const resetBtn = document.createElement('button');
      resetBtn.type = 'button';
      resetBtn.id = 'phdResetDemoBtn';
      resetBtn.className = 'crm-btn crm-btn-ghost';
      resetBtn.title = isEn
        ? 'Clear localStorage demo changes and reload default seed data'
        : 'Tarayıcıdaki demo değişikliklerini sıfırla ve varsayılan verileri yükle';
      resetBtn.textContent = isEn ? '🔄 Reset Demo Data' : '🔄 Demo Verilerini Sıfırla';
      resetBtn.addEventListener('click', function () {
        if (
          !confirm(
            isEn
              ? 'Reset all demo changes and restore default patients & tasks?'
              : 'Tüm demo değişiklikleri silinip başlangıç verileri geri yüklensin mi?'
          )
        ) {
          return;
        }
        localStorage.removeItem(STORE_KEY);
        window.location.reload();
      });
      actions.insertBefore(resetBtn, actions.firstChild);
    }

    const subtitle = document.querySelector('.crm-topbar-title > span');
    if (subtitle && !subtitle.dataset.staticAnnotated) {
      subtitle.dataset.staticAnnotated = '1';
      subtitle.textContent += isEn
        ? ' • Static Demo Mode (localStorage Sync)'
        : ' • Canlı Demo Modu (localStorage)';
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    initContactForm();
    initAppointmentForm();
    initCrmApp();
  });
})();
