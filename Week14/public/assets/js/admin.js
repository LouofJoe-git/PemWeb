const KIOSK_KEYWORDS = {
  'umm_perpus': ['perpustakaan', 'perpus', 'ui'],
  'umm_gkb1': ['gkb 1', 'gkb1', 'itb'],
  'umm_gkb2': ['gkb 2', 'gkb2', 'ugm'],
  'umm_lab_it': ['lab informatika', 'lab komputer', 'lab_it'],
  'umm_kantin_teknik': ['kantin teknik', 'rektorat']
};

const STATUS_OPTIONS = [
  'Menunggu Cetak',
  'Sedang Diproses',
  'Siap Diambil',
  'Selesai'
];

let apiOrders = [];
let apiKiosks = Array.isArray(window.LARAVEL_DB_KIOSKS) ? [...window.LARAVEL_DB_KIOSKS] : [];
let currentFilter = 'Semua';
let searchQuery = '';
let currentKioskFilter = 'all';
let currentAdminSession = null;

function getApiBase() {
  const loc = window.location;
  if (loc.pathname.toLowerCase().indexOf('/week14/') !== -1) {
    return `${loc.protocol}//${loc.hostname}:${loc.port || '8000'}/Week14/api`;
  }
  if (loc.port && loc.port !== '8000') {
    return `${loc.protocol}//${loc.hostname}:8000/api`;
  }
  return '/api';
}

function resolveStorageUrl(path) {
  if (!path) return null;
  if (/^https?:\/\//i.test(path)) return path;
  const clean = String(path).replace(/^\/+/, '');
  const loc = window.location;
  if (loc.pathname.toLowerCase().indexOf('/week14/') !== -1) {
    return `/Week14/${clean}`;
  }
  if (loc.port && loc.port !== '8000') {
    return `${loc.protocol}//${loc.hostname}:8000/${clean}`;
  }
  return `/${clean}`;
}

function getLoginPageUrl() {
  return window.location.pathname.toLowerCase().indexOf('.php') !== -1 ? 'login.php' : '/login';
}

function getJwtToken() {
  try {
    const direct = sessionStorage.getItem('cepatik_jwt_token') || localStorage.getItem('cepatik_jwt_token');
    if (direct) return direct;
    const session = getAdminSession();
    return session && session.jwtToken ? session.jwtToken : '';
  } catch (e) {
    return '';
  }
}

function getAuthHeaders(includeJsonContentType = false) {
  const headers = {
    'Accept': 'application/json'
  };
  const token = getJwtToken();
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }
  if (includeJsonContentType) {
    headers['Content-Type'] = 'application/json';
  }
  return headers;
}

function clearAuthAndRedirect(message) {
  try {
    sessionStorage.removeItem('cepatik_admin_session');
    sessionStorage.removeItem('cepatik_jwt_token');
    localStorage.removeItem('cepatik_admin_session');
    localStorage.removeItem('cepatik_jwt_token');
  } catch (e) {}

  if (message) {
    showToast(message, 'toast-warning');
  }
  setTimeout(() => {
    window.location.href = getLoginPageUrl();
  }, 600);
}

function getAdminSession() {
  try {
    const raw = sessionStorage.getItem('cepatik_admin_session') || localStorage.getItem('cepatik_admin_session');
    if (!raw) return null;
    return JSON.parse(raw);
  } catch (e) {
    return null;
  }
}

function checkAdminAuth() {
  const token = getJwtToken();
  if (!token) {
    clearAuthAndRedirect('Silakan masuk terlebih dahulu untuk mengakses Panel Admin.');
    return null;
  }
  const session = getAdminSession();
  if (!session || !session.username) {
    return {
      username: 'admin@cepatik.id',
      nama: 'Admin Pusat Cepatik',
      role: 'Super Admin',
      kioskId: 'all',
      kioskName: 'Semua Lokasi Kiosk UMM',
      jwtToken: token
    };
  }
  return session;
}

function logoutAdmin() {
  if (confirm('Apakah Anda yakin ingin keluar dari sesi admin kiosk ini?')) {
    clearAuthAndRedirect('Berhasil keluar. Mengalihkan ke halaman masuk...');
  }
}

function setupOperatorProfileUI(session) {
  if (!session) return;

  const operatorNameEl = document.getElementById('operatorNameDisplay');
  const operatorRoleEl = document.getElementById('operatorRoleDisplay');
  const operatorAvatarEl = document.getElementById('operatorAvatar');
  const topbarKioskEl = document.getElementById('activeKioskTopbar');
  const kioskSwitcherWrap = document.getElementById('kioskSwitcherWrap');
  const selectKioskFilter = document.getElementById('selectKioskAdminFilter');

  const displayName = session.nama || session.displayName || session.username || 'Admin';
  const kioskName = session.kioskName || session.kioskTitle || 'Kiosk Perpustakaan Pusat UMM (Lt. 1)';
  const roleLabel = session.role || (session.kioskId === 'all' ? 'Super Admin' : 'Operator Kiosk');

  if (operatorNameEl) operatorNameEl.textContent = displayName;
  if (operatorRoleEl) operatorRoleEl.textContent = `${roleLabel} · ${kioskName}`;
  if (operatorAvatarEl) {
    operatorAvatarEl.textContent = displayName.charAt(0).toUpperCase();
  }
  if (topbarKioskEl) {
    topbarKioskEl.innerHTML = `<strong>${escapeHtml(kioskName)}</strong> (Online 24/7)`;
  }

  if (roleLabel === 'Super Admin' || session.kioskId === 'all') {
    currentKioskFilter = 'all';
    if (kioskSwitcherWrap) kioskSwitcherWrap.style.display = 'inline-flex';
    if (selectKioskFilter) selectKioskFilter.value = 'all';
  } else {
    currentKioskFilter = session.kioskId || 'all';
    if (kioskSwitcherWrap) kioskSwitcherWrap.style.display = 'inline-flex';
    if (selectKioskFilter && session.kioskId) {
      selectKioskFilter.value = session.kioskId;
    }
  }
}

// =============================================================================
// 2. UTILITAS FORMATTING & NORMALISASI DATA API
// =============================================================================
function escapeHtml(value) {
  return String(value == null ? '' : value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function formatRupiah(angka) {
  const num = Number(angka) || 0;
  return 'Rp ' + num.toLocaleString('id-ID');
}

function getFileExtension(filename) {
  if (!filename) return 'DOC';
  const parts = String(filename).split('.');
  return parts.length > 1 ? parts.pop().toUpperCase() : 'DOC';
}

function getFileBadgeStyle(ext) {
  switch (ext) {
    case 'PDF':
      return { bg: '#FEE2E2', color: '#DC2626', border: '#FECACA' };
    case 'DOC':
    case 'DOCX':
      return { bg: '#EFF6FF', color: '#2563EB', border: '#BFDBFE' };
    case 'PPT':
    case 'PPTX':
      return { bg: '#FFF7ED', color: '#EA580C', border: '#FFEDD5' };
    case 'PNG':
    case 'JPG':
    case 'JPEG':
    case 'WEBP':
      return { bg: '#F3E8FF', color: '#9333EA', border: '#E9D5FF' };
    default:
      return { bg: '#F3F4F6', color: '#4B5563', border: '#E5E7EB' };
  }
}

function getStatusBadgeClass(status) {
  switch (status) {
    case 'Menunggu Cetak':
      return 'menunggu';
    case 'Sedang Diproses':
      return 'proses';
    case 'Siap Diambil':
    case 'Siap di Loker':
      return 'siap';
    case 'Selesai':
      return 'selesai';
    default:
      return 'menunggu';
  }
}

function normalizeApiOrder(item) {
  const rawFileObj = typeof item.file === 'object' && item.file !== null ? item.file : null;
  const fileName = item.file_name || (rawFileObj && rawFileObj.nama) || 'Dokumen.pdf';
  const pages = Number(item.pages || (rawFileObj && rawFileObj.halaman) || 1);
  const fileSize = item.file_size || (rawFileObj && rawFileObj.ukuran) || '1.2 MB';
  const dbId = Number(item.db_id || item.id || 0);
  const ticketCode = item.ticket_code || (typeof item.id === 'string' ? item.id : `CPT-${dbId}`);
  const total = Number(item.total_price != null ? item.total_price : (item.total || 0));

  return {
    db_id: dbId,
    id: ticketCode,
    ticket_code: ticketCode,
    file_name: fileName,
    file_size: fileSize,
    pages: pages,
    copies: Number(item.copies || item.rangkap || 1),
    paper_type: item.paper_type || 'a4_75',
    ink_mode: item.ink_mode || 'bw',
    finishing: item.finishing || 'none',
    is_duplex: Boolean(item.is_duplex != null ? item.is_duplex : item.duplex),
    kiosk_name: item.kiosk_name || item.kiosk || 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
    kertas: item.kertas || item.paper_type || 'A4 Standard',
    tinta: item.tinta || item.ink_mode || 'Hitam Putih',
    duplex: Boolean(item.is_duplex != null ? item.is_duplex : item.duplex),
    rangkap: Number(item.copies || item.rangkap || 1),
    jilid: item.jilid || 'Tanpa Jilid',
    total: total,
    formatted_total: item.formatted_total || formatRupiah(total),
    pin: item.pin || '0000',
    kiosk: item.kiosk_name || item.kiosk || 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
    status: item.status || 'Menunggu Cetak',
    waktu: item.display_time || item.waktu || 'Hari ini',
    tanggal: item.tanggal || 'Hari ini',
    image: item.image || null,
    image_url: resolveStorageUrl(item.image_url),
    is_image: Boolean(item.is_image),
    file: {
      nama: fileName,
      ukuran: fileSize,
      halaman: pages,
      terhapus: Boolean((rawFileObj && rawFileObj.terhapus) || item.status === 'Selesai')
    }
  };
}

function orderMatchesKiosk(order, kioskFilter) {
  if (!kioskFilter || kioskFilter === 'all') return true;
  const keywords = KIOSK_KEYWORDS[kioskFilter];
  if (!keywords) return true;
  const kioskStr = (order.kiosk || '').toLowerCase();
  if (Array.isArray(keywords)) {
    return keywords.some(kw => kioskStr.includes(kw.toLowerCase()));
  }
  return kioskStr.includes(String(keywords).toLowerCase());
}

// =============================================================================
// 3. TASK 02 — CONSUME GET API (GET /api/orders & GET /api/kiosks)
// =============================================================================
async function fetchOrdersFromApi(showFeedback = false) {
  const tbody = document.getElementById('adminOrderTableBody');
  const emptyState = document.getElementById('emptyOrderState');

  if (tbody && apiOrders.length === 0) {
    tbody.innerHTML = '<tr class="admin-loading-row"><td colspan="7">Memuat daftar pesanan...</td></tr>';
  }
  if (emptyState) emptyState.style.display = 'none';

  try {
    const res = await fetch(`${getApiBase()}/orders`, {
      method: 'GET',
      headers: getAuthHeaders(false)
    });

    if (res.status === 401) {
      clearAuthAndRedirect('Sesi Anda telah berakhir. Silakan masuk kembali.');
      return;
    }

    const result = await res.json();
    if (!res.ok) {
      throw new Error(result.message || 'Gagal memuat daftar pesanan.');
    }

    const rawList = Array.isArray(result.data) ? result.data : [];
    apiOrders = rawList.map(normalizeApiOrder);
    renderTable();

    if (showFeedback) {
      showToast(`Daftar pesanan diperbarui (${apiOrders.length} pesanan).`, 'toast-success');
    }
  } catch (err) {
    console.error('Gagal mengambil daftar pesanan:', err);
    if (tbody) {
      tbody.innerHTML = `
        <tr class="admin-loading-row">
          <td colspan="7" style="color: #DC2626;">
            Tidak dapat memuat data pesanan dari server.
            <button type="button" class="btn btn-cek" onclick="fetchOrdersFromApi(true)" style="margin-left:10px; font-size:12px; padding:5px 12px;">Coba Lagi</button>
          </td>
        </tr>
      `;
    }
    showToast('Gagal terhubung ke server pesanan.', 'toast-warning');
  }
}

async function fetchKiosksFromApi() {
  try {
    const res = await fetch(`${getApiBase()}/kiosks`, {
      method: 'GET',
      headers: getAuthHeaders(false)
    });

    if (res.status === 401) return;
    const result = await res.json();
    if (!res.ok || !Array.isArray(result.data)) return;

    apiKiosks = result.data;
    renderKioskCards();
  } catch (err) {
    console.error('Gagal mengambil data kiosk:', err);
  }
}

function renderKioskCards() {
  const container = document.getElementById('kioskGridCards');
  const activeMetricEl = document.getElementById('metricActiveKiosks');
  if (!container || !Array.isArray(apiKiosks) || apiKiosks.length === 0) return;

  const onlineCount = apiKiosks.filter(k => Boolean(k.is_online)).length;
  if (activeMetricEl) {
    activeMetricEl.textContent = `${onlineCount} / ${apiKiosks.length} Kiosk`;
  }

  container.innerHTML = apiKiosks.map((kiosk) => {
    const id = Number(kiosk.db_id || kiosk.id);
    const code = escapeHtml(kiosk.kiosk_code || 'KSK');
    const name = escapeHtml(kiosk.name || kiosk.nama || 'Kiosk Cepatik');
    const a4Pct = Number(kiosk.a4_percentage != null ? kiosk.a4_percentage : 80);
    const f4Pct = Number(kiosk.f4_percentage != null ? kiosk.f4_percentage : 60);
    const isOnline = Boolean(kiosk.is_online);
    const a4Class = a4Pct > 50 ? 'fill-emerald' : (a4Pct > 20 ? 'fill-amber' : 'fill-rose');
    const f4Class = f4Pct > 50 ? 'fill-emerald' : (f4Pct > 20 ? 'fill-amber' : 'fill-rose');

    return `
      <article class="kiosk-ssr-card ${isOnline ? '' : 'is-offline'}">
        <div>
          <div class="kiosk-card-header">
            <span class="kiosk-card-id">${code}</span>
            ${isOnline
              ? '<span class="kiosk-badge-status status-online"><span class="status-dot"></span> Online</span>'
              : '<span class="kiosk-badge-status status-offline"><span class="status-dot" style="background:#DC2626; box-shadow:none;"></span> Offline</span>'
            }
          </div>
          <h3 class="kiosk-location-title">${name}</h3>
        </div>

        <div class="kiosk-hardware-mini">
          <div class="kiosk-bar-item">
            <div class="kiosk-bar-label">
              <span>Tray A4:</span>
              <strong>${a4Pct}%</strong>
            </div>
            <div class="kiosk-bar-track">
              <div class="kiosk-bar-fill ${a4Class}" style="width: ${a4Pct}%;"></div>
            </div>
          </div>

          <div class="kiosk-bar-item">
            <div class="kiosk-bar-label">
              <span>Tray F4:</span>
              <strong>${f4Pct}%</strong>
            </div>
            <div class="kiosk-bar-track">
              <div class="kiosk-bar-fill ${f4Class}" style="width: ${f4Pct}%;"></div>
            </div>
          </div>
        </div>

        <div class="kiosk-footer-info">
          <span>Status Operasional:</span>
          <button type="button"
                  onclick="toggleKioskStatus(${id}, ${!isOnline}, ${isOnline ? a4Pct : 90}, ${isOnline ? f4Pct : 80})"
                  style="background:none; border:none; cursor:pointer; font-size:11px; font-weight:800; color: ${isOnline ? '#059669' : '#DC2626'};"
                  title="Ubah Status Online/Offline">
            ${isOnline ? '✓ Standby (Ubah Status)' : '✕ Maintenance (Aktifkan)'}
          </button>
        </div>
      </article>
    `;
  }).join('');
}

async function toggleKioskStatus(kioskId, nextOnline, a4Pct, f4Pct) {
  try {
    const res = await fetch(`${getApiBase()}/kiosks/${kioskId}`, {
      method: 'PUT',
      headers: getAuthHeaders(true),
      body: JSON.stringify({
        is_online: nextOnline,
        a4_percentage: a4Pct,
        f4_percentage: f4Pct
      })
    });

    if (res.status === 401) {
      clearAuthAndRedirect('Sesi Anda telah berakhir. Silakan masuk kembali.');
      return;
    }

    const result = await res.json();
    if (!res.ok) {
      showToast(result.message || 'Gagal memperbarui status kiosk.', 'toast-warning');
      return;
    }

    await fetchKiosksFromApi();
    showToast(`Status mesin kiosk berhasil diperbarui menjadi ${nextOnline ? 'Online' : 'Offline'}.`, 'toast-success');
  } catch (err) {
    console.error(err);
    showToast('Tidak dapat menghubungi server untuk memperbarui kiosk.', 'toast-warning');
  }
}

// =============================================================================
// 4. METRIK HEADER & RENDERING TABEL DINAMIS
// =============================================================================
function updateMetrics(allOrders) {
  const orders = allOrders.filter(o => orderMatchesKiosk(o, currentKioskFilter));

  const totalOrdersEl = document.getElementById('metricTotalOrders');
  const totalRevenueEl = document.getElementById('metricTotalRevenue');
  const pendingOrdersEl = document.getElementById('metricPendingOrders');
  const completedOrdersEl = document.getElementById('metricCompletedOrders');

  const countTotal = orders.length;
  const countPending = orders.filter(o => o.status === 'Menunggu Cetak' || o.status === 'Sedang Diproses').length;
  const countCompleted = orders.filter(o => o.status === 'Selesai' || o.status === 'Siap Diambil' || o.status === 'Siap di Loker').length;
  const sumRevenue = orders.reduce((acc, curr) => acc + (Number(curr.total) || 0), 0);

  if (totalOrdersEl) totalOrdersEl.textContent = `${countTotal} Pesanan`;
  if (totalRevenueEl) totalRevenueEl.textContent = formatRupiah(sumRevenue);
  if (pendingOrdersEl) pendingOrdersEl.textContent = `${countPending} Antrean`;
  if (completedOrdersEl) completedOrdersEl.textContent = `${countCompleted} Selesai`;

  updateFilterCounts(orders);
}

function updateFilterCounts(orders) {
  const countElMap = {
    'Semua': orders.length,
    'Menunggu Cetak': orders.filter(o => o.status === 'Menunggu Cetak').length,
    'Sedang Diproses': orders.filter(o => o.status === 'Sedang Diproses').length,
    'Siap Diambil': orders.filter(o => o.status === 'Siap Diambil' || o.status === 'Siap di Loker').length,
    'Siap di Loker': orders.filter(o => o.status === 'Siap Diambil' || o.status === 'Siap di Loker').length,
    'Selesai': orders.filter(o => o.status === 'Selesai').length
  };

  document.querySelectorAll('.admin-filter-btn').forEach(btn => {
    const filterName = btn.getAttribute('data-filter');
    const badge = btn.querySelector('.admin-filter-count');
    if (badge && countElMap[filterName] !== undefined) {
      badge.textContent = countElMap[filterName];
    }
  });
}

function renderTable() {
  updateMetrics(apiOrders);

  const tbody = document.getElementById('adminOrderTableBody');
  const emptyState = document.getElementById('emptyOrderState');
  if (!tbody) return;

  const filtered = apiOrders.filter(order => {
    if (!orderMatchesKiosk(order, currentKioskFilter)) return false;
    if (currentFilter !== 'Semua' && order.status !== currentFilter) return false;

    if (searchQuery.trim() !== '') {
      const q = searchQuery.toLowerCase().trim();
      const match =
        (order.ticket_code || '').toLowerCase().includes(q) ||
        (order.file_name || '').toLowerCase().includes(q) ||
        (order.pin || '').toLowerCase().includes(q) ||
        (order.kiosk || '').toLowerCase().includes(q);
      if (!match) return false;
    }

    return true;
  });

  if (filtered.length === 0) {
    tbody.innerHTML = '';
    if (emptyState) emptyState.style.display = 'block';
    return;
  }

  if (emptyState) emptyState.style.display = 'none';

  tbody.innerHTML = filtered.map((order) => {
    const orderId = escapeHtml(order.ticket_code);
    const rawFileName = escapeHtml(order.file_name);
    const fileSize = escapeHtml(order.file_size);
    const filePages = Number(order.pages) || 1;
    const fileExt = escapeHtml(getFileExtension(order.file_name));
    const badgeStyle = getFileBadgeStyle(getFileExtension(order.file_name));

    const kertas = escapeHtml(order.kertas);
    const tinta = escapeHtml(order.tinta);
    const duplex = order.duplex ? 'Duplex (Bolak-balik)' : '1 Sisi (Simplex)';
    const rangkap = `${order.rangkap || 1}x Rangkap`;
    const jilid = escapeHtml(order.jilid);

    const statusBadgeClass = getStatusBadgeClass(order.status);
    const waktuTampil = escapeHtml(order.waktu);
    const tanggalTampil = escapeHtml(order.tanggal);
    const kioskShort = escapeHtml((order.kiosk || 'Kiosk Kampus').split('(')[0].trim());
    const totalHarga = escapeHtml(order.formatted_total || formatRupiah(order.total));
    const safeImageUrl = order.image_url ? escapeHtml(order.image_url) : '';

    const selectOptions = STATUS_OPTIONS.map(opt => {
      const isSelected = order.status === opt ? 'selected' : '';
      return `<option value="${opt}" ${isSelected}>${opt}</option>`;
    }).join('');

    return `
      <tr data-order-id="${orderId}" data-db-id="${order.db_id}">
        <td>
          <span class="badge-ticket" title="Klik untuk salin kode tiket" onclick="copyToClipboard('${orderId}')" style="cursor: pointer;">
            ${orderId}
          </span>
        </td>

        <td>
          <div style="font-weight: 700; color: var(--text-dark);">${waktuTampil}</div>
          <div style="font-size: 11px; color: var(--text-muted);">${tanggalTampil}</div>
          <div style="font-size: 10.5px; color: #059669; font-weight: 600; margin-top: 2px;">
            📍 ${kioskShort}
          </div>
        </td>

        <td>
          <div class="admin-file-cell">
            ${safeImageUrl && order.is_image ? `
              <a href="${safeImageUrl}" target="_blank" rel="noopener noreferrer" title="Lihat pratinjau foto">
                <img src="${safeImageUrl}" alt="Pratinjau foto ${rawFileName}" width="42" height="42" loading="lazy" decoding="async" style="width:42px; height:42px; object-fit:cover; border-radius:8px; border:1px solid #E5E7EB; display:block;">
              </a>
            ` : `
              ${safeImageUrl ? `
                <a href="${safeImageUrl}" target="_blank" title="Buka berkas dokumen" style="text-decoration:none;">
                  <div class="admin-file-icon" style="background:${badgeStyle.bg}; color:${badgeStyle.color}; border-color:${badgeStyle.border};">
                    ${fileExt}
                  </div>
                </a>
              ` : `
                <div class="admin-file-icon" style="background:${badgeStyle.bg}; color:${badgeStyle.color}; border-color:${badgeStyle.border};">
                  ${fileExt}
                </div>
              `}
            `}
            <div class="admin-file-meta">
              <h3 title="${rawFileName}">${rawFileName}</h3>
              <p>${filePages} Hlm · ${fileSize} · ${rangkap}${order.image ? (order.is_image ? ' · 🖼️ Foto' : ' · 📄 Berkas') : ''}</p>
              ${order.file && order.file.terhapus ? `
                <div style="font-size: 10.5px; color: #059669; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; margin-top: 2px;">
                  🔒 Berkas Dihapus (Retensi Selesai)
                </div>
              ` : ''}
            </div>
          </div>
        </td>

        <td>
          <div class="admin-specs-cell">
            <span class="badge-spec">${kertas}</span>
            <span class="badge-spec ${order.tinta.includes('Color') || order.tinta.includes('Warna') ? 'spec-color' : ''}">${tinta}</span>
            <span class="badge-spec ${order.duplex ? 'spec-duplex' : ''}">${duplex}</span>
            ${order.jilid !== 'Tanpa Jilid' ? `<span class="badge-spec spec-jilid">📚 ${jilid}</span>` : ''}
          </div>
        </td>

        <td>
          <div style="font-weight: 900; color: var(--text-dark); font-size: 14px;">${totalHarga}</div>
          <span style="font-size: 10px; color: #059669; font-weight: 800; background: #ECFDF5; padding: 2px 6px; border-radius: 4px; border: 1px solid #A7F3D0; display: inline-block; margin-top: 2px;">
            ✓ QRIS Lunas
          </span>
        </td>

        <td>
          <div class="admin-status-wrap">
            <span class="badge-status ${statusBadgeClass}">
              <span class="status-dot"></span>
              <span>${escapeHtml(order.status)}</span>
            </span>
            <select class="admin-select-status" onchange="handleStatusChange(${order.db_id}, '${orderId}', this.value)" title="Ubah Status Pesanan">
              ${selectOptions}
            </select>
          </div>
        </td>

        <td>
          <div class="admin-actions-cell">
            <button type="button" class="btn-action" onclick="openEditOrderModal(${order.db_id})" style="font-weight:700;" title="Ubah rincian pesanan">
              <span>Edit</span>
            </button>
            <button type="button" class="btn-action btn-action-print" onclick="cetakStruk('${orderId}')" title="Cetak struk pengambilan">
              <svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
              </svg>
              <span>Struk</span>
            </button>
            <button type="button" class="btn-action btn-action-delete" onclick="hapusPesanan(${order.db_id}, '${orderId}')" title="Hapus pesanan ini">
              <svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <polyline points="3 6 5 6 21 6"></polyline>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
              </svg>
            </button>
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

// =============================================================================
// 5. TASK 03 — CONNECT CRUD KE FRONTEND (POST, PUT, DELETE)
// =============================================================================
function setModalError(message) {
  const errEl = document.getElementById('orderModalError');
  if (!errEl) return;
  if (!message) {
    errEl.textContent = '';
    errEl.classList.remove('show');
  } else {
    errEl.textContent = message;
    errEl.classList.add('show');
  }
}

function openCreateOrderModal() {
  const modal = document.getElementById('orderFormModal');
  const form = document.getElementById('adminOrderForm');
  if (!modal || !form) return;

  form.reset();
  document.getElementById('modal_order_id').value = '';
  document.getElementById('modal_pages').value = '10';
  document.getElementById('modal_copies').value = '1';
  document.getElementById('modal_status').value = 'Menunggu Cetak';
  document.getElementById('orderModalTitle').textContent = 'Tambah Pesanan Cetak Baru';
  document.getElementById('orderModalSubtitle').textContent = 'Masukkan rincian berkas dan pengaturan cetak untuk membuat tiket antrean baru';
  document.getElementById('btnSubmitOrderModal').innerHTML = '<span>Simpan Pesanan</span>';
  setModalError('');

  modal.classList.add('is-open');
  const nameInput = document.getElementById('modal_file_name');
  if (nameInput) nameInput.focus();
}

function openEditOrderModal(dbId) {
  const order = apiOrders.find(o => Number(o.db_id) === Number(dbId));
  if (!order) {
    showToast('Data pesanan tidak ditemukan.', 'toast-warning');
    return;
  }

  const modal = document.getElementById('orderFormModal');
  const form = document.getElementById('adminOrderForm');
  if (!modal || !form) return;

  form.reset();
  document.getElementById('modal_order_id').value = String(order.db_id);
  document.getElementById('modal_file_name').value = order.file_name || '';
  document.getElementById('modal_paper_type').value = order.paper_type || 'a4_75';
  document.getElementById('modal_ink_mode').value = order.ink_mode || 'bw';
  document.getElementById('modal_pages').value = String(order.pages || 1);
  document.getElementById('modal_copies').value = String(order.copies || 1);
  document.getElementById('modal_finishing').value = order.finishing || 'none';
  document.getElementById('modal_status').value = order.status || 'Menunggu Cetak';
  document.getElementById('modal_kiosk_name').value = order.kiosk_name || 'Kiosk Perpustakaan Pusat UMM (Lt. 1)';
  document.getElementById('modal_is_duplex').checked = Boolean(order.is_duplex);

  document.getElementById('orderModalTitle').textContent = `Edit Pesanan [${order.ticket_code}]`;
  document.getElementById('orderModalSubtitle').textContent = 'Perbarui rincian cetakan, lokasi kiosk, atau status pengerjaan';
  document.getElementById('btnSubmitOrderModal').innerHTML = '<span>Simpan Perubahan</span>';
  setModalError('');

  modal.classList.add('is-open');
}

function closeOrderModal() {
  const modal = document.getElementById('orderFormModal');
  if (modal) modal.classList.remove('is-open');
  setModalError('');
}

function extractFirstValidationError(result, fallbackMsg) {
  if (result && result.errors && typeof result.errors === 'object') {
    const keys = Object.keys(result.errors);
    if (keys.length > 0 && Array.isArray(result.errors[keys[0]]) && result.errors[keys[0]].length > 0) {
      return result.errors[keys[0]][0];
    }
  }
  return (result && result.message) ? result.message : fallbackMsg;
}

async function handleOrderFormSubmit(e) {
  e.preventDefault();
  setModalError('');

  const orderId = document.getElementById('modal_order_id').value.trim();
  const isEdit = orderId !== '';
  const submitBtn = document.getElementById('btnSubmitOrderModal');
  const fileInput = document.getElementById('modal_image');
  const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;

  const payload = {
    file_name: document.getElementById('modal_file_name').value.trim(),
    paper_type: document.getElementById('modal_paper_type').value,
    ink_mode: document.getElementById('modal_ink_mode').value,
    pages: Number(document.getElementById('modal_pages').value),
    copies: Number(document.getElementById('modal_copies').value),
    finishing: document.getElementById('modal_finishing').value,
    kiosk_name: document.getElementById('modal_kiosk_name').value,
    status: document.getElementById('modal_status').value,
    is_duplex: document.getElementById('modal_is_duplex').checked
  };

  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span>Menyimpan...</span>';
  }

  try {
    let url = isEdit ? `${getApiBase()}/orders/${orderId}` : `${getApiBase()}/orders`;
    let fetchOptions;

    if (hasFile) {
      const formData = new FormData();
      Object.keys(payload).forEach(key => {
        formData.append(key, typeof payload[key] === 'boolean' ? (payload[key] ? '1' : '0') : String(payload[key]));
      });
      formData.append('image', fileInput.files[0]);
      if (isEdit) {
        formData.append('_method', 'PUT');
      }

      fetchOptions = {
        method: 'POST',
        headers: getAuthHeaders(false),
        body: formData
      };
    } else {
      fetchOptions = {
        method: isEdit ? 'PUT' : 'POST',
        headers: getAuthHeaders(true),
        body: JSON.stringify(payload)
      };
    }

    const res = await fetch(url, fetchOptions);

    if (res.status === 401) {
      closeOrderModal();
      clearAuthAndRedirect('Sesi Anda telah berakhir. Silakan masuk kembali.');
      return;
    }

    const result = await res.json();

    if (!res.ok) {
      const errMsg = extractFirstValidationError(result, 'Periksa kembali isian formulir pesanan.');
      setModalError(errMsg);
      return;
    }

    const saved = result.data ? normalizeApiOrder(result.data) : null;
    closeOrderModal();
    await fetchOrdersFromApi(false);

    if (isEdit) {
      showToast(`Perubahan pesanan ${saved ? '[' + saved.ticket_code + '] ' : ''}berhasil disimpan.`, 'toast-success');
    } else {
      showToast(`Pesanan baru ${saved ? '[' + saved.ticket_code + '] ' : ''}berhasil ditambahkan.`, 'toast-success');
    }
  } catch (err) {
    console.error(err);
    setModalError('Tidak dapat terhubung ke server. Coba beberapa saat lagi.');
  } finally {
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = isEdit ? '<span>Simpan Perubahan</span>' : '<span>Simpan Pesanan</span>';
    }
  }
}

async function handleStatusChange(dbId, ticketCode, newStatus) {
  try {
    const res = await fetch(`${getApiBase()}/orders/${dbId}`, {
      method: 'PUT',
      headers: getAuthHeaders(true),
      body: JSON.stringify({ status: newStatus })
    });

    if (res.status === 401) {
      clearAuthAndRedirect('Sesi Anda telah berakhir. Silakan masuk kembali.');
      return;
    }

    const result = await res.json();
    if (!res.ok) {
      showToast(extractFirstValidationError(result, 'Gagal memperbarui status pesanan.'), 'toast-warning');
      await fetchOrdersFromApi(false);
      return;
    }

    if (result.data) {
      const updated = normalizeApiOrder(result.data);
      const idx = apiOrders.findIndex(o => Number(o.db_id) === Number(dbId));
      if (idx !== -1) {
        apiOrders[idx] = updated;
      }
      renderTable();
    } else {
      await fetchOrdersFromApi(false);
    }

    showToast(`Status [${ticketCode}] berhasil diubah ke "${newStatus}".`, 'toast-success');
  } catch (err) {
    console.error(err);
    showToast('Gagal menghubungi server saat memperbarui status.', 'toast-warning');
  }
}

async function hapusPesanan(dbId, ticketCode) {
  if (!confirm(`Yakin ingin menghapus pesanan ${ticketCode}? Data yang dihapus tidak dapat dikembalikan.`)) {
    return;
  }

  try {
    const res = await fetch(`${getApiBase()}/orders/${dbId}`, {
      method: 'DELETE',
      headers: getAuthHeaders(false)
    });

    if (res.status === 401) {
      clearAuthAndRedirect('Sesi Anda telah berakhir. Silakan masuk kembali.');
      return;
    }

    const result = await res.json();
    if (!res.ok) {
      showToast(result.message || 'Gagal menghapus pesanan.', 'toast-warning');
      return;
    }

    apiOrders = apiOrders.filter(o => Number(o.db_id) !== Number(dbId));
    renderTable();
    showToast(`Pesanan ${ticketCode} berhasil dihapus.`, 'toast-info');
  } catch (err) {
    console.error(err);
    showToast('Gagal menghubungi server saat menghapus pesanan.', 'toast-warning');
  }
}

async function handlePurgeFiles() {
  const completedUnpurged = apiOrders.filter(o => o.status === 'Selesai' && !(o.file && o.file.terhapus));
  if (completedUnpurged.length === 0) {
    showToast('Seluruh berkas pada pesanan selesai sudah dalam status aman terhapus.', 'toast-success');
    return;
  }

  for (const order of completedUnpurged) {
    await fetch(`${getApiBase()}/orders/${order.db_id}`, {
      method: 'PUT',
      headers: getAuthHeaders(true),
      body: JSON.stringify({ status: 'Selesai' })
    });
  }

  await fetchOrdersFromApi(false);
  showToast(`Retensi berkas selesai: ${completedUnpurged.length} pesanan telah diamankan.`, 'toast-success');
}

// =============================================================================
// 6. CETAK STRUK KASIR THERMAL (#receipt-print-area)
// =============================================================================
function cetakStruk(orderId) {
  const order = apiOrders.find(o => o.ticket_code === orderId || o.id === orderId);

  if (!order) {
    showToast(`Pesanan [${orderId}] tidak ditemukan!`, 'toast-warning');
    return;
  }

  const receiptArea = document.getElementById('receipt-print-area');
  if (!receiptArea) return;

  const tiketId = escapeHtml(order.ticket_code);
  const rawFileName = escapeHtml(order.file_name);
  const hlm = Number(order.pages) || 1;
  const rangkap = Number(order.rangkap) || 1;
  const kertas = escapeHtml(order.kertas);
  const tinta = escapeHtml(order.tinta);
  const duplex = order.duplex ? 'Bolak-balik (Duplex)' : '1 Sisi (Simplex)';
  const jilid = escapeHtml(order.jilid);
  const total = escapeHtml(order.formatted_total || formatRupiah(order.total));
  const kiosk = escapeHtml(order.kiosk);
  const waktuCetak = escapeHtml(`${order.tanggal}, ${order.waktu}`);

  receiptArea.innerHTML = `
    <div class="thermal-receipt">
      <div class="thermal-header">
        <div class="thermal-brand">CEPATIK KIOSK</div>
        <div class="thermal-sub">SELF-SERVICE CLOUD PRINTING</div>
        <div class="thermal-sub">${kiosk}</div>
        <div class="thermal-sub">Waktu: ${waktuCetak}</div>
      </div>

      <hr class="thermal-double-divider">

      <div class="thermal-big-box">
        <div class="thermal-box-title">KODE TIKET PESANAN</div>
        <div class="thermal-ticket-num">${tiketId}</div>
        <div style="margin-top: 5px; font-size: 10px; font-weight: 700; color: #222;">
          KLAIM CETAKAN LANGSUNG DI MESIN KIOSK
        </div>
      </div>

      <hr class="thermal-divider">

      <div style="margin-bottom: 6px;">
        <div class="thermal-item-title">${rawFileName}</div>
        <div class="thermal-row"><span>Kertas:</span><span>${kertas}</span></div>
        <div class="thermal-row"><span>Tinta / Warna:</span><span>${tinta}</span></div>
        <div class="thermal-row"><span>Metode Cetak:</span><span>${duplex}</span></div>
        <div class="thermal-row"><span>Jilid:</span><span>${jilid}</span></div>
        <div class="thermal-row"><span>Halaman x Rangkap:</span><span>${hlm} Lembar x ${rangkap} Rangkap</span></div>
      </div>

      <hr class="thermal-divider">

      <div class="thermal-row" style="font-size: 13px; font-weight: 900; margin: 6px 0;">
        <span>TOTAL BAYAR:</span>
        <span>${total}</span>
      </div>
      <div class="thermal-row" style="font-size: 10.5px;">
        <span>Metode Bayar:</span>
        <span>QRIS INSTAN (LUNAS)</span>
      </div>
      <div class="thermal-row" style="font-size: 10.5px;">
        <span>Status Order:</span>
        <strong>${escapeHtml(order.status.toUpperCase())}</strong>
      </div>

      <hr class="thermal-divider">

      <div class="thermal-footer">
        <strong>CARA PENGAMBILAN DI KIOSK:</strong><br>
        1. Datang ke mesin Kiosk Cepatik yang tertera.<br>
        2. Masukkan Kode Tiket <strong>[ ${tiketId} ]</strong> pada layar kiosk.<br>
        3. Mesin kiosk akan langsung memproses cetakan Anda.<br>
        4. Ambil dokumen cetak Anda dari baki keluaran kiosk.<br>
        --------------------------------<br>
        Simpan struk ini sebagai bukti validasi.<br>
        Layanan Pelanggan 24/7 www.cepatik.com
      </div>
    </div>
  `;

  showToast(`Menyiapkan struk untuk pesanan ${tiketId}...`, 'toast-info');
  setTimeout(() => window.print(), 150);
}

// =============================================================================
// 7. TOAST NOTIFIKASI & CLIPBOARD
// =============================================================================
function showToast(message, type = 'toast-info') {
  let toast = document.getElementById('adminToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'adminToast';
    toast.className = 'admin-toast';
    document.body.appendChild(toast);
  }

  toast.className = `admin-toast ${type} show`;
  toast.innerHTML = `
    <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="8" x2="12" y2="12"></line>
      <line x1="12" y1="16" x2="12.01" y2="16"></line>
    </svg>
    <span>${escapeHtml(message)}</span>
  `;

  clearTimeout(window._toastTimeout);
  window._toastTimeout = setTimeout(() => {
    toast.classList.remove('show');
  }, 3200);
}

function copyToClipboard(text) {
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(() => {
      showToast(`Kode ${text} disalin ke clipboard!`, 'toast-success');
    });
  } else {
    showToast(`Kode: ${text}`, 'toast-info');
  }
}

// =============================================================================
// 8. INISIALISASI HALAMAN & EVENT LISTENERS
// =============================================================================
document.addEventListener('DOMContentLoaded', function () {
  // 1. Verifikasi sesi & token JWT operator
  currentAdminSession = checkAdminAuth();
  if (!currentAdminSession) return;

  setupOperatorProfileUI(currentAdminSession);

  // 2. Task 02: Ambil seluruh data pesanan & kiosk secara dinamis dari REST API
  fetchOrdersFromApi(false);
  fetchKiosksFromApi();

  // 3. Task 03: Form Modal Create & Update
  const orderForm = document.getElementById('adminOrderForm');
  if (orderForm) {
    orderForm.addEventListener('submit', handleOrderFormSubmit);
  }

  const orderModal = document.getElementById('orderFormModal');
  if (orderModal) {
    orderModal.addEventListener('click', function (e) {
      if (e.target === orderModal) closeOrderModal();
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeOrderModal();
  });

  // 4. Filter Status Tabs
  const filterBtns = document.querySelectorAll('.admin-filter-btn');
  filterBtns.forEach(btn => {
    btn.addEventListener('click', function () {
      filterBtns.forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      currentFilter = this.getAttribute('data-filter') || 'Semua';
      renderTable();
    });
  });

  // 5. Input Pencarian
  const searchInput = document.getElementById('searchOrderInput');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      searchQuery = this.value;
      renderTable();
    });
  }

  // 6. Filter Lokasi Kiosk
  const selectKioskFilter = document.getElementById('selectKioskAdminFilter');
  if (selectKioskFilter) {
    selectKioskFilter.addEventListener('change', function () {
      currentKioskFilter = this.value;
      renderTable();
      showToast(`Menampilkan antrean: ${this.options[this.selectedIndex].text}`, 'toast-info');
    });
  }

  // 7. Jam Real-Time di Topbar
  const liveClockEl = document.getElementById('liveClock');
  if (liveClockEl) {
    function updateClock() {
      const now = new Date();
      const options = {
        weekday: 'long',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
      };
      liveClockEl.textContent = now.toLocaleDateString('id-ID', options) + ' WIB';
    }
    updateClock();
    setInterval(updateClock, 1000);
  }
});
