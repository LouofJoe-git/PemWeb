document.addEventListener('DOMContentLoaded', function () {
  function getApiBase() {
    return '/api';
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatRupiah(angka) {
    return 'Rp ' + (Number(angka) || 0).toLocaleString('id-ID');
  }

  const paperCards = document.querySelectorAll('.radio-kertas');
  const colorCards = document.querySelectorAll('.radio-warna');
  const pageInput = document.getElementById('inputHalaman');
  const duplexToggle = document.getElementById('toggleDuplex');
  const deliveryToggle = document.getElementById('toggleCalcDelivery');

  const strukKertas = document.getElementById('strukKertas');
  const strukWarna = document.getElementById('strukWarna');
  const strukHalaman = document.getElementById('strukHalaman');
  const strukMetode = document.getElementById('strukMetode');
  const strukPengambilan = document.getElementById('strukPengambilan');
  const strukTotal = document.getElementById('strukTotal');

  const hargaKertas = {
    'a4_75': { nama: 'A4 Standard (75 GSM)', tambah: 0 },
    'a4_80': { nama: 'A4 Tebal (80 GSM)', tambah: 50 },
    'f4_80': { nama: 'F4 Folio (80 GSM)', tambah: 100 }
  };

  const hargaWarna = {
    'bw': { nama: 'Hitam Putih', harga: 350 },
    'color_std': { nama: 'Warna Standar', harga: 1000 },
    'color_full': { nama: 'Full Color Foto', harga: 2000 }
  };

  function updateKalkulator() {
    if (!pageInput || !strukTotal) return;

    let selectedPaper = 'a4_75';
    paperCards.forEach(function (card) {
      const radio = card.querySelector('input');
      if (radio && radio.checked) {
        selectedPaper = radio.value;
        card.classList.add('selected');
      } else {
        card.classList.remove('selected');
      }
    });

    let selectedColor = 'bw';
    colorCards.forEach(function (card) {
      const radio = card.querySelector('input');
      if (radio && radio.checked) {
        selectedColor = radio.value;
        card.classList.add('selected');
      } else {
        card.classList.remove('selected');
      }
    });

    let halaman = parseInt(pageInput.value, 10) || 1;
    if (halaman < 1) halaman = 1;

    const isDuplex = duplexToggle ? duplexToggle.checked : false;
    const isDelivery = deliveryToggle ? deliveryToggle.checked : false;

    const tarifPerHalaman = hargaWarna[selectedColor].harga + hargaKertas[selectedPaper].tambah;
    let subtotal = tarifPerHalaman * halaman;
    if (isDuplex && halaman > 1) {
      subtotal = Math.round(subtotal * 0.95);
    }
    const total = subtotal + (isDelivery ? 2000 : 0);

    if (strukKertas) strukKertas.textContent = hargaKertas[selectedPaper].nama;
    if (strukWarna) strukWarna.textContent = hargaWarna[selectedColor].nama;
    if (strukHalaman) strukHalaman.textContent = `${halaman} hlm x 1 rangkap`;
    if (strukMetode) strukMetode.textContent = isDuplex ? 'Bolak-Balik (Duplex)' : '1 Sisi (Simplex)';
    if (strukPengambilan) strukPengambilan.textContent = isDelivery ? 'Antar Kampus (+Rp 2.000)' : 'Ambil di Kiosk (Gratis)';
    strukTotal.textContent = formatRupiah(total);
  }

  paperCards.forEach(function (card) {
    card.addEventListener('click', function () {
      const radio = this.querySelector('input');
      if (radio) radio.checked = true;
      updateKalkulator();
    });
  });

  colorCards.forEach(function (card) {
    card.addEventListener('click', function () {
      const radio = this.querySelector('input');
      if (radio) radio.checked = true;
      updateKalkulator();
    });
  });

  if (pageInput) pageInput.addEventListener('input', updateKalkulator);
  if (duplexToggle) duplexToggle.addEventListener('change', updateKalkulator);
  if (deliveryToggle) deliveryToggle.addEventListener('change', updateKalkulator);

  const fileInput = document.getElementById('fileInput');
  const dropzoneTitle = document.getElementById('dropzoneTitle');

  if (fileInput && dropzoneTitle) {
    fileInput.addEventListener('change', function () {
      if (this.files && this.files.length > 0) {
        const file = this.files[0];
        const ukuranFormatted = file.size >= 1024 * 1024
          ? (file.size / (1024 * 1024)).toFixed(1) + ' MB'
          : Math.max(1, Math.round(file.size / 1024)) + ' KB';

        dropzoneTitle.textContent = `${file.name} (${ukuranFormatted}) — Mengarahkan ke halaman cetak...`;
        dropzoneTitle.style.color = '#0F6E4A';

        setTimeout(function () {
          window.location.href = '/cetak';
        }, 500);
      }
    });
  }

  function updateOperationalClock() {
    const now = new Date();
    const utcMs = now.getTime() + (now.getTimezoneOffset() * 60000);
    const wibDate = new Date(utcMs + (7 * 3600000));

    const currentHour = wibDate.getHours();
    const jam = String(currentHour).padStart(2, '0');
    const menit = String(wibDate.getMinutes()).padStart(2, '0');
    const detik = String(wibDate.getSeconds()).padStart(2, '0');
    const timeString = `${jam}:${menit}:${detik} WIB`;
    const isOnline = currentHour >= 7 && currentHour < 23;

    const digitalClock = document.getElementById('digitalClock');
    if (digitalClock) digitalClock.textContent = timeString;

    const operationalBadge = document.getElementById('operationalStatusBadge');
    const operationalDot = document.getElementById('operationalDot');
    const operationalStatusText = document.getElementById('operationalStatusText');

    if (operationalDot && operationalStatusText) {
      operationalDot.className = `status-indicator-dot ${isOnline ? 'online' : 'offline'}`;
      operationalStatusText.textContent = isOnline ? 'Layanan Kiosk & Operator Aktif' : 'Kiosk 24 Jam Aktif (Operator Istirahat)';
      if (operationalBadge) {
        operationalBadge.classList.toggle('is-online', isOnline);
        operationalBadge.classList.toggle('is-offline', !isOnline);
      }
    }
  }

  updateOperationalClock();
  setInterval(updateOperationalClock, 1000);

  async function lookupOrder(code) {
    const clean = String(code || '').trim().toUpperCase();
    if (!clean) return null;

    try {
      const res = await fetch(`${getApiBase()}/orders/track/${encodeURIComponent(clean)}`, {
        headers: { 'Accept': 'application/json' }
      });
      if (res.ok) {
        const json = await res.json();
        if (json && json.data) return json.data;
      }
    } catch (e) {}

    if (window.CepatikDB) {
      return window.CepatikDB.findOrderByTicket(clean);
    }
    return null;
  }

  function renderTimeline(order) {
    const isCampus = order.delivery_type === 'campus';
    const steps = isCampus
      ? ['Menunggu Cetak', 'Sedang Diproses', 'Sedang Diantar', 'Selesai']
      : ['Menunggu Cetak', 'Sedang Diproses', 'Siap Diambil', 'Selesai'];

    let activeIdx = steps.indexOf(order.status);
    if (order.status === 'Siap di Loker') activeIdx = 2;
    if (order.status === 'Menunggu Pembayaran') activeIdx = -1;

    return `
      <div class="ticket-timeline">
        ${steps.map(function (label, idx) {
          const done = idx <= activeIdx;
          return `
            <div class="ticket-timeline-step ${done ? 'is-done' : ''}">
              <span class="ticket-step-dot"></span>
              <span>${escapeHtml(label)}</span>
            </div>
          `;
        }).join('')}
      </div>
    `;
  }

  function renderTicketCard(order, detailed) {
    const ticket = order.ticket_code || order.id;
    const fileName = order.file_name || (order.file && order.file.nama) || 'Dokumen';
    const isCampus = order.delivery_type === 'campus';
    const methodLabel = isCampus ? 'Antar Area Kampus' : 'Ambil di Kiosk';
    const locationLabel = isCampus
      ? (order.delivery_location || order.kiosk_name || 'Kampus III UMM')
      : (order.kiosk_name || order.kiosk || 'Kiosk UMM');
    const total = order.formatted_total || formatRupiah(order.total_price || order.total || 0);
    const payStatus = String(order.payment_status || 'PAID').toUpperCase() === 'PAID' ? 'Lunas' : 'Menunggu Pembayaran';

    if (!detailed) {
      return `
        <div class="tracker-result-card">
          <div class="tracker-result-top">
            <span class="tracker-result-code">${escapeHtml(ticket)}</span>
            <span class="tracker-result-badge">${escapeHtml(order.status || 'Menunggu Cetak')}</span>
          </div>
          <div class="tracker-result-meta">
            <div><strong>Berkas:</strong> ${escapeHtml(fileName)}</div>
            <div><strong>Pengambilan:</strong> ${escapeHtml(methodLabel)} · ${escapeHtml(locationLabel)}</div>
            <div><strong>Pembayaran:</strong> ${escapeHtml(total)} (${escapeHtml(payStatus)})</div>
          </div>
          <div class="tracker-result-actions">
            <button type="button" class="text-link-subtle" onclick="openTicketScreenWithCode('${escapeHtml(ticket)}')">Lihat Rincian Lengkap</button>
            <button type="button" class="text-link-subtle" onclick="window.openCepatikChat && window.openCepatikChat('${escapeHtml(ticket)}')">Tanya Operator</button>
          </div>
        </div>
      `;
    }

    return `
      <div class="ticket-full-card">
        <div class="ticket-full-top">
          <div>
            <span class="ticket-full-label">Kode Tiket</span>
            <div class="ticket-full-code">${escapeHtml(ticket)}</div>
          </div>
          <span class="tracker-result-badge">${escapeHtml(order.status || 'Menunggu Cetak')}</span>
        </div>

        ${renderTimeline(order)}

        <div class="ticket-full-grid">
          <div><span>Berkas</span><strong>${escapeHtml(fileName)}</strong></div>
          <div><span>Spesifikasi</span><strong>${escapeHtml(order.pages || (order.file && order.file.halaman) || 1)} hlm · ${escapeHtml(order.kertas || order.paper_type || 'A4')} · ${escapeHtml(order.tinta || order.ink_mode || 'Hitam Putih')}</strong></div>
          <div><span>Metode</span><strong>${escapeHtml(methodLabel)}</strong></div>
          <div><span>Lokasi / Tujuan</span><strong>${escapeHtml(locationLabel)}</strong></div>
          ${isCampus ? `<div><span>Ruangan &amp; Penerima</span><strong>${escapeHtml(order.delivery_detail || '-')} (${escapeHtml(order.recipient_name || '-')})</strong></div>` : ''}
          <div><span>Pembayaran</span><strong>${escapeHtml(total)} · ${escapeHtml(order.payment_method_label || 'QRIS')} (${escapeHtml(payStatus)})</strong></div>
        </div>

        <div class="ticket-full-actions">
          <button type="button" class="btn btn-cek" onclick="openReviewFormForTicket('${escapeHtml(ticket)}')">Beri Rating</button>
          <button type="button" class="btn btn-cetak" onclick="window.openCepatikChat && window.openCepatikChat('${escapeHtml(ticket)}')">Tanya Operator</button>
        </div>
      </div>
    `;
  }

  const formTracker = document.getElementById('formTracker');
  const inputTiket = document.getElementById('inputTiket');
  const trackerResult = document.getElementById('trackerResult');

  if (formTracker && inputTiket && trackerResult) {
    formTracker.addEventListener('submit', async function (e) {
      e.preventDefault();
      const kode = inputTiket.value.trim().toUpperCase();
      if (!kode) {
        trackerResult.style.display = 'block';
        trackerResult.innerHTML = '<div class="tracker-error-box">Masukkan kode tiket terlebih dahulu (contoh: CPT-8492).</div>';
        return;
      }

      trackerResult.style.display = 'block';
      trackerResult.innerHTML = '<div class="tracker-loading-box">Memeriksa status tiket...</div>';

      const found = await lookupOrder(kode);
      if (!found) {
        trackerResult.innerHTML = `<div class="tracker-error-box">Kode tiket <strong>${escapeHtml(kode)}</strong> tidak ditemukan. Periksa kembali kode tiketmu atau tanya operator lewat chat.</div>`;
        return;
      }
      trackerResult.innerHTML = renderTicketCard(found, false);
    });
  }

  document.querySelectorAll('.btn-sample-code').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const code = this.getAttribute('data-ticket');
      if (inputTiket && formTracker && code) {
        inputTiket.value = code;
        formTracker.dispatchEvent(new Event('submit'));
      }
    });
  });

  const ticketModal = document.getElementById('ticketScreenModal');
  const btnOpenTicket = document.getElementById('btnOpenTicketScreen');
  const btnOpenTicketInline = document.getElementById('btnOpenTicketScreenInline');
  const btnCloseTicket = document.getElementById('btnCloseTicketScreen');
  const formTicketScreen = document.getElementById('formTicketScreen');
  const inputTicketScreen = document.getElementById('inputTicketScreen');
  const ticketScreenBody = document.getElementById('ticketScreenBody');

  async function runTicketScreenSearch(code) {
    if (!ticketScreenBody) return;
    const clean = String(code || '').trim().toUpperCase();
    if (!clean) return;
    ticketScreenBody.innerHTML = '<div class="ticket-screen-empty">Mencari data tiket di server...</div>';
    const found = await lookupOrder(clean);
    if (!found) {
      ticketScreenBody.innerHTML = `<div class="tracker-error-box">Tiket <strong>${escapeHtml(clean)}</strong> tidak ditemukan di database.</div>`;
      return;
    }
    ticketScreenBody.innerHTML = renderTicketCard(found, true);
  }

  function openTicketScreen(prefill) {
    if (!ticketModal) return;
    ticketModal.classList.add('is-open');
    ticketModal.setAttribute('aria-hidden', 'false');
    if (prefill && inputTicketScreen) {
      inputTicketScreen.value = prefill;
      runTicketScreenSearch(prefill);
    } else if (inputTicketScreen) {
      inputTicketScreen.focus();
    }
  }

  function closeTicketScreen() {
    if (!ticketModal) return;
    ticketModal.classList.remove('is-open');
    ticketModal.setAttribute('aria-hidden', 'true');
  }

  window.openTicketScreenWithCode = openTicketScreen;

  if (btnOpenTicket) btnOpenTicket.addEventListener('click', function () { openTicketScreen(inputTiket ? inputTiket.value.trim() : ''); });
  if (btnOpenTicketInline) btnOpenTicketInline.addEventListener('click', function () { openTicketScreen(inputTiket ? inputTiket.value.trim() : ''); });
  if (btnCloseTicket) btnCloseTicket.addEventListener('click', closeTicketScreen);
  if (ticketModal) {
    ticketModal.addEventListener('click', function (e) {
      if (e.target === ticketModal) closeTicketScreen();
    });
  }
  if (formTicketScreen && inputTicketScreen) {
    formTicketScreen.addEventListener('submit', function (e) {
      e.preventDefault();
      runTicketScreenSearch(inputTicketScreen.value);
    });
  }

  const kioskTrack = document.getElementById('homeKioskGrid');
  const btnKioskPrev = document.getElementById('btnKioskPrev');
  const btnKioskNext = document.getElementById('btnKioskNext');

  function updateKioskCarouselNav() {
    if (!kioskTrack || !btnKioskPrev || !btnKioskNext) return;
    const visibleCards = Array.from(kioskTrack.querySelectorAll('.kartu-kiosk')).filter(function (c) {
      return c.style.display !== 'none';
    });
    const isDesktop = window.innerWidth > 1024;
    const hasOverflow = kioskTrack.scrollWidth > kioskTrack.clientWidth + 6;
    const shouldShow = (isDesktop ? visibleCards.length > 3 : visibleCards.length > 1) && hasOverflow;

    btnKioskPrev.style.display = shouldShow ? 'inline-flex' : 'none';
    btnKioskNext.style.display = shouldShow ? 'inline-flex' : 'none';

    if (shouldShow) {
      btnKioskPrev.disabled = kioskTrack.scrollLeft <= 4;
      btnKioskNext.disabled = (kioskTrack.scrollLeft + kioskTrack.clientWidth) >= (kioskTrack.scrollWidth - 4);
    }
  }

  function slideKioskCarousel(direction) {
    if (!kioskTrack) return;
    const firstVisible = Array.from(kioskTrack.querySelectorAll('.kartu-kiosk')).find(function (c) {
      return c.style.display !== 'none';
    });
    const step = firstVisible ? (firstVisible.getBoundingClientRect().width + 18) : 340;
    kioskTrack.scrollBy({ left: direction * step, behavior: 'smooth' });
  }

  if (btnKioskPrev) btnKioskPrev.addEventListener('click', function () { slideKioskCarousel(-1); });
  if (btnKioskNext) btnKioskNext.addEventListener('click', function () { slideKioskCarousel(1); });
  if (kioskTrack) {
    kioskTrack.addEventListener('scroll', updateKioskCarouselNav, { passive: true });
    window.addEventListener('resize', updateKioskCarouselNav);
    setTimeout(updateKioskCarouselNav, 80);
  }

  const searchKioskInput = document.getElementById('inputSearchKiosk');
  if (searchKioskInput) {
    searchKioskInput.addEventListener('input', function () {
      const q = this.value.trim().toLowerCase();
      document.querySelectorAll('#homeKioskGrid .kartu-kiosk').forEach(function (card) {
        const name = card.getAttribute('data-kiosk-name') || '';
        card.style.display = name.indexOf(q) !== -1 ? '' : 'none';
      });
      if (kioskTrack) kioskTrack.scrollLeft = 0;
      updateKioskCarouselNav();
    });
  }

  const homeMapEl = document.getElementById('homeCampusMap');
  let homeMap = null;
  const homeMarkers = {};

  function initHomeMap() {
    if (!homeMapEl) return;
    const kiosks = Array.isArray(window.LARAVEL_DB_KIOSKS) ? window.LARAVEL_DB_KIOSKS : [];
    const spots = Array.isArray(window.CEPATIK_CAMPUS_SPOTS) ? window.CEPATIK_CAMPUS_SPOTS : [];

    if (typeof window.L !== 'undefined') {
      homeMap = window.L.map(homeMapEl, { scrollWheelZoom: false }).setView([-7.9218, 112.5990], 16);
      window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
      }).addTo(homeMap);

      kiosks.forEach(function (k) {
        if (!k.lat || !k.lng) return;
        const color = k.status === 'online' ? '#E06950' : '#78716C';
        const marker = window.L.circleMarker([k.lat, k.lng], {
          radius: 9,
          fillColor: color,
          color: '#FFFFFF',
          weight: 2.5,
          fillOpacity: 1
        }).addTo(homeMap);

        marker.bindPopup(`<strong>${escapeHtml(k.nama)}</strong><br>${escapeHtml(k.lokasi)}<br>Status: ${k.status === 'online' ? 'Online' : 'Perawatan'}`);
        homeMarkers[k.nama] = marker;
      });

      spots.forEach(function (s) {
        const marker = window.L.circleMarker([s.lat, s.lng], {
          radius: 6,
          fillColor: '#2D2825',
          color: '#FFFFFF',
          weight: 2,
          fillOpacity: 0.85
        }).addTo(homeMap);
        marker.bindPopup(`<strong>Titik Antar: ${escapeHtml(s.nama)}</strong><br>${escapeHtml(s.area)}<br>Estimasi: ${escapeHtml(s.eta)}`);
      });
    } else {
      homeMapEl.innerHTML = '<div class="map-offline-fallback">Peta interaktif Kampus III UMM memerlukan koneksi internet untuk memuat ubin peta. Pilih titik kiosk dari daftar di bawah.</div>';
    }
  }

  try {
    initHomeMap();
  } catch (e) {}

  document.querySelectorAll('.btn-focus-map').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const lat = parseFloat(this.getAttribute('data-lat'));
      const lng = parseFloat(this.getAttribute('data-lng'));
      const name = this.getAttribute('data-name');
      if (homeMap && !isNaN(lat) && !isNaN(lng)) {
        homeMap.setView([lat, lng], 17, { animate: true });
        if (homeMarkers[name]) homeMarkers[name].openPopup();
        homeMapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  });

  const ratingLabels = {
    1: '1 / 5 — Perlu Perbaikan',
    2: '2 / 5 — Kurang Memuaskan',
    3: '3 / 5 — Cukup Baik',
    4: '4 / 5 — Memuaskan',
    5: '5 / 5 — Sangat Puas'
  };

  function renderStarsHtml(score) {
    let html = '';
    for (let s = 1; s <= 5; s++) {
      html += `<svg class="review-star-svg ${s <= score ? 'is-filled' : ''}" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>`;
    }
    return html;
  }

  function applyReviewsMarquee(track) {
    if (!track) return;
    track.querySelectorAll('.is-marquee-clone').forEach(function (el) { el.remove(); });
    const originals = Array.from(track.children);
    if (originals.length === 0) return;

    originals.forEach(function (node) {
      const clone = node.cloneNode(true);
      clone.classList.add('is-marquee-clone');
      clone.setAttribute('aria-hidden', 'true');
      track.appendChild(clone);
    });

    const durationSec = Math.max(20, originals.length * 6.5);
    track.style.setProperty('--marquee-duration', durationSec + 's');
    track.classList.add('is-running');
  }

  async function refreshReviewsList() {
    const grid = document.getElementById('reviewsGridContainer');
    const avgEl = document.getElementById('reviewAverageVal');
    const cntEl = document.getElementById('reviewCountVal');
    if (!grid) return;

    try {
      const res = await fetch(`${getApiBase()}/reviews`, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) return;
      const json = await res.json();
      if (avgEl && json.average != null) avgEl.textContent = Number(json.average).toFixed(1);
      if (cntEl && json.count != null) cntEl.textContent = String(json.count);

      const items = Array.isArray(json.data) ? json.data : [];
      if (items.length === 0) return;

      grid.classList.remove('is-running');
      grid.innerHTML = items.map(function (r) {
        return `
          <article class="testimoni-card review-slide-card">
            <div>
              <div class="testimoni-top">
                <span class="badge-verified-ticket">${r.is_verified ? 'Pesanan Terverifikasi' : 'Ulasan Pengguna'}</span>
                <div class="review-stars-display">${renderStarsHtml(r.rating)}</div>
              </div>
              <p class="testimoni-text">"${escapeHtml(r.comment)}"</p>
            </div>
            <div>
              <div class="testimoni-order-spec">${escapeHtml(r.order_summary || 'Layanan Cetak Cepatik')}</div>
              <div class="testimoni-student">
                <div class="testimoni-avatar">${escapeHtml(r.initials || 'M')}</div>
                <div class="testimoni-author">
                  <h3>${escapeHtml(r.reviewer_name)}</h3>
                  <p>${escapeHtml(r.faculty || 'Mahasiswa UMM')}</p>
                </div>
              </div>
            </div>
          </article>
        `;
      }).join('');
      applyReviewsMarquee(grid);
    } catch (e) {}
  }

  applyReviewsMarquee(document.getElementById('reviewsGridContainer'));

  const reviewFormCard = document.getElementById('reviewFormCard');
  const btnToggleReview = document.getElementById('btnToggleReviewForm');
  const btnCancelReview = document.getElementById('btnCancelReviewForm');
  const formReview = document.getElementById('formSubmitReview');
  const starPicker = document.getElementById('homeStarPicker');
  const inputRating = document.getElementById('inputReviewRating');
  const starLabel = document.getElementById('homeStarLabel');

  function setSelectedRating(val) {
    const score = Math.max(1, Math.min(5, Number(val) || 5));
    if (inputRating) inputRating.value = String(score);
    if (starLabel) starLabel.textContent = ratingLabels[score] || `${score} / 5`;
    if (starPicker) {
      starPicker.querySelectorAll('.star-pick-btn').forEach(function (b) {
        b.classList.toggle('active', Number(b.getAttribute('data-rating')) <= score);
      });
    }
  }

  if (starPicker) {
    starPicker.querySelectorAll('.star-pick-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        setSelectedRating(this.getAttribute('data-rating'));
      });
    });
  }

  if (btnToggleReview && reviewFormCard) {
    btnToggleReview.addEventListener('click', function () {
      const open = reviewFormCard.style.display === 'none';
      reviewFormCard.style.display = open ? 'block' : 'none';
    });
  }

  if (btnCancelReview && reviewFormCard) {
    btnCancelReview.addEventListener('click', function () {
      reviewFormCard.style.display = 'none';
    });
  }

  window.openReviewFormForTicket = function (ticketCode) {
    closeTicketScreen();
    if (reviewFormCard) reviewFormCard.style.display = 'block';
    const ticketField = document.getElementById('inputReviewTicket');
    if (ticketField && ticketCode) ticketField.value = ticketCode;
    const section = document.getElementById('testimoni');
    if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };

  if (formReview) {
    formReview.addEventListener('submit', async function (e) {
      e.preventDefault();
      const fb = document.getElementById('reviewFormFeedback');
      const btnSend = document.getElementById('btnSendReview');
      if (btnSend) btnSend.disabled = true;
      if (fb) { fb.textContent = 'Mengirim ulasan...'; fb.className = 'review-feedback-msg'; }

      try {
        const res = await fetch(`${getApiBase()}/reviews`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify({
            reviewer_name: document.getElementById('inputReviewName').value.trim(),
            faculty: document.getElementById('inputReviewFaculty').value.trim(),
            ticket_code: document.getElementById('inputReviewTicket').value.trim(),
            rating: parseInt(inputRating ? inputRating.value : '5', 10),
            comment: document.getElementById('inputReviewComment').value.trim()
          })
        });
        const json = await res.json();
        if (!res.ok) {
          if (fb) { fb.textContent = json.message || 'Gagal mengirim ulasan.'; fb.className = 'review-feedback-msg is-error'; }
        } else {
          if (fb) { fb.textContent = json.message || 'Ulasan terkirim.'; fb.className = 'review-feedback-msg is-success'; }
          formReview.reset();
          setSelectedRating(5);
          await refreshReviewsList();
          setTimeout(function () {
            if (reviewFormCard) reviewFormCard.style.display = 'none';
            if (fb) fb.textContent = '';
          }, 1200);
        }
      } catch (err) {
        if (fb) { fb.textContent = 'Gagal terhubung ke server.'; fb.className = 'review-feedback-msg is-error'; }
      }
      if (btnSend) btnSend.disabled = false;
    });
  }

  const btnMobileMenu = document.getElementById('btnMobileMenu');
  const mobileNavDrawer = document.getElementById('mobileNavDrawer');
  if (btnMobileMenu && mobileNavDrawer) {
    btnMobileMenu.addEventListener('click', function () {
      const willOpen = mobileNavDrawer.style.display === 'none';
      mobileNavDrawer.style.display = willOpen ? 'flex' : 'none';
      btnMobileMenu.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
    mobileNavDrawer.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        mobileNavDrawer.style.display = 'none';
        btnMobileMenu.setAttribute('aria-expanded', 'false');
      });
    });
  }

  updateKalkulator();
});
