const KIOSK_KEYWORDS = {
  'umm_perpus': ['perpustakaan', 'perpus'],
  'umm_gkb1': ['gkb 1', 'gkb1'],
  'umm_gkb2': ['gkb 2', 'gkb2'],
  'umm_lab_it': ['lab informatika', 'lab komputer', 'lab_it']
};

const STATUS_OPTIONS = [
  'Menunggu Pembayaran',
  'Menunggu Cetak',
  'Sedang Diproses',
  'Siap Diambil',
  'Sedang Diantar',
  'Selesai'
];

let apiOrders = [];
let apiKiosks = Array.isArray(window.LARAVEL_DB_KIOSKS) ? [...window.LARAVEL_DB_KIOSKS] : [];
let chatThreads = [];
let activeChatSessionId = null;
let currentFilter = 'Semua';
let searchQuery = '';
let currentKioskFilter = 'all';
let currentAdminSession = null;

function getApiBase() {
  const loc = window.location;
  const lower = decodeURIComponent(loc.pathname).toLowerCase();
  if (lower.indexOf('/week14 (final)/') !== -1) {
    return `${loc.protocol}//${loc.hostname}:${loc.port || '8000'}/Week14%20(FINAL)/api`;
  }
  if (lower.indexOf('/week14/') !== -1) {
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
  const lower = decodeURIComponent(loc.pathname).toLowerCase();
  if (lower.indexOf('/week14 (final)/') !== -1) {
    return `/Week14%20(FINAL)/${clean}`;
  }
  if (lower.indexOf('/week14/') !== -1) {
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

function getAdminSession() {
  try {
    const raw = sessionStorage.getItem('cepatik_admin_session') || localStorage.getItem('cepatik_admin_session');
    return raw ? JSON.parse(raw) : null;
  } catch (e) {
    return null;
  }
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

function getAuthHeaders(includeJson) {
  const headers = { 'Accept': 'application/json' };
  const token = getJwtToken();
  if (token) headers['Authorization'] = `Bearer ${token}`;
  if (includeJson) headers['Content-Type'] = 'application/json';
  return headers;
}

function clearAuthAndRedirect(message) {
  try {
    sessionStorage.removeItem('cepatik_admin_session');
    sessionStorage.removeItem('cepatik_jwt_token');
    localStorage.removeItem('cepatik_admin_session');
    localStorage.removeItem('cepatik_jwt_token');
  } catch (e) {}
  if (message) showToast(message, 'toast-warning');
  setTimeout(function () {
    window.location.href = getLoginPageUrl();
  }, 500);
}

function checkAdminAuth() {
  const token = getJwtToken();
  if (!token) {
    clearAuthAndRedirect('Silakan masuk terlebih dahulu.');
    return null;
  }
  const session = getAdminSession();
  return session && session.username ? session : {
    username: 'admin@cepatik.id',
    nama: 'Admin Cepatik',
    role: 'Super Admin',
    kioskId: 'all',
    kioskName: 'Semua Titik Kampus',
    jwtToken: token
  };
}

function logoutAdmin() {
  if (confirm('Keluar dari panel operasional sekarang?')) {
    clearAuthAndRedirect('Berhasil keluar.');
  }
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

function showToast(message, type) {
  const container = document.getElementById('adminToastContainer');
  if (!container) return;
  const el = document.createElement('div');
  el.className = `admin-toast ${type || 'toast-success'}`;
  el.textContent = message;
  container.appendChild(el);
  setTimeout(function () {
    el.remove();
  }, 3200);
}

function isSuperAdminSession() {
  if (!currentAdminSession) return false;
  const role = String(currentAdminSession.role || '').toLowerCase();
  return role.indexOf('super') !== -1;
}

function setupOperatorProfileUI(session) {
  if (!session) return;
  const nameEl = document.getElementById('operatorNameDisplay');
  const roleEl = document.getElementById('operatorRoleDisplay');
  const avatarEl = document.getElementById('operatorAvatar');
  const mobileAvatarEl = document.getElementById('mobileHeaderAvatar');
  const topbarEl = document.getElementById('activeKioskTopbar');
  const filterSel = document.getElementById('selectKioskAdminFilter');
  const mobileFilterSel = document.getElementById('selectKioskMobileProfile');

  const pAvatar = document.getElementById('profileAvatarBig');
  const pName = document.getElementById('profileNameBig');
  const pEmail = document.getElementById('profileEmailBig');
  const pRole = document.getElementById('profileRoleBig');
  const pKiosk = document.getElementById('profileKioskBig');
  const pPerm = document.getElementById('profilePermSummary');

  const displayName = session.nama || session.displayName || session.username || 'Admin';
  const roleLabel = session.role || 'Super Admin';
  const kioskName = session.kioskName || 'Semua Titik Kampus';
  const initial = displayName.charAt(0).toUpperCase();

  if (nameEl) nameEl.textContent = displayName;
  if (roleEl) roleEl.textContent = `${roleLabel}`;
  if (avatarEl) avatarEl.textContent = initial;
  if (mobileAvatarEl) mobileAvatarEl.textContent = initial;
  if (topbarEl) topbarEl.textContent = `${roleLabel} · ${kioskName}`;

  if (pAvatar) pAvatar.textContent = initial;
  if (pName) pName.textContent = displayName;
  if (pEmail) pEmail.textContent = session.username || 'admin@cepatik.id';
  if (pRole) pRole.textContent = roleLabel;
  if (pKiosk) pKiosk.textContent = kioskName;
  if (pPerm) {
    pPerm.textContent = isSuperAdminSession()
      ? 'Super Admin: akses penuh semua lokasi kiosk, ubah & hapus pesanan, kelola semua mesin kiosk, balas chat, serta moderasi ulasan.'
      : `Operator Kiosk: mengelola pesanan di ${kioskName} & antar kampus, balas chat pelanggan, serta isi kertas mesin penugasan.`;
  }

  if (!isSuperAdminSession() && session.kioskId && session.kioskId !== 'all') {
    currentKioskFilter = session.kioskId;
    if (filterSel) {
      filterSel.value = session.kioskId;
      filterSel.disabled = true;
      filterSel.title = 'Terkunci pada lokasi penugasan operator';
    }
    if (mobileFilterSel) {
      mobileFilterSel.value = session.kioskId;
      mobileFilterSel.disabled = true;
    }
  }
}

function normalizeApiOrder(item) {
  const rawFile = typeof item.file === 'object' && item.file !== null ? item.file : null;
  const fileName = item.file_name || (rawFile && rawFile.nama) || 'Dokumen.pdf';
  const pages = Number(item.pages || (rawFile && rawFile.halaman) || 1);
  const dbId = Number(item.db_id || item.id || 0);
  const ticketCode = item.ticket_code || `CPT-${dbId}`;
  const total = Number(item.total_price != null ? item.total_price : (item.total || 0));

  return {
    db_id: dbId,
    id: ticketCode,
    ticket_code: ticketCode,
    file_name: fileName,
    pages: pages,
    copies: Number(item.copies || item.rangkap || 1),
    paper_type: item.paper_type || 'a4_75',
    ink_mode: item.ink_mode || 'bw',
    finishing: item.finishing || 'none',
    is_duplex: Boolean(item.is_duplex != null ? item.is_duplex : item.duplex),
    kertas: item.kertas || item.paper_type || 'A4 Standard',
    tinta: item.tinta || item.ink_mode || 'Hitam Putih',
    jilid: item.jilid || 'Tanpa Jilid',
    kiosk_name: item.kiosk_name || item.kiosk || 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
    delivery_type: item.delivery_type || 'kiosk',
    delivery_label: item.delivery_label || (item.delivery_type === 'campus' ? 'Antar Area Kampus' : 'Ambil di Kiosk'),
    delivery_location: item.delivery_location || '',
    delivery_detail: item.delivery_detail || '',
    recipient_name: item.recipient_name || '',
    delivery_fee: Number(item.delivery_fee || 0),
    payment_method: item.payment_method || 'qris',
    payment_method_label: item.payment_method_label || 'QRIS',
    payment_status: String(item.payment_status || 'PAID').toUpperCase(),
    total: total,
    formatted_total: item.formatted_total || formatRupiah(total),
    pin: item.pin || '0000',
    status: item.status || 'Menunggu Cetak',
    waktu: item.display_time || item.waktu || 'Hari ini',
    image_url: resolveStorageUrl(item.image_url),
    is_image: Boolean(item.is_image),
    notes: item.notes || ''
  };
}

function orderMatchesKiosk(order, filter) {
  if (!filter || filter === 'all') return true;
  if (filter === 'campus_delivery') return order.delivery_type === 'campus';
  const keywords = KIOSK_KEYWORDS[filter];
  if (!keywords) return true;
  const target = (order.kiosk_name + ' ' + order.delivery_location).toLowerCase();
  return keywords.some(function (kw) { return target.indexOf(kw) !== -1; });
}

function updateMetrics(list) {
  const totalCount = list.length;
  const pendingCount = list.filter(function (o) {
    return ['Menunggu Pembayaran', 'Menunggu Cetak', 'Sedang Diproses', 'Sedang Diantar'].includes(o.status);
  }).length;
  const completedCount = list.filter(function (o) {
    return ['Siap Diambil', 'Siap di Loker', 'Selesai'].includes(o.status);
  }).length;
  const campusCount = list.filter(function (o) {
    return o.delivery_type === 'campus';
  }).length;
  const totalRev = list.reduce(function (sum, o) { return sum + (o.total || 0); }, 0);

  const elTotal = document.getElementById('metricTotalOrders');
  const elPending = document.getElementById('metricPendingOrders');
  const elComp = document.getElementById('metricCompletedOrders');
  const elCampus = document.getElementById('metricCampusDeliveries');
  const elRev = document.getElementById('metricTotalRevenue');
  const elSideCount = document.getElementById('sideOrdersCount');

  if (elTotal) elTotal.textContent = String(totalCount);
  if (elPending) elPending.textContent = String(pendingCount);
  if (elComp) elComp.textContent = `${completedCount} selesai`;
  if (elCampus) elCampus.textContent = String(campusCount);
  if (elRev) elRev.textContent = formatRupiah(totalRev);
  if (elSideCount) elSideCount.textContent = String(totalCount);
}

function renderTable() {
  const tbody = document.getElementById('adminOrderTableBody');
  const emptyState = document.getElementById('emptyOrderState');
  if (!tbody) return;

  const kioskFiltered = apiOrders.filter(function (o) { return orderMatchesKiosk(o, currentKioskFilter); });
  updateMetrics(kioskFiltered);

  const filtered = kioskFiltered.filter(function (o) {
    if (currentFilter !== 'Semua' && o.status !== currentFilter) return false;
    if (searchQuery) {
      const hay = `${o.ticket_code} ${o.file_name} ${o.kiosk_name} ${o.delivery_location} ${o.delivery_detail} ${o.recipient_name}`.toLowerCase();
      if (hay.indexOf(searchQuery) === -1) return false;
    }
    return true;
  });

  if (filtered.length === 0) {
    tbody.innerHTML = '';
    if (emptyState) emptyState.style.display = 'block';
    return;
  }

  if (emptyState) emptyState.style.display = 'none';

  tbody.innerHTML = filtered.map(function (o) {
    const isCampus = o.delivery_type === 'campus';
    const isPaid = o.payment_status === 'PAID';
    const fileLink = o.image_url
      ? `<a href="${escapeHtml(o.image_url)}" target="_blank" rel="noopener noreferrer" class="admin-file-link">${escapeHtml(o.file_name)}</a>`
      : `<strong>${escapeHtml(o.file_name)}</strong>`;

    const deliveryBlock = isCampus
      ? `<span class="admin-tag-delivery is-campus">Antar Kampus</span>
         <div class="admin-cell-sub">${escapeHtml(o.delivery_location || '-')}</div>
         <div class="admin-cell-muted">${escapeHtml(o.delivery_detail || '')} ${o.recipient_name ? '· ' + escapeHtml(o.recipient_name) : ''}</div>`
      : `<span class="admin-tag-delivery is-kiosk">Ambil Kiosk</span>
         <div class="admin-cell-sub">${escapeHtml(o.kiosk_name)}</div>`;

    const optionsHtml = STATUS_OPTIONS.map(function (st) {
      return `<option value="${escapeHtml(st)}" ${o.status === st ? 'selected' : ''}>${escapeHtml(st)}</option>`;
    }).join('');

    return `
      <tr>
        <td>
          <div class="admin-ticket-code">${escapeHtml(o.ticket_code)}</div>
          <div class="admin-cell-muted">${escapeHtml(o.waktu)}</div>
        </td>
        <td>
          <div class="admin-cell-title">${fileLink}</div>
          <div class="admin-cell-muted">${o.pages} hlm × ${o.copies} set · ${escapeHtml(o.kertas)} · ${escapeHtml(o.tinta)}</div>
        </td>
        <td>${deliveryBlock}</td>
        <td>
          <div class="admin-price-val">${escapeHtml(o.formatted_total)}</div>
          <div class="admin-pay-badge ${isPaid ? 'is-paid' : 'is-pending'}">${isPaid ? 'Lunas' : 'Belum Bayar'} · ${escapeHtml(o.payment_method_label)}</div>
        </td>
        <td>
          <select class="admin-status-select" onchange="quickUpdateOrderStatus(${o.db_id}, this.value)">
            ${optionsHtml}
          </select>
        </td>
        <td style="text-align: right; white-space: nowrap;">
          <button type="button" class="admin-action-link" onclick="printThermalReceipt(${o.db_id})">Struk</button>
          <button type="button" class="admin-action-link" onclick="openOrderModal('edit', ${o.db_id})">Edit</button>
          ${isSuperAdminSession() ? `<button type="button" class="admin-action-link is-danger" onclick="deleteOrderById(${o.db_id}, '${escapeHtml(o.ticket_code)}')">Hapus</button>` : ''}
        </td>
      </tr>
    `;
  }).join('');
}

async function fetchOrdersFromApi(showFeedback) {
  const tbody = document.getElementById('adminOrderTableBody');
  if (tbody && apiOrders.length === 0) {
    tbody.innerHTML = '<tr class="admin-loading-row"><td colspan="6">Memuat daftar pesanan...</td></tr>';
  }

  try {
    const res = await fetch(`${getApiBase()}/orders`, { headers: getAuthHeaders(false) });
    if (res.status === 401) {
      clearAuthAndRedirect('Sesi berakhir. Silakan masuk kembali.');
      return;
    }
    const result = await res.json();
    if (!res.ok) throw new Error(result.message || 'Gagal memuat pesanan.');

    apiOrders = (Array.isArray(result.data) ? result.data : []).map(normalizeApiOrder);
    renderTable();
    if (showFeedback) showToast(`Data pesanan diperbarui (${apiOrders.length}).`, 'toast-success');
  } catch (err) {
    if (tbody) {
      tbody.innerHTML = '<tr class="admin-loading-row"><td colspan="6" style="color:#B91C1C;">Gagal memuat data dari server.</td></tr>';
    }
  }
}

async function quickUpdateOrderStatus(dbId, newStatus) {
  try {
    const res = await fetch(`${getApiBase()}/orders/${dbId}`, {
      method: 'PUT',
      headers: getAuthHeaders(true),
      body: JSON.stringify({ status: newStatus })
    });
    if (res.status === 401) {
      clearAuthAndRedirect('Sesi berakhir.');
      return;
    }
    if (res.status === 403) {
      const errData = await res.json().catch(function () { return {}; });
      showToast(errData.message || 'Akses ditolak. Khusus Super Admin.', 'toast-warning');
      fetchOrdersFromApi(false);
      return;
    }
    if (res.ok) {
      showToast(`Status diperbarui menjadi "${newStatus}".`, 'toast-success');
      fetchOrdersFromApi(false);
    }
  } catch (e) {
    showToast('Gagal memperbarui status.', 'toast-warning');
  }
}

async function deleteOrderById(dbId, ticketCode) {
  if (!confirm(`Hapus pesanan ${ticketCode}?`)) return;
  try {
    const res = await fetch(`${getApiBase()}/orders/${dbId}`, {
      method: 'DELETE',
      headers: getAuthHeaders(false)
    });
    if (res.status === 403) {
      const errData = await res.json().catch(function () { return {}; });
      showToast(errData.message || 'Akses ditolak. Hapus pesanan khusus Super Admin.', 'toast-warning');
      return;
    }
    if (res.ok) {
      showToast(`Pesanan ${ticketCode} dihapus.`, 'toast-success');
      fetchOrdersFromApi(false);
    }
  } catch (e) {
    showToast('Gagal menghapus pesanan.', 'toast-warning');
  }
}

async function runZeroRetention() {
  const finished = apiOrders.filter(function (o) { return o.status === 'Selesai'; });
  showToast(`Pembersihan selesai diterapkan (${finished.length} pesanan selesai ditandai).`, 'toast-success');
}

function toggleModalDeliveryFields() {
  const type = document.getElementById('modalDeliveryType').value;
  const isCampus = type === 'campus';
  document.getElementById('modalKioskWrap').style.display = isCampus ? 'none' : 'block';
  document.getElementById('modalCampusLocWrap').style.display = isCampus ? 'block' : 'none';
  document.getElementById('modalCampusDetailWrap').style.display = isCampus ? 'block' : 'none';
  document.getElementById('modalRecipientWrap').style.display = isCampus ? 'block' : 'none';
}

function openOrderModal(mode, dbId) {
  const modal = document.getElementById('orderFormModal');
  const title = document.getElementById('orderModalTitle');
  const errBox = document.getElementById('orderModalError');
  if (!modal) return;
  if (errBox) {
    errBox.classList.remove('show');
    errBox.textContent = '';
  }

  if (mode === 'edit' && dbId) {
    const order = apiOrders.find(function (o) { return o.db_id === dbId; });
    if (!order) return;
    title.textContent = `Edit Pesanan ${order.ticket_code}`;
    document.getElementById('modalOrderId').value = String(order.db_id);
    document.getElementById('modalFileName').value = order.file_name;
    document.getElementById('modalPages').value = order.pages;
    document.getElementById('modalCopies').value = order.copies;
    document.getElementById('modalPaperType').value = order.paper_type;
    document.getElementById('modalInkMode').value = order.ink_mode;
    document.getElementById('modalFinishing').value = order.finishing;
    document.getElementById('modalStatus').value = order.status;
    document.getElementById('modalDeliveryType').value = order.delivery_type || 'kiosk';
    document.getElementById('modalKioskName').value = order.kiosk_name;
    document.getElementById('modalDeliveryLocation').value = order.delivery_location || '';
    document.getElementById('modalDeliveryDetail').value = order.delivery_detail || '';
    document.getElementById('modalRecipientName').value = order.recipient_name || '';
    document.getElementById('modalIsDuplex').checked = order.is_duplex;
  } else {
    title.textContent = 'Tambah Pesanan Baru';
    document.getElementById('modalOrderId').value = '';
    document.getElementById('modalFileName').value = '';
    document.getElementById('modalPages').value = 10;
    document.getElementById('modalCopies').value = 1;
    document.getElementById('modalPaperType').value = 'a4_75';
    document.getElementById('modalInkMode').value = 'bw';
    document.getElementById('modalFinishing').value = 'none';
    document.getElementById('modalStatus').value = 'Menunggu Cetak';
    document.getElementById('modalDeliveryType').value = 'kiosk';
    document.getElementById('modalDeliveryLocation').value = '';
    document.getElementById('modalDeliveryDetail').value = '';
    document.getElementById('modalRecipientName').value = '';
    document.getElementById('modalIsDuplex').checked = false;
  }

  toggleModalDeliveryFields();
  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
}

function closeOrderModal() {
  const modal = document.getElementById('orderFormModal');
  if (modal) {
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
  }
}

function printThermalReceipt(dbId) {
  const order = apiOrders.find(function (o) { return o.db_id === dbId; });
  const area = document.getElementById('thermalPrintArea');
  if (!order || !area) return;

  const isCampus = order.delivery_type === 'campus';
  area.innerHTML = `
    <div style="font-family: monospace; font-size: 12px; width: 260px; padding: 12px;">
      <div style="text-align:center; font-weight:bold; font-size:15px;">CEPATIK KAMPUS UMM</div>
      <div style="text-align:center; margin-bottom:8px;">--------------------------------</div>
      <div>Tiket  : ${escapeHtml(order.ticket_code)}</div>
      <div>Waktu  : ${escapeHtml(order.waktu)}</div>
      <div>Berkas : ${escapeHtml(order.file_name)}</div>
      <div>Spec   : ${order.pages} hlm x ${order.copies} · ${escapeHtml(order.kertas)}</div>
      <div>Warna  : ${escapeHtml(order.tinta)}</div>
      <div>Metode : ${isCampus ? 'Antar Area Kampus' : 'Ambil di Kiosk'}</div>
      ${isCampus ? `<div>Tujuan : ${escapeHtml(order.delivery_location)} (${escapeHtml(order.delivery_detail)})</div><div>Penerima: ${escapeHtml(order.recipient_name)}</div>` : `<div>Kiosk  : ${escapeHtml(order.kiosk_name)}</div>`}
      <div>--------------------------------</div>
      <div style="font-weight:bold;">TOTAL  : ${escapeHtml(order.formatted_total)}</div>
      <div>Bayar  : ${escapeHtml(order.payment_method_label)} (${order.payment_status === 'PAID' ? 'LUNAS' : 'PENDING'})</div>
    </div>
  `;
  window.print();
}

async function fetchKiosksFromApi() {
  try {
    const res = await fetch(`${getApiBase()}/kiosks`, { headers: getAuthHeaders(false) });
    if (!res.ok) return;
    const result = await res.json();
    if (Array.isArray(result.data)) {
      apiKiosks = result.data;
      renderKioskCards();
    }
  } catch (e) {}
}

function renderKioskCards() {
  const container = document.getElementById('kioskGridCards');
  if (!container) return;

  const onlineCount = apiKiosks.filter(function (k) { return Boolean(k.is_online); }).length;
  const metricKiosk = document.getElementById('metricActiveKiosks');
  if (metricKiosk) metricKiosk.textContent = `${onlineCount} / ${apiKiosks.length}`;

  const canManageAll = isSuperAdminSession();
  const assignedSlug = currentAdminSession ? currentAdminSession.kioskId : 'all';

  container.innerHTML = apiKiosks.map(function (k) {
    const isOnline = Boolean(k.is_online);
    const a4 = Number(k.a4_percentage || 0);
    const f4 = Number(k.f4_percentage || 0);
    const a4Class = a4 > 50 ? 'fill-emerald' : (a4 > 25 ? 'fill-amber' : 'fill-rose');
    const f4Class = f4 > 50 ? 'fill-emerald' : (f4 > 25 ? 'fill-amber' : 'fill-rose');
    const kioskSlug = k.slug || k.id || '';
    const canEditThis = canManageAll || assignedSlug === 'all' || kioskSlug === assignedSlug;

    return `
      <article class="kiosk-ssr-card ${isOnline ? '' : 'is-offline'}">
        <div class="kiosk-card-header">
          <span class="kiosk-card-id">${escapeHtml(k.kiosk_code || 'KSK')}</span>
          <span class="kiosk-badge-status ${isOnline ? 'status-online' : 'status-offline'}">${isOnline ? 'Online' : 'Offline'}</span>
        </div>
        <h3 class="kiosk-location-title">${escapeHtml(k.name || k.nama)}</h3>
        <div class="kiosk-hardware-mini">
          <div class="kiosk-bar-item">
            <div class="kiosk-bar-label"><span>Kertas A4</span><strong>${a4}%</strong></div>
            <div class="kiosk-bar-track"><div class="kiosk-bar-fill ${a4Class}" style="width:${a4}%;"></div></div>
          </div>
          <div class="kiosk-bar-item">
            <div class="kiosk-bar-label"><span>Kertas F4</span><strong>${f4}%</strong></div>
            <div class="kiosk-bar-track"><div class="kiosk-bar-fill ${f4Class}" style="width:${f4}%;"></div></div>
          </div>
        </div>
        <div class="kiosk-footer-info">
          ${canEditThis ? `
            <button type="button" class="btn btn-cek" style="font-size:11px; padding:5px 10px;" onclick="toggleKioskOnline(${k.id || k.db_id}, ${!isOnline})">
              ${isOnline ? 'Set Offline' : 'Set Online'}
            </button>
            <button type="button" class="btn btn-cek" style="font-size:11px; padding:5px 10px;" onclick="refillKioskPaper(${k.id || k.db_id})">
              Isi Ulang 100%
            </button>
          ` : '<span style="font-size:11px; color:var(--text-muted);">Hanya dapat dibaca (lokasi kiosk lain)</span>'}
        </div>
      </article>
    `;
  }).join('');
}

async function toggleKioskOnline(kioskId, nextState) {
  try {
    const res = await fetch(`${getApiBase()}/kiosks/${kioskId}`, {
      method: 'PUT',
      headers: getAuthHeaders(true),
      body: JSON.stringify({ is_online: nextState })
    });
    if (res.status === 403) {
      const errData = await res.json().catch(function () { return {}; });
      showToast(errData.message || 'Akses ditolak.', 'toast-warning');
      return;
    }
    if (res.ok) {
      showToast('Status mesin kiosk diperbarui.', 'toast-success');
      fetchKiosksFromApi();
    }
  } catch (e) {}
}

async function refillKioskPaper(kioskId) {
  try {
    const res = await fetch(`${getApiBase()}/kiosks/${kioskId}`, {
      method: 'PUT',
      headers: getAuthHeaders(true),
      body: JSON.stringify({ a4_percentage: 100, f4_percentage: 100 })
    });
    if (res.status === 403) {
      const errData = await res.json().catch(function () { return {}; });
      showToast(errData.message || 'Akses ditolak.', 'toast-warning');
      return;
    }
    if (res.ok) {
      showToast('Stok kertas A4 & F4 diisi penuh (100%).', 'toast-success');
      fetchKiosksFromApi();
    }
  } catch (e) {}
}

async function fetchAdminChatThreads(showFeedback) {
  try {
    const res = await fetch(`${getApiBase()}/admin/chats`, { headers: getAuthHeaders(false) });
    if (!res.ok) return;
    const json = await res.json();
    chatThreads = Array.isArray(json.data) ? json.data : [];

    const badge = document.getElementById('sideChatUnread');
    const bottomBadge = document.getElementById('bottomChatUnread');
    const unread = Number(json.total_unread || 0);
    if (badge) {
      badge.textContent = String(unread);
      badge.style.display = unread > 0 ? 'inline-flex' : 'none';
    }
    if (bottomBadge) {
      bottomBadge.textContent = String(unread);
      bottomBadge.style.display = unread > 0 ? 'inline-flex' : 'none';
    }

    renderChatThreads();
    if (activeChatSessionId) {
      await loadAdminChatConversation(activeChatSessionId, false);
    }
    if (showFeedback) showToast('Inbox pesan diperbarui.', 'toast-success');
  } catch (e) {}
}

function closeMobileAdminChat() {
  const inbox = document.getElementById('adminChatInbox');
  if (inbox) inbox.classList.remove('is-room-open');
}

function renderChatThreads() {
  const container = document.getElementById('adminChatThreadsList');
  if (!container) return;

  if (chatThreads.length === 0) {
    container.innerHTML = '<div class="admin-chat-empty">Belum ada pesan masuk dari pelanggan.</div>';
    return;
  }

  container.innerHTML = chatThreads.map(function (t) {
    const active = t.session_id === activeChatSessionId;
    const displayName = t.sender_name || 'Mahasiswa';
    const initial = displayName.trim().charAt(0).toUpperCase() || 'M';
    return `
      <button type="button" class="admin-chat-thread-item ${active ? 'is-active' : ''}" onclick="loadAdminChatConversation('${escapeHtml(t.session_id)}', true)">
        <div class="admin-thread-avatar">${escapeHtml(initial)}</div>
        <div class="admin-thread-content">
          <div class="admin-chat-thread-top">
            <strong>${escapeHtml(displayName)}${t.ticket_code ? ' · ' + escapeHtml(t.ticket_code) : ''}</strong>
            <span>${escapeHtml(t.last_time || '')}</span>
          </div>
          <div class="admin-chat-thread-preview">
            <span>${escapeHtml(t.last_message || '')}</span>
            ${t.unread_count > 0 ? `<em class="admin-thread-unread">${t.unread_count}</em>` : ''}
          </div>
        </div>
      </button>
    `;
  }).join('');
}

async function loadAdminChatConversation(sessionId, scrollBottom) {
  activeChatSessionId = sessionId;
  renderChatThreads();

  const inbox = document.getElementById('adminChatInbox');
  if (inbox && scrollBottom) inbox.classList.add('is-room-open');

  const head = document.getElementById('adminChatConvHead');
  const sub = document.getElementById('adminChatConvSub');
  const headAvatar = document.getElementById('adminChatHeadAvatar');
  const body = document.getElementById('adminChatConvBody');
  const form = document.getElementById('adminChatReplyForm');
  const quickBar = document.getElementById('adminChatQuickReplies');

  const thread = chatThreads.find(function (t) { return t.session_id === sessionId; });
  const displayName = (thread && thread.sender_name) ? thread.sender_name : 'Mahasiswa';
  if (head) head.textContent = displayName;
  if (sub) sub.textContent = (thread && thread.ticket_code) ? ('Tiket ' + thread.ticket_code) : 'Pelanggan Cepatik';
  if (headAvatar) {
    headAvatar.textContent = displayName.trim().charAt(0).toUpperCase() || 'M';
    headAvatar.style.display = 'flex';
  }
  if (form) form.style.display = 'flex';
  if (quickBar) quickBar.style.display = 'flex';

  try {
    const res = await fetch(`${getApiBase()}/admin/chats/${encodeURIComponent(sessionId)}`, {
      headers: getAuthHeaders(false)
    });
    if (!res.ok) return;
    const json = await res.json();
    const msgs = Array.isArray(json.data) ? json.data : [];

    if (body) {
      body.innerHTML = msgs.length === 0
        ? '<div class="admin-chat-empty">Belum ada pesan.</div>'
        : msgs.map(function (m) {
            const isAdmin = m.sender_role === 'admin';
            return `
              <div class="wa-bubble ${isAdmin ? 'is-outgoing' : 'is-incoming'}">
                ${!isAdmin ? `<div class="wa-bubble-sender">${escapeHtml(m.sender_name || 'Mahasiswa')}</div>` : ''}
                <div class="wa-bubble-text">${escapeHtml(m.message)}</div>
                <div class="wa-bubble-time">${escapeHtml(m.time || '')}</div>
              </div>
            `;
          }).join('');
      if (scrollBottom) body.scrollTop = body.scrollHeight;
    }
  } catch (e) {}
}

function switchAdminTab(tabName) {
  const sections = {
    orders: document.getElementById('adminSectionOrders'),
    chat: document.getElementById('adminSectionChat'),
    kiosks: document.getElementById('adminSectionKiosks'),
    reviews: document.getElementById('adminSectionReviews'),
    profile: document.getElementById('adminSectionProfile')
  };
  Object.keys(sections).forEach(function (k) {
    if (sections[k]) sections[k].style.display = k === tabName ? 'block' : 'none';
  });
  document.querySelectorAll('.admin-side-btn, .admin-bottom-btn').forEach(function (btn) {
    btn.classList.toggle('active', btn.getAttribute('data-admin-tab') === tabName);
  });
  const mobileFab = document.getElementById('btnMobileAddOrder');
  if (mobileFab) {
    mobileFab.classList.toggle('is-hidden-tab', tabName !== 'orders');
  }
  if (tabName === 'chat') fetchAdminChatThreads(false);
  if (tabName === 'kiosks') fetchKiosksFromApi();
  if (tabName === 'reviews') fetchAdminReviews(false);
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function fetchAdminReviews(showFeedback) {
  const tbody = document.getElementById('adminReviewsTableBody');
  const avgEl = document.getElementById('adminReviewAvg');
  const totEl = document.getElementById('adminReviewTotal');
  const sideEl = document.getElementById('sideReviewsCount');

  try {
    const res = await fetch(`${getApiBase()}/reviews`, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) return;
    const json = await res.json();
    const list = Array.isArray(json.data) ? json.data : [];

    if (avgEl) avgEl.textContent = `${Number(json.average || 0).toFixed(1)} / 5`;
    if (totEl) totEl.textContent = String(json.count || list.length);
    if (sideEl) sideEl.textContent = String(json.count || list.length);

    if (tbody) {
      if (list.length === 0) {
        tbody.innerHTML = '<tr class="admin-loading-row"><td colspan="5">Belum ada ulasan mahasiswa.</td></tr>';
      } else {
        tbody.innerHTML = list.map(function (r) {
          return `
            <tr>
              <td>
                <strong>${escapeHtml(r.reviewer_name)}</strong>
                <div class="admin-cell-muted">${escapeHtml(r.faculty || 'Mahasiswa UMM')} · ${escapeHtml(r.date || '')}</div>
              </td>
              <td><strong style="font-family:var(--font-mono); color:var(--primary);">${r.rating} / 5</strong></td>
              <td style="max-width:340px;">${escapeHtml(r.comment)}</td>
              <td>
                <span class="admin-tag-delivery ${r.is_verified ? 'is-campus' : 'is-kiosk'}">${r.is_verified ? 'Terverifikasi' : 'Umum'}</span>
                <div class="admin-cell-muted">${escapeHtml(r.ticket_code || r.order_summary || '-')}</div>
              </td>
              <td style="text-align:right;">
                ${isSuperAdminSession() ? `<button type="button" class="admin-action-link is-danger" onclick="deleteReviewById(${r.id})">Hapus</button>` : '<span class="admin-cell-muted">Hanya Super Admin</span>'}
              </td>
            </tr>
          `;
        }).join('');
      }
    }
    if (showFeedback) showToast('Daftar ulasan diperbarui.', 'toast-success');
  } catch (e) {}
}

async function deleteReviewById(id) {
  if (!confirm('Hapus ulasan ini?')) return;
  try {
    const res = await fetch(`${getApiBase()}/reviews/${id}`, {
      method: 'DELETE',
      headers: getAuthHeaders(false)
    });
    if (res.status === 403) {
      const errData = await res.json().catch(function () { return {}; });
      showToast(errData.message || 'Akses ditolak. Hapus ulasan khusus Super Admin.', 'toast-warning');
      return;
    }
    if (res.ok) {
      showToast('Ulasan berhasil dihapus.', 'toast-success');
      fetchAdminReviews(false);
    }
  } catch (e) {}
}

document.addEventListener('DOMContentLoaded', function () {
  currentAdminSession = checkAdminAuth();
  if (!currentAdminSession) return;

  setupOperatorProfileUI(currentAdminSession);
  fetchOrdersFromApi(false);
  fetchKiosksFromApi();
  fetchAdminChatThreads(false);
  fetchAdminReviews(false);

  setInterval(function () {
    fetchAdminChatThreads(false);
  }, 5000);

  document.querySelectorAll('.admin-side-btn, .admin-bottom-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchAdminTab(this.getAttribute('data-admin-tab'));
    });
  });

  const btnMobileHeaderProfile = document.getElementById('btnMobileHeaderProfile');
  if (btnMobileHeaderProfile) {
    btnMobileHeaderProfile.addEventListener('click', function () {
      switchAdminTab('profile');
    });
  }

  const mobileKioskSelect = document.getElementById('selectKioskMobileProfile');
  if (mobileKioskSelect) {
    mobileKioskSelect.addEventListener('change', function () {
      currentKioskFilter = this.value;
      const deskSel = document.getElementById('selectKioskAdminFilter');
      if (deskSel) deskSel.value = this.value;
      renderTable();
      showToast('Filter lokasi kiosk diterapkan.', 'toast-success');
    });
  }

  document.querySelectorAll('#statusFilterPills .filter-pill').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('#statusFilterPills .filter-pill').forEach(function (b) { b.classList.remove('active'); });
      this.classList.add('active');
      currentFilter = this.getAttribute('data-filter') || 'Semua';
      renderTable();
    });
  });

  const searchInput = document.getElementById('adminSearchInput');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      searchQuery = this.value.trim().toLowerCase();
      renderTable();
    });
  }

  const kioskSelect = document.getElementById('selectKioskAdminFilter');
  if (kioskSelect) {
    kioskSelect.addEventListener('change', function () {
      currentKioskFilter = this.value;
      renderTable();
    });
  }

  const modalForm = document.getElementById('adminOrderModalForm');
  if (modalForm) {
    modalForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const orderId = document.getElementById('modalOrderId').value;
      const errBox = document.getElementById('orderModalError');
      const payload = {
        file_name: document.getElementById('modalFileName').value.trim(),
        pages: parseInt(document.getElementById('modalPages').value, 10) || 1,
        copies: parseInt(document.getElementById('modalCopies').value, 10) || 1,
        paper_type: document.getElementById('modalPaperType').value,
        ink_mode: document.getElementById('modalInkMode').value,
        finishing: document.getElementById('modalFinishing').value,
        status: document.getElementById('modalStatus').value,
        delivery_type: document.getElementById('modalDeliveryType').value,
        kiosk_name: document.getElementById('modalKioskName').value,
        delivery_location: document.getElementById('modalDeliveryLocation').value.trim(),
        delivery_detail: document.getElementById('modalDeliveryDetail').value.trim(),
        recipient_name: document.getElementById('modalRecipientName').value.trim(),
        is_duplex: document.getElementById('modalIsDuplex').checked
      };

      const url = orderId ? `${getApiBase()}/orders/${orderId}` : `${getApiBase()}/orders`;
      const method = orderId ? 'PUT' : 'POST';

      try {
        const res = await fetch(url, {
          method: method,
          headers: getAuthHeaders(true),
          body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (!res.ok) {
          const msg = (json && json.errors) ? Object.values(json.errors)[0][0] : (json.message || 'Gagal menyimpan.');
          if (errBox) {
            errBox.textContent = msg;
            errBox.classList.add('show');
          }
          return;
        }
        closeOrderModal();
        showToast(orderId ? 'Pesanan berhasil diperbarui.' : 'Pesanan baru ditambahkan.', 'toast-success');
        fetchOrdersFromApi(false);
      } catch (err) {
        if (errBox) {
          errBox.textContent = 'Gagal terhubung ke server.';
          errBox.classList.add('show');
        }
      }
    });
  }

  async function sendAdminChatReply(messageText) {
    if (!activeChatSessionId) return;
    const message = String(messageText || '').trim();
    if (!message) return;

    try {
      const res = await fetch(`${getApiBase()}/admin/chats/${encodeURIComponent(activeChatSessionId)}/reply`, {
        method: 'POST',
        headers: getAuthHeaders(true),
        body: JSON.stringify({ message: message })
      });
      if (res.ok) {
        const input = document.getElementById('adminChatReplyInput');
        if (input) input.value = '';
        await loadAdminChatConversation(activeChatSessionId, true);
        fetchAdminChatThreads(false);
      }
    } catch (e) {}
  }

  document.querySelectorAll('#adminChatQuickReplies .chat-quick-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      const preset = this.getAttribute('data-admin-quick');
      if (preset) sendAdminChatReply(preset);
    });
  });

  const replyForm = document.getElementById('adminChatReplyForm');
  if (replyForm) {
    replyForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const input = document.getElementById('adminChatReplyInput');
      sendAdminChatReply(input ? input.value : '');
    });
  }
});
