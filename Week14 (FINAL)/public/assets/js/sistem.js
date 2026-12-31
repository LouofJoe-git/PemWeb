document.addEventListener('DOMContentLoaded', function () {
  const MAX_FILE_BYTES = 2048 * 1024;
  const ALLOWED_EXTENSIONS = ['PDF', 'DOC', 'DOCX', 'PPT', 'PPTX', 'JPG', 'JPEG', 'PNG', 'WEBP'];
  const IMAGE_EXTENSIONS = ['JPG', 'JPEG', 'PNG', 'WEBP'];
  const CAMPUS_DELIVERY_FEE = Number(window.CEPATIK_DELIVERY_FEE || 2000);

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

  function formatRupiah(angka) {
    return 'Rp ' + (Number(angka) || 0).toLocaleString('id-ID');
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  const campusSpots = Array.isArray(window.CEPATIK_CAMPUS_SPOTS) ? window.CEPATIK_CAMPUS_SPOTS : [];
  const kiosksList = Array.isArray(window.LARAVEL_DB_KIOSKS) ? window.LARAVEL_DB_KIOSKS : [];
  const firstOnlineKiosk = kiosksList.find(function (k) { return k.status === 'online'; }) || kiosksList[0] || {
    id: 'umm_perpus',
    nama_lengkap_app: 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
    lat: -7.92095,
    lng: 112.59775
  };
  const firstCampusSpot = campusSpots[0] || {
    id: 'gkb1',
    nama: 'GKB 1 (Gedung Kuliah Bersama I)',
    lat: -7.92185,
    lng: 112.59820,
    eta: '10 menit'
  };

  const CAMPUS_BOUNDS = {
    minLat: -7.9262,
    maxLat: -7.9182,
    minLng: 112.5945,
    maxLng: 112.6032
  };

  function isInsideCampusBounds(lat, lng) {
    return lat >= CAMPUS_BOUNDS.minLat && lat <= CAMPUS_BOUNDS.maxLat
      && lng >= CAMPUS_BOUNDS.minLng && lng <= CAMPUS_BOUNDS.maxLng;
  }

  const pesanan = {
    file: { nama: 'Belum dipilih', ukuran: '0 MB', halaman: 0, ekstensi: '', isImage: false },
    kertas: { code: 'a4_75', nama: 'A4 Standard (75 GSM)', tambah: 0 },
    warna: { code: 'bw', nama: 'Hitam Putih', harga: 350 },
    duplex: false,
    rangkap: 1,
    jilid: { code: 'none', nama: 'Tanpa Jilid', harga: 0 },
    deliveryType: 'kiosk',
    kiosk: firstOnlineKiosk.nama_lengkap_app || firstOnlineKiosk.nama,
    deliveryLocation: '',
    deliveryDetail: '',
    recipientName: '',
    deliveryNotes: '',
    lat: firstOnlineKiosk.lat || -7.92095,
    lng: firstOnlineKiosk.lng || 112.59775,
    paymentMethod: 'qris',
    paymentLabel: 'QRIS',
    total: 0,
    tiket: '',
    pin: '',
    savedOrder: null,
    activePayment: null
  };

  let langkahSaatIni = 1;
  let fileSudahDipilih = false;
  let selectedRawFile = null;
  let previewObjectUrl = null;
  let qrisTimerInterval = null;
  let paymentPollInterval = null;
  let cetakMap = null;
  let mapMarkersLayer = null;
  let customDeliveryPin = null;

  const wizardSteps = document.querySelectorAll('.wizard-step');
  const stepPanels = document.querySelectorAll('.step-panel');
  const ringkasFile = document.getElementById('ringkasFile');
  const ringkasHalaman = document.getElementById('ringkasHalaman');
  const ringkasKertas = document.getElementById('ringkasKertas');
  const ringkasWarna = document.getElementById('ringkasWarna');
  const ringkasDuplex = document.getElementById('ringkasDuplex');
  const ringkasJilid = document.getElementById('ringkasJilid');
  const ringkasPengambilan = document.getElementById('ringkasPengambilan');
  const ringkasKiosk = document.getElementById('ringkasKiosk');
  const ringkasOngkir = document.getElementById('ringkasOngkir');
  const ringkasTotal = document.getElementById('ringkasTotal');

  const inputAppFile = document.getElementById('inputAppFile');
  const boxUploadArea = document.getElementById('boxUploadArea');
  const previewUpload = document.getElementById('previewUpload');
  const previewNamaFile = document.getElementById('previewNamaFile');
  const previewInfoFile = document.getElementById('previewInfoFile');
  const previewThumbImg = document.getElementById('previewThumbImg');
  const previewFileBadgeIcon = document.getElementById('previewFileBadgeIcon');
  const sidebarImagePreviewWrap = document.getElementById('sidebarImagePreviewWrap');
  const sidebarImagePreview = document.getElementById('sidebarImagePreview');
  const wizardUploadError = document.getElementById('wizardUploadError');
  const wizardUploadErrorText = document.getElementById('wizardUploadErrorText');
  const wizardDeliveryError = document.getElementById('wizardDeliveryError');
  const wizardDeliveryErrorText = document.getElementById('wizardDeliveryErrorText');
  const wizardPaymentError = document.getElementById('wizardPaymentError');
  const wizardPaymentErrorText = document.getElementById('wizardPaymentErrorText');
  const btnHapusBerkas = document.getElementById('btnHapusBerkas');
  const inputRangkap = document.getElementById('inputRangkap');
  const inputAppHalaman = document.getElementById('inputAppHalaman');
  const toggleDuplexApp = document.getElementById('toggleDuplexApp');

  const inputDeliveryPlace = document.getElementById('inputDeliveryPlace');
  const inputDeliveryDetail = document.getElementById('inputDeliveryDetail');
  const inputRecipientName = document.getElementById('inputRecipientName');
  const inputDeliveryNotes = document.getElementById('inputDeliveryNotes');
  const errDeliveryPlace = document.getElementById('errDeliveryPlace');
  const errDeliveryDetail = document.getElementById('errDeliveryDetail');
  const errRecipientName = document.getElementById('errRecipientName');

  function setFieldError(inputEl, errEl, msg) {
    if (inputEl) inputEl.classList.toggle('is-invalid', Boolean(msg));
    if (errEl) {
      errEl.textContent = msg || '';
      errEl.style.display = msg ? 'block' : 'none';
    }
  }

  function validateCampusDeliveryFields() {
    const place = inputDeliveryPlace ? inputDeliveryPlace.value.trim() : '';
    const detail = inputDeliveryDetail ? inputDeliveryDetail.value.trim() : '';
    const recipient = inputRecipientName ? inputRecipientName.value.trim() : '';

    let firstInvalid = null;

    if (!place) {
      setFieldError(inputDeliveryPlace, errDeliveryPlace, 'Nama tempat atau area di kampus wajib diisi (misal: Taman Danau, Asrama, Lapangan, atau GKB 3).');
      if (!firstInvalid) firstInvalid = inputDeliveryPlace;
    } else {
      setFieldError(inputDeliveryPlace, errDeliveryPlace, '');
    }

    if (!detail) {
      setFieldError(inputDeliveryDetail, errDeliveryDetail, 'Patokan spesifik, lantai, atau nomor ruangan wajib diisi agar kurir mudah menemukanmu.');
      if (!firstInvalid) firstInvalid = inputDeliveryDetail;
    } else {
      setFieldError(inputDeliveryDetail, errDeliveryDetail, '');
    }

    if (!recipient) {
      setFieldError(inputRecipientName, errRecipientName, 'Nama penerima wajib diisi.');
      if (!firstInvalid) firstInvalid = inputRecipientName;
    } else {
      setFieldError(inputRecipientName, errRecipientName, '');
    }

    if (firstInvalid) {
      showBoxError(wizardDeliveryError, wizardDeliveryErrorText, 'Masih ada kolom wajib yang kosong. Mohon lengkapi bagian bertanda merah di bawah.');
      firstInvalid.focus();
      firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return false;
    }

    pesanan.deliveryLocation = place;
    pesanan.deliveryDetail = detail;
    pesanan.recipientName = recipient;
    pesanan.deliveryNotes = inputDeliveryNotes ? inputDeliveryNotes.value.trim() : '';
    hideBoxError(wizardDeliveryError);
    return true;
  }

  function showBoxError(box, textEl, msg) {
    if (box && textEl) {
      textEl.textContent = msg;
      box.style.display = 'block';
      box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  }

  function hideBoxError(box) {
    if (box) box.style.display = 'none';
  }

  function resetPreviewImages() {
    if (previewObjectUrl) {
      URL.revokeObjectURL(previewObjectUrl);
      previewObjectUrl = null;
    }
    if (previewThumbImg) {
      previewThumbImg.src = '';
      previewThumbImg.style.display = 'none';
    }
    if (previewFileBadgeIcon) previewFileBadgeIcon.style.display = 'flex';
    if (sidebarImagePreviewWrap) sidebarImagePreviewWrap.style.display = 'none';
    if (sidebarImagePreview) sidebarImagePreview.src = '';
  }

  function prosesBerkas(file) {
    if (!file) return;
    hideBoxError(wizardUploadError);

    const fileExt = (file.name.split('.').pop() || '').toUpperCase();
    if (!ALLOWED_EXTENSIONS.includes(fileExt)) {
      showBoxError(wizardUploadError, wizardUploadErrorText, `Format ".${fileExt || '?'}" tidak didukung. Gunakan PDF, DOCX, PPTX, JPG, PNG, atau WEBP.`);
      if (inputAppFile) inputAppFile.value = '';
      return;
    }

    if (file.size > MAX_FILE_BYTES) {
      const sizeKb = Math.round(file.size / 1024);
      showBoxError(wizardUploadError, wizardUploadErrorText, `Ukuran file ${sizeKb} KB melebihi batas maksimal 2048 KB (2 MB).`);
      if (inputAppFile) inputAppFile.value = '';
      return;
    }

    selectedRawFile = (file instanceof File) ? file : null;
    const isImage = IMAGE_EXTENSIONS.includes(fileExt);
    const ukuranFormatted = file.size >= 1048576
      ? (file.size / 1048576).toFixed(2) + ' MB'
      : Math.max(1, Math.round(file.size / 1024)) + ' KB';

    let estimasiHalaman = 1;
    if (!isImage && file.size > 0) {
      if (fileExt === 'PPT' || fileExt === 'PPTX') {
        estimasiHalaman = Math.max(4, Math.min(30, Math.floor(file.size / 350000) || 12));
      } else {
        estimasiHalaman = Math.max(2, Math.min(60, Math.floor(file.size / 70000) || 10));
      }
    }

    pesanan.file = { nama: file.name, ukuran: ukuranFormatted, halaman: estimasiHalaman, ekstensi: fileExt, isImage: isImage };
    fileSudahDipilih = true;
    pesanan.savedOrder = null;

    if (inputAppHalaman) inputAppHalaman.value = estimasiHalaman;
    resetPreviewImages();

    if (isImage && selectedRawFile) {
      previewObjectUrl = URL.createObjectURL(selectedRawFile);
      if (previewThumbImg) {
        previewThumbImg.src = previewObjectUrl;
        previewThumbImg.style.display = 'block';
      }
      if (previewFileBadgeIcon) previewFileBadgeIcon.style.display = 'none';
      if (sidebarImagePreview && sidebarImagePreviewWrap) {
        sidebarImagePreview.src = previewObjectUrl;
        sidebarImagePreviewWrap.style.display = 'block';
      }
      const fullColorCard = document.querySelector('.opsi-app-warna input[value="color_full"]');
      if (fullColorCard && fullColorCard.closest('.opsi-app-warna')) {
        fullColorCard.closest('.opsi-app-warna').click();
      }
    } else if (previewFileBadgeIcon) {
      previewFileBadgeIcon.textContent = fileExt.slice(0, 4);
      previewFileBadgeIcon.style.display = 'flex';
    }

    if (previewNamaFile) previewNamaFile.textContent = file.name;
    if (previewInfoFile) previewInfoFile.textContent = `${estimasiHalaman} Halaman · ${ukuranFormatted} · ${fileExt}`;
    if (previewUpload) previewUpload.style.display = 'flex';

    hitungTotal();
  }

  if (inputAppFile) {
    inputAppFile.addEventListener('change', function () {
      if (this.files && this.files.length > 0) prosesBerkas(this.files[0]);
    });
  }

  if (btnHapusBerkas) {
    btnHapusBerkas.addEventListener('click', function (e) {
      e.stopPropagation();
      e.preventDefault();
      fileSudahDipilih = false;
      selectedRawFile = null;
      pesanan.savedOrder = null;
      pesanan.file = { nama: 'Belum dipilih', ukuran: '0 MB', halaman: 0, ekstensi: '', isImage: false };
      if (inputAppFile) inputAppFile.value = '';
      if (previewUpload) previewUpload.style.display = 'none';
      resetPreviewImages();
      hideBoxError(wizardUploadError);
      hitungTotal();
    });
  }

  if (boxUploadArea) {
    ['dragenter', 'dragover'].forEach(function (ev) {
      boxUploadArea.addEventListener(ev, function (e) {
        e.preventDefault();
        e.stopPropagation();
        boxUploadArea.classList.add('drag-over');
      });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      boxUploadArea.addEventListener(ev, function (e) {
        e.preventDefault();
        e.stopPropagation();
        boxUploadArea.classList.remove('drag-over');
      });
    });
    boxUploadArea.addEventListener('drop', function (e) {
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        prosesBerkas(e.dataTransfer.files[0]);
      }
    });
  }

  function hitungTotal() {
    if (!fileSudahDipilih || pesanan.file.halaman === 0) {
      pesanan.total = 0;
      if (ringkasFile) ringkasFile.textContent = 'Belum dipilih';
      if (ringkasHalaman) ringkasHalaman.textContent = '0 lembar';
      if (ringkasOngkir) ringkasOngkir.textContent = pesanan.deliveryType === 'campus' ? formatRupiah(CAMPUS_DELIVERY_FEE) : 'Rp 0';
      if (ringkasTotal) ringkasTotal.textContent = 'Rp 0';
      const qrisTotal = document.getElementById('qrisTotalDisplay');
      if (qrisTotal) qrisTotal.textContent = 'Rp 0';
      return;
    }

    const biayaLembar = pesanan.warna.harga + pesanan.kertas.tambah;
    const totalHalaman = pesanan.file.halaman * pesanan.rangkap;
    let subtotalCetak = biayaLembar * totalHalaman;
    if (pesanan.duplex && pesanan.file.halaman > 1) {
      subtotalCetak = Math.round(subtotalCetak * 0.95);
    }

    const ongkir = pesanan.deliveryType === 'campus' ? CAMPUS_DELIVERY_FEE : 0;
    const totalAkhir = subtotalCetak + (pesanan.jilid.harga * pesanan.rangkap) + ongkir;
    pesanan.total = totalAkhir;

    if (ringkasFile) ringkasFile.textContent = pesanan.file.nama;
    if (ringkasHalaman) ringkasHalaman.textContent = `${pesanan.file.halaman} lbr x ${pesanan.rangkap} set`;
    if (ringkasKertas) ringkasKertas.textContent = pesanan.kertas.nama;
    if (ringkasWarna) ringkasWarna.textContent = pesanan.warna.nama;
    if (ringkasDuplex) ringkasDuplex.textContent = pesanan.duplex ? 'Bolak-balik (Duplex)' : '1 Sisi (Simplex)';
    if (ringkasJilid) ringkasJilid.textContent = pesanan.jilid.nama;
    if (ringkasPengambilan) ringkasPengambilan.textContent = pesanan.deliveryType === 'campus' ? 'Antar Area Kampus' : 'Ambil di Kiosk';
    if (ringkasKiosk) ringkasKiosk.textContent = pesanan.deliveryType === 'campus' ? (pesanan.deliveryLocation || 'Titik Peta Kampus III UMM') : pesanan.kiosk;
    if (ringkasOngkir) ringkasOngkir.textContent = formatRupiah(ongkir);
    if (ringkasTotal) ringkasTotal.textContent = formatRupiah(totalAkhir);

    const qrisTotal = document.getElementById('qrisTotalDisplay');
    if (qrisTotal) qrisTotal.textContent = formatRupiah(totalAkhir);
  }

  function updateSelectedMapLabel(text) {
    const el = document.getElementById('cetakMapSelectedText');
    if (el) el.textContent = text;
  }

  function placeCampusDeliveryPin(lat, lng, labelText) {
    if (!cetakMap || !mapMarkersLayer || typeof window.L === 'undefined') return;
    pesanan.lat = Number(Number(lat).toFixed(6));
    pesanan.lng = Number(Number(lng).toFixed(6));

    if (customDeliveryPin) {
      mapMarkersLayer.removeLayer(customDeliveryPin);
    }

    customDeliveryPin = window.L.marker([pesanan.lat, pesanan.lng], { draggable: true }).addTo(mapMarkersLayer);
    customDeliveryPin.bindTooltip('Geser pin ke lokasimu di area kampus', { direction: 'top' });
    customDeliveryPin.on('dragend', function (ev) {
      const pos = ev.target.getLatLng();
      if (!isInsideCampusBounds(pos.lat, pos.lng)) {
        showBoxError(wizardDeliveryError, wizardDeliveryErrorText, 'Pin harus berada di dalam garis zona layanan Kampus III UMM.');
        ev.target.setLatLng([pesanan.lat, pesanan.lng]);
        return;
      }
      hideBoxError(wizardDeliveryError);
      pesanan.lat = Number(pos.lat.toFixed(6));
      pesanan.lng = Number(pos.lng.toFixed(6));
      document.querySelectorAll('.campus-spot-chip').forEach(function (chip) {
        chip.classList.toggle('selected', chip.getAttribute('data-spot-id') === 'custom');
      });
      const currentName = (inputDeliveryPlace && inputDeliveryPlace.value.trim()) || 'Titik Bebas Peta Kampus';
      updateSelectedMapLabel(`Pin antar: ${currentName} (${pesanan.lat}, ${pesanan.lng})`);
    });

    const displayName = labelText || (inputDeliveryPlace && inputDeliveryPlace.value.trim()) || 'Titik Bebas Peta Kampus';
    updateSelectedMapLabel(`Pin antar: ${displayName} (${pesanan.lat}, ${pesanan.lng})`);
  }

  function renderCetakMapMarkers() {
    if (!cetakMap || !mapMarkersLayer || typeof window.L === 'undefined') return;
    mapMarkersLayer.clearLayers();
    customDeliveryPin = null;

    if (pesanan.deliveryType === 'kiosk') {
      kiosksList.forEach(function (k) {
        if (!k.lat || !k.lng) return;
        const isSelected = (k.nama_lengkap_app || k.nama) === pesanan.kiosk;
        const isOnline = k.status === 'online';
        const marker = window.L.circleMarker([k.lat, k.lng], {
          radius: isSelected ? 11 : 8,
          fillColor: !isOnline ? '#9CA3AF' : (isSelected ? '#E06950' : '#2D2825'),
          color: '#FFFFFF',
          weight: 2.5,
          fillOpacity: 1
        }).addTo(mapMarkersLayer);

        marker.bindTooltip(k.nama_lengkap_app || k.nama, { direction: 'top' });

        marker.on('click', function () {
          if (!isOnline) {
            showBoxError(wizardDeliveryError, wizardDeliveryErrorText, 'Mesin kiosk ini sedang dalam perawatan. Pilih kiosk lain yang online.');
            return;
          }
          hideBoxError(wizardDeliveryError);
          pesanan.kiosk = k.nama_lengkap_app || k.nama;
          pesanan.lat = k.lat;
          pesanan.lng = k.lng;
          document.querySelectorAll('.opsi-app-kiosk').forEach(function (card) {
            const match = card.getAttribute('data-kiosk-id') === k.id;
            card.classList.toggle('selected', match);
            const inp = card.querySelector('input');
            if (inp) inp.checked = match;
          });
          updateSelectedMapLabel('Kiosk terpilih: ' + pesanan.kiosk);
          renderCetakMapMarkers();
          hitungTotal();
        });
      });
    } else {
      window.L.rectangle(
        [[CAMPUS_BOUNDS.minLat, CAMPUS_BOUNDS.minLng], [CAMPUS_BOUNDS.maxLat, CAMPUS_BOUNDS.maxLng]],
        { color: '#E06950', weight: 1.5, dashArray: '6 6', fillColor: '#E06950', fillOpacity: 0.06, interactive: false }
      ).addTo(mapMarkersLayer);

      campusSpots.filter(function (s) { return s.id !== 'custom'; }).forEach(function (s) {
        const marker = window.L.circleMarker([s.lat, s.lng], {
          radius: 6,
          fillColor: '#2D2825',
          color: '#FFFFFF',
          weight: 2,
          fillOpacity: 0.8
        }).addTo(mapMarkersLayer);

        marker.bindTooltip(s.nama, { direction: 'top' });
        marker.on('click', function () {
          selectCampusSpot(s.id, s.nama, s.lat, s.lng, s.eta);
        });
      });

      const startLat = isInsideCampusBounds(pesanan.lat, pesanan.lng) ? pesanan.lat : -7.92160;
      const startLng = isInsideCampusBounds(pesanan.lat, pesanan.lng) ? pesanan.lng : 112.59880;
      placeCampusDeliveryPin(startLat, startLng, pesanan.deliveryLocation);
    }
  }

  function initCetakMap() {
    const mapEl = document.getElementById('cetakCampusMap');
    if (!mapEl) return;

    if (typeof window.L === 'undefined') {
      mapEl.innerHTML = '<div class="map-offline-fallback">Peta membutuhkan koneksi internet. Kamu tetap bisa mengisi lokasi dan patokan area kampus di bawah.</div>';
      return;
    }

    if (!cetakMap) {
      cetakMap = window.L.map(mapEl, { scrollWheelZoom: false }).setView([-7.9218, 112.5990], 16);
      window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
      }).addTo(cetakMap);
      mapMarkersLayer = window.L.layerGroup().addTo(cetakMap);

      cetakMap.on('click', function (e) {
        if (pesanan.deliveryType !== 'campus') return;
        const lat = e.latlng.lat;
        const lng = e.latlng.lng;
        if (!isInsideCampusBounds(lat, lng)) {
          showBoxError(wizardDeliveryError, wizardDeliveryErrorText, 'Titik yang kamu klik berada di luar zona Kampus III UMM. Klik atau geser pin di dalam kotak garis putus-putus.');
          return;
        }
        hideBoxError(wizardDeliveryError);
        document.querySelectorAll('.campus-spot-chip').forEach(function (chip) {
          chip.classList.toggle('selected', chip.getAttribute('data-spot-id') === 'custom');
        });
        placeCampusDeliveryPin(lat, lng);
      });
    }

    setTimeout(function () {
      cetakMap.invalidateSize();
      renderCetakMapMarkers();
    }, 150);
  }

  function selectCampusSpot(id, name, lat, lng, eta) {
    hideBoxError(wizardDeliveryError);
    document.querySelectorAll('.campus-spot-chip').forEach(function (chip) {
      chip.classList.toggle('selected', chip.getAttribute('data-spot-id') === id);
    });

    if (id === 'custom') {
      if (inputDeliveryPlace && !inputDeliveryPlace.value.trim()) {
        inputDeliveryPlace.focus();
      }
      updateSelectedMapLabel('Klik atau geser pin di mana saja dalam zona Kampus III UMM (taman, lapangan, asrama, dll.)');
    } else {
      pesanan.deliveryLocation = name;
      if (inputDeliveryPlace) {
        inputDeliveryPlace.value = name;
        setFieldError(inputDeliveryPlace, errDeliveryPlace, '');
      }
      if (cetakMap) {
        cetakMap.setView([Number(lat), Number(lng)], 17, { animate: true });
        placeCampusDeliveryPin(Number(lat), Number(lng), `${name} (Est. ${eta || '10 menit'})`);
      } else {
        updateSelectedMapLabel(`Titik antar: ${name} (Est. ${eta || '10 menit'})`);
      }
    }
    hitungTotal();
  }

  function setDeliveryMode(mode) {
    hideBoxError(wizardDeliveryError);
    pesanan.deliveryType = mode === 'campus' ? 'campus' : 'kiosk';
    const isCampus = pesanan.deliveryType === 'campus';

    const btnKiosk = document.getElementById('btnModeKiosk');
    const btnCampus = document.getElementById('btnModeCampus');
    const btnGps = document.getElementById('btnUseGpsLocation');
    const panelKiosk = document.getElementById('panelPilihKiosk');
    const panelCampus = document.getElementById('panelAntarKampus');
    const mapTitle = document.getElementById('cetakMapTitle');
    const mapHint = document.getElementById('cetakMapHint');

    if (btnKiosk) btnKiosk.classList.toggle('active', !isCampus);
    if (btnCampus) btnCampus.classList.toggle('active', isCampus);
    if (btnGps) btnGps.style.display = isCampus ? 'inline-flex' : 'none';
    if (panelKiosk) panelKiosk.style.display = isCampus ? 'none' : 'flex';
    if (panelCampus) panelCampus.style.display = isCampus ? 'block' : 'none';
    if (mapTitle) mapTitle.textContent = isCampus ? 'Zona Pengantaran Area Kampus III UMM' : 'Peta Titik Mesin Kiosk Kampus III UMM';
    if (mapHint) mapHint.textContent = isCampus ? 'Klik atau geser pin ke lokasi manapun (taman, lapangan, asrama, gedung)' : 'Klik pin pada peta untuk memilih mesin kiosk';

    updateSelectedMapLabel(isCampus ? (pesanan.deliveryLocation ? 'Titik antar: ' + pesanan.deliveryLocation : 'Klik / geser pin di peta atau pilih area di bawah') : 'Kiosk terpilih: ' + pesanan.kiosk);
    renderCetakMapMarkers();
    hitungTotal();
  }

  const btnUseGps = document.getElementById('btnUseGpsLocation');
  if (btnUseGps) {
    btnUseGps.addEventListener('click', function () {
      if (!navigator.geolocation) {
        showBoxError(wizardDeliveryError, wizardDeliveryErrorText, 'Peramban tidak mendukung GPS. Geser pin secara manual pada peta.');
        return;
      }
      btnUseGps.disabled = true;
      navigator.geolocation.getCurrentPosition(
        function (pos) {
          btnUseGps.disabled = false;
          const lat = pos.coords.latitude;
          const lng = pos.coords.longitude;
          if (!isInsideCampusBounds(lat, lng)) {
            showBoxError(wizardDeliveryError, wizardDeliveryErrorText, 'Lokasi GPS kamu terdeteksi di luar area Kampus III UMM. Geser pin di dalam garis zona kampus pada peta.');
            return;
          }
          hideBoxError(wizardDeliveryError);
          if (cetakMap) cetakMap.setView([lat, lng], 17, { animate: true });
          placeCampusDeliveryPin(lat, lng, 'Lokasi GPS Saya');
        },
        function () {
          btnUseGps.disabled = false;
          showBoxError(wizardDeliveryError, wizardDeliveryErrorText, 'Izin lokasi ditolak atau GPS tidak aktif. Silakan klik / geser pin langsung di peta.');
        },
        { enableHighAccuracy: true, timeout: 8000 }
      );
    });
  }

  const btnModeKiosk = document.getElementById('btnModeKiosk');
  const btnModeCampus = document.getElementById('btnModeCampus');
  if (btnModeKiosk) btnModeKiosk.addEventListener('click', function () { setDeliveryMode('kiosk'); });
  if (btnModeCampus) btnModeCampus.addEventListener('click', function () { setDeliveryMode('campus'); });

  document.querySelectorAll('.campus-spot-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      selectCampusSpot(
        this.getAttribute('data-spot-id'),
        this.getAttribute('data-spot-name'),
        this.getAttribute('data-spot-lat'),
        this.getAttribute('data-spot-lng'),
        this.getAttribute('data-spot-eta')
      );
    });
  });

  if (inputDeliveryPlace) {
    inputDeliveryPlace.addEventListener('input', function () {
      pesanan.deliveryLocation = this.value.trim();
      if (pesanan.deliveryLocation) setFieldError(inputDeliveryPlace, errDeliveryPlace, '');
      hitungTotal();
    });
    inputDeliveryPlace.addEventListener('blur', function () {
      if (pesanan.deliveryType === 'campus' && !this.value.trim()) {
        setFieldError(inputDeliveryPlace, errDeliveryPlace, 'Nama tempat atau area di kampus wajib diisi.');
      }
    });
  }
  if (inputDeliveryDetail) {
    inputDeliveryDetail.addEventListener('input', function () {
      pesanan.deliveryDetail = this.value.trim();
      if (pesanan.deliveryDetail) setFieldError(inputDeliveryDetail, errDeliveryDetail, '');
    });
    inputDeliveryDetail.addEventListener('blur', function () {
      if (pesanan.deliveryType === 'campus' && !this.value.trim()) {
        setFieldError(inputDeliveryDetail, errDeliveryDetail, 'Patokan spesifik atau ruangan wajib diisi.');
      }
    });
  }
  if (inputRecipientName) {
    inputRecipientName.addEventListener('input', function () {
      pesanan.recipientName = this.value.trim();
      if (pesanan.recipientName) setFieldError(inputRecipientName, errRecipientName, '');
    });
    inputRecipientName.addEventListener('blur', function () {
      if (pesanan.deliveryType === 'campus' && !this.value.trim()) {
        setFieldError(inputRecipientName, errRecipientName, 'Nama penerima wajib diisi.');
      }
    });
  }
  if (inputDeliveryNotes) {
    inputDeliveryNotes.addEventListener('input', function () {
      pesanan.deliveryNotes = this.value.trim();
    });
  }

  document.querySelectorAll('.opsi-app-kertas').forEach(function (card) {
    card.addEventListener('click', function () {
      document.querySelectorAll('.opsi-app-kertas').forEach(function (c) { c.classList.remove('selected'); });
      this.classList.add('selected');
      const input = this.querySelector('input');
      if (input) input.checked = true;
      const jenis = input ? input.value : 'a4_75';
      if (jenis === 'a4_75') pesanan.kertas = { code: 'a4_75', nama: 'A4 Standard (75 GSM)', tambah: 0 };
      if (jenis === 'a4_80') pesanan.kertas = { code: 'a4_80', nama: 'A4 Tebal (80 GSM)', tambah: 50 };
      if (jenis === 'f4_80') pesanan.kertas = { code: 'f4_80', nama: 'F4 Folio (80 GSM)', tambah: 100 };
      hitungTotal();
    });
  });

  document.querySelectorAll('.opsi-app-warna').forEach(function (card) {
    card.addEventListener('click', function () {
      document.querySelectorAll('.opsi-app-warna').forEach(function (c) { c.classList.remove('selected'); });
      this.classList.add('selected');
      const input = this.querySelector('input');
      if (input) input.checked = true;
      const mode = input ? input.value : 'bw';
      if (mode === 'bw') pesanan.warna = { code: 'bw', nama: 'Hitam Putih', harga: 350 };
      if (mode === 'color_std') pesanan.warna = { code: 'color_std', nama: 'Warna Standar', harga: 1000 };
      if (mode === 'color_full') pesanan.warna = { code: 'color_full', nama: 'Full Color Foto', harga: 2000 };
      hitungTotal();
    });
  });

  document.querySelectorAll('.opsi-app-jilid').forEach(function (card) {
    card.addEventListener('click', function () {
      document.querySelectorAll('.opsi-app-jilid').forEach(function (c) { c.classList.remove('selected'); });
      this.classList.add('selected');
      const input = this.querySelector('input');
      if (input) input.checked = true;
      const jenis = input ? input.value : 'none';
      if (jenis === 'none') pesanan.jilid = { code: 'none', nama: 'Tanpa Jilid', harga: 0 };
      if (jenis === 'steples') pesanan.jilid = { code: 'steples', nama: 'Jilid Steples Sudut', harga: 1000 };
      if (jenis === 'lakban') pesanan.jilid = { code: 'lakban', nama: 'Jilid Lakban Mika', harga: 3500 };
      hitungTotal();
    });
  });

  document.querySelectorAll('.opsi-app-kiosk').forEach(function (card) {
    card.addEventListener('click', function () {
      if (this.getAttribute('data-online') !== '1') {
        showBoxError(wizardDeliveryError, wizardDeliveryErrorText, 'Kiosk ini sedang dalam perawatan dan belum bisa dipilih.');
        return;
      }
      hideBoxError(wizardDeliveryError);
      document.querySelectorAll('.opsi-app-kiosk').forEach(function (c) { c.classList.remove('selected'); });
      this.classList.add('selected');
      const input = this.querySelector('input');
      if (input) {
        input.checked = true;
        pesanan.kiosk = input.value;
      }
      pesanan.lat = parseFloat(this.getAttribute('data-lat')) || pesanan.lat;
      pesanan.lng = parseFloat(this.getAttribute('data-lng')) || pesanan.lng;
      updateSelectedMapLabel('Kiosk terpilih: ' + pesanan.kiosk);
      if (cetakMap) {
        cetakMap.setView([pesanan.lat, pesanan.lng], 17, { animate: true });
        renderCetakMapMarkers();
      }
      hitungTotal();
    });
  });

  if (inputAppHalaman) {
    inputAppHalaman.addEventListener('input', function () {
      const val = Math.max(1, parseInt(this.value, 10) || 1);
      pesanan.file.halaman = val;
      if (previewInfoFile && pesanan.file.nama !== 'Belum dipilih') {
        previewInfoFile.textContent = `${val} Halaman · ${pesanan.file.ukuran} · ${pesanan.file.ekstensi}`;
      }
      hitungTotal();
    });
  }

  if (inputRangkap) {
    inputRangkap.addEventListener('input', function () {
      pesanan.rangkap = Math.max(1, parseInt(this.value, 10) || 1);
      hitungTotal();
    });
  }

  if (toggleDuplexApp) {
    toggleDuplexApp.addEventListener('change', function () {
      pesanan.duplex = this.checked;
      hitungTotal();
    });
  }

  document.querySelectorAll('.payment-method-card').forEach(function (card) {
    card.addEventListener('click', function () {
      document.querySelectorAll('.payment-method-card').forEach(function (c) { c.classList.remove('selected'); });
      this.classList.add('selected');
      pesanan.paymentMethod = this.getAttribute('data-method') || 'qris';
      pesanan.paymentLabel = this.getAttribute('data-label') || 'QRIS';
      const btnCreate = document.getElementById('btnCreatePayment');
      if (btnCreate && pesanan.savedOrder) {
        btnCreate.innerHTML = `<span>Perbarui Tagihan (${escapeHtml(pesanan.paymentLabel)})</span>`;
      }
    });
  });

  function stopPaymentPolling() {
    if (paymentPollInterval) {
      clearInterval(paymentPollInterval);
      paymentPollInterval = null;
    }
    if (qrisTimerInterval) {
      clearInterval(qrisTimerInterval);
      qrisTimerInterval = null;
    }
  }

  function mulaiTimerExpired(expiredIso) {
    const timerElement = document.getElementById('qrisTimerText');
    if (!timerElement) return;
    if (qrisTimerInterval) clearInterval(qrisTimerInterval);

    let targetMs = Date.now() + (50 * 60 * 1000);
    if (expiredIso) {
      const parsed = Date.parse(expiredIso);
      if (!isNaN(parsed) && parsed > Date.now()) {
        targetMs = parsed;
      }
    }

    function tick() {
      const diffSec = Math.max(0, Math.floor((targetMs - Date.now()) / 1000));
      const menit = String(Math.floor(diffSec / 60)).padStart(2, '0');
      const detik = String(diffSec % 60).padStart(2, '0');
      timerElement.textContent = diffSec > 0 ? `Sisa Waktu Bayar: ${menit}:${detik}` : 'Waktu pembayaran telah habis. Buat tagihan baru.';
      if (diffSec <= 0) {
        clearInterval(qrisTimerInterval);
      }
    }

    tick();
    qrisTimerInterval = setInterval(tick, 1000);
  }

  function renderInvoiceUI(payment) {
    const invoiceBox = document.getElementById('paymentInvoiceBox');
    const titleEl = document.getElementById('invoiceMethodTitle');
    const qrCanvas = document.getElementById('qrCodeCanvas');
    const qrWrap = document.getElementById('qrCodeRenderWrap');
    const qrCaption = document.getElementById('qrCaptionText');
    const transferBox = document.getElementById('transferDestBox');
    const transferTypeLabel = document.getElementById('transferDestTypeLabel');
    const transferNumber = document.getElementById('transferDestNumber');
    const transferName = document.getElementById('transferDestName');
    const btnCopyDest = document.getElementById('btnCopyDestNumber');
    const baseEl = document.getElementById('invoiceBaseAmount');
    const uniqEl = document.getElementById('invoiceUniqueCode');
    const exactEl = document.getElementById('invoiceExactTotal');
    const statusLine = document.getElementById('invoiceStatusLine');
    const btnDemo = document.getElementById('btnConfirmDemoPayment');

    const methodCode = String(payment.method || pesanan.paymentMethod || 'qris').toLowerCase();
    const isQris = methodCode === 'qris';
    const isEwallet = ['dana', 'gopay', 'shopeepay', 'ovo', 'linkaja'].includes(methodCode);

    if (invoiceBox) invoiceBox.style.display = 'flex';
    if (titleEl) titleEl.textContent = `PEMBAYARAN ${(payment.method_label || pesanan.paymentLabel).toUpperCase()} CEPATIK`;
    if (baseEl) baseEl.textContent = formatRupiah(payment.amount || pesanan.total);
    if (uniqEl) uniqEl.textContent = '+' + formatRupiah(payment.unique || 0);
    if (exactEl) exactEl.textContent = formatRupiah(payment.total || pesanan.total);
    if (statusLine) statusLine.textContent = 'Menunggu pembayaran terdeteksi otomatis...';

    if (qrCanvas) {
      qrCanvas.innerHTML = '';
      if (isQris && payment.qr_string) {
        if (qrWrap) qrWrap.style.display = 'flex';
        if (transferBox) transferBox.style.display = 'none';
        if (typeof window.QRCode !== 'undefined') {
          new window.QRCode(qrCanvas, {
            text: payment.qr_string,
            width: 184,
            height: 184,
            colorDark: '#2D2825',
            colorLight: '#FFFFFF',
            correctLevel: window.QRCode.CorrectLevel.M
          });
          if (qrCaption) qrCaption.textContent = 'Pindai QR di atas menggunakan aplikasi pembayaran apa saja';
        } else {
          qrCanvas.innerHTML = `<div class="qr-text-fallback">Kode Bayar:<br><code>${escapeHtml(payment.payment_id || payment.ticket_code)}</code></div>`;
        }
      } else {
        if (qrWrap) qrWrap.style.display = 'none';
        if (transferBox) transferBox.style.display = 'flex';
        if (transferTypeLabel) {
          transferTypeLabel.textContent = isEwallet
            ? `Nomor ${payment.method_label || pesanan.paymentLabel} Tujuan`
            : `Nomor Rekening ${payment.method_label || pesanan.paymentLabel}`;
        }
        const acctNum = payment.account_number || '0812-3456-7890';
        if (transferNumber) transferNumber.textContent = acctNum;
        if (transferName) transferName.textContent = payment.account_name || 'Cepatik Kampus UMM';
        if (btnCopyDest) {
          btnCopyDest.onclick = function () {
            const cleanNum = String(acctNum).replace(/[^0-9]/g, '');
            if (navigator.clipboard) {
              navigator.clipboard.writeText(cleanNum).catch(function () {});
            }
            btnCopyDest.textContent = 'Tersalin';
            setTimeout(function () { btnCopyDest.textContent = 'Salin'; }, 1600);
          };
        }
      }
    }

    if (btnDemo) {
      btnDemo.style.display = payment.simulated ? 'inline-flex' : 'none';
    }

    mulaiTimerExpired(payment.expired_at);
  }

  function finishOrderSuccess(savedOrder, payment) {
    stopPaymentPolling();

    const saved = savedOrder || pesanan.savedOrder || {};
    pesanan.tiket = saved.ticket_code || saved.id || pesanan.tiket;

    const displayTiket = document.getElementById('displayTiket');
    const displayMetodeSukses = document.getElementById('displayMetodeSukses');
    const displayLokasiSukses = document.getElementById('displayLokasiSukses');
    const rowRuangan = document.getElementById('rowDetailRuanganSukses');
    const displayRuangan = document.getElementById('displayRuanganSukses');
    const displayPayment = document.getElementById('displayPaymentSukses');
    const displayStorageStatus = document.getElementById('displayStorageStatus');
    const ticketPreviewBox = document.getElementById('ticketStoragePreviewBox');
    const ticketPreviewContent = document.getElementById('ticketStoragePreviewContent');
    const btnChatAfter = document.getElementById('btnChatAfterOrder');

    if (displayTiket) displayTiket.textContent = pesanan.tiket;
    if (displayMetodeSukses) displayMetodeSukses.textContent = pesanan.deliveryType === 'campus' ? 'Antar Area Kampus' : 'Ambil di Kiosk';
    if (displayLokasiSukses) displayLokasiSukses.textContent = pesanan.deliveryType === 'campus' ? pesanan.deliveryLocation : pesanan.kiosk;

    if (rowRuangan && displayRuangan) {
      if (pesanan.deliveryType === 'campus') {
        rowRuangan.style.display = 'flex';
        displayRuangan.textContent = `${pesanan.deliveryDetail} (${pesanan.recipientName})`;
      } else {
        rowRuangan.style.display = 'none';
      }
    }

    if (displayPayment) {
      displayPayment.textContent = `Lunas · ${(payment && payment.method_label) || pesanan.paymentLabel}`;
    }
    if (displayStorageStatus) {
      displayStorageStatus.textContent = pesanan.deliveryType === 'campus'
        ? 'Masuk Antrean Cetak & Pengantaran'
        : 'Masuk Antrean Mesin Kiosk';
    }

    if (ticketPreviewBox && ticketPreviewContent && saved.image_url) {
      ticketPreviewBox.style.display = 'block';
      if (saved.is_image) {
        ticketPreviewContent.innerHTML = `
          <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; min-width:0;">
            <a href="${saved.image_url}" target="_blank" rel="noopener noreferrer" style="flex-shrink:0;">
              <img src="${saved.image_url}" alt="Pratinjau foto ${escapeHtml(saved.file_name || pesanan.file.nama)}" width="76" height="76" loading="lazy" decoding="async" style="width:76px; height:76px; object-fit:cover; border-radius:10px; border:1px solid var(--border-color); display:block;">
            </a>
            <div style="flex:1; min-width:0; font-size:12px;">
              <div class="preview-filename-ellipsis" title="${escapeHtml(saved.file_name || pesanan.file.nama)}">${escapeHtml(saved.file_name || pesanan.file.nama)}</div>
              <a href="${saved.image_url}" target="_blank" style="color:var(--primary); font-weight:600; text-decoration:underline;">Buka Foto Ukuran Penuh</a>
            </div>
          </div>
        `;
      } else {
        ticketPreviewContent.innerHTML = `
          <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; font-size:12px; min-width:0;">
            <div class="preview-filename-ellipsis" title="${escapeHtml(saved.file_name || pesanan.file.nama)}">${escapeHtml(saved.file_name || pesanan.file.nama)}</div>
            <a href="${saved.image_url}" target="_blank" class="btn btn-cek" style="font-size:11.5px; padding:6px 12px; text-decoration:none; flex-shrink:0;">Lihat Berkas</a>
          </div>
        `;
      }
    }

    if (btnChatAfter) {
      btnChatAfter.onclick = function () {
        if (window.openCepatikChat) window.openCepatikChat(pesanan.tiket);
      };
    }

    if (window.CepatikDB && savedOrder) {
      const current = window.CepatikDB.getOrders();
      current.unshift(savedOrder);
      window.CepatikDB.saveOrders(current);
    }

    pindahLangkah(5);
  }

  async function pollPaymentStatus(manual) {
    if (!pesanan.tiket) return;
    const statusLine = document.getElementById('invoiceStatusLine');
    if (manual && statusLine) statusLine.textContent = 'Memeriksa status pembayaran...';

    try {
      const res = await fetch(`${getApiBase()}/payments/${encodeURIComponent(pesanan.tiket)}/status`, {
        headers: { 'Accept': 'application/json' }
      });
      const json = await res.json();
      if (!res.ok || !json.data) return;

      const pay = json.data;
      if (pay.status === 'PAID') {
        finishOrderSuccess(json.order || pesanan.savedOrder, pay);
      } else if (pay.status === 'EXPIRED') {
        stopPaymentPolling();
        if (statusLine) statusLine.textContent = 'Tagihan kedaluwarsa. Klik Buat Tagihan Pembayaran untuk membuat kode baru.';
      } else if (manual && statusLine) {
        statusLine.textContent = 'Pembayaran belum terdeteksi. Pastikan nominal transfer sudah termasuk kode unik.';
      }
    } catch (e) {}
  }

  const btnCreatePayment = document.getElementById('btnCreatePayment');
  if (btnCreatePayment) {
    btnCreatePayment.addEventListener('click', async function () {
      hideBoxError(wizardPaymentError);

      if (!selectedRawFile && !pesanan.savedOrder) {
        showBoxError(wizardUploadError, wizardUploadErrorText, 'Unggah berkas terlebih dahulu di Langkah 1.');
        pindahLangkah(1);
        return;
      }

      btnCreatePayment.disabled = true;
      btnCreatePayment.innerHTML = '<span>Menyiapkan Tagihan...</span>';

      try {
        if (!pesanan.savedOrder) {
          const randomNum = Math.floor(1000 + Math.random() * 9000);
          pesanan.tiket = 'CPT-' + randomNum;
          pesanan.pin = String(randomNum);

          const formData = new FormData();
          formData.append('_ajax', '1');
          formData.append('init_payment', '1');
          formData.append('upload_scope', 'printable');
          formData.append('ticket_code', pesanan.tiket);
          formData.append('pin', pesanan.pin);
          formData.append('file_name', pesanan.file.nama);
          formData.append('paper_type', pesanan.kertas.code);
          formData.append('ink_mode', pesanan.warna.code);
          formData.append('pages', String(Math.max(1, pesanan.file.halaman)));
          formData.append('copies', String(Math.max(1, pesanan.rangkap)));
          formData.append('is_duplex', pesanan.duplex ? '1' : '0');
          formData.append('finishing', pesanan.jilid.code);
          formData.append('delivery_type', pesanan.deliveryType);
          formData.append('kiosk_name', pesanan.kiosk);
          formData.append('delivery_location', pesanan.deliveryType === 'campus' ? pesanan.deliveryLocation : '');
          formData.append('delivery_detail', pesanan.deliveryType === 'campus' ? pesanan.deliveryDetail : '');
          formData.append('recipient_name', pesanan.deliveryType === 'campus' ? pesanan.recipientName : '');
          formData.append('notes', pesanan.deliveryType === 'campus' ? pesanan.deliveryNotes : '');
          formData.append('delivery_lat', String(pesanan.lat));
          formData.append('delivery_lng', String(pesanan.lng));
          formData.append('payment_method', pesanan.paymentMethod);
          formData.append('image', selectedRawFile);

          const res = await fetch('cetak.php', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: formData
          });

          const json = await res.json();
          if (!res.ok || !json.payment) {
            const firstErr = (json && json.errors)
              ? Object.values(json.errors)[0][0]
              : (json && json.message ? json.message : 'Gagal membuat tagihan pembayaran.');
            showBoxError(wizardPaymentError, wizardPaymentErrorText, firstErr);
            btnCreatePayment.disabled = false;
            btnCreatePayment.innerHTML = '<span>Buat Tagihan Pembayaran</span>';
            return;
          }

          pesanan.savedOrder = json.data || json.order;
          pesanan.tiket = (pesanan.savedOrder && pesanan.savedOrder.ticket_code) || pesanan.tiket;
          pesanan.activePayment = json.payment;
        } else {
          const res = await fetch(`${getApiBase()}/payments/create`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: JSON.stringify({
              ticket_code: pesanan.tiket,
              method: pesanan.paymentMethod,
              customer: pesanan.recipientName || 'Mahasiswa UMM'
            })
          });

          const json = await res.json();
          if (!res.ok || !json.data) {
            showBoxError(wizardPaymentError, wizardPaymentErrorText, (json && json.message) || 'Gagal memperbarui tagihan pembayaran.');
            btnCreatePayment.disabled = false;
            btnCreatePayment.innerHTML = `<span>Perbarui Tagihan (${escapeHtml(pesanan.paymentLabel)})</span>`;
            return;
          }

          pesanan.activePayment = json.data;
          if (json.already_paid) {
            finishOrderSuccess(json.order || pesanan.savedOrder, json.data);
            return;
          }
        }

        renderInvoiceUI(pesanan.activePayment);
        if (paymentPollInterval) clearInterval(paymentPollInterval);
        paymentPollInterval = setInterval(function () { pollPaymentStatus(false); }, 5000);

        btnCreatePayment.disabled = false;
        btnCreatePayment.innerHTML = `<span>Ganti Metode &amp; Buat Ulang Tagihan</span>`;
      } catch (err) {
        showBoxError(wizardPaymentError, wizardPaymentErrorText, 'Tidak dapat terhubung ke server pembayaran.');
        btnCreatePayment.disabled = false;
        btnCreatePayment.innerHTML = '<span>Buat Tagihan Pembayaran</span>';
      }
    });
  }

  const btnCheckStatus = document.getElementById('btnCheckPaymentStatus');
  if (btnCheckStatus) {
    btnCheckStatus.addEventListener('click', function () {
      pollPaymentStatus(true);
    });
  }

  const btnConfirmDemo = document.getElementById('btnConfirmDemoPayment');
  if (btnConfirmDemo) {
    btnConfirmDemo.addEventListener('click', async function () {
      if (!pesanan.tiket) return;
      btnConfirmDemo.disabled = true;
      btnConfirmDemo.textContent = 'Memverifikasi...';
      try {
        const res = await fetch(`${getApiBase()}/payments/${encodeURIComponent(pesanan.tiket)}/confirm-demo`, {
          method: 'POST',
          headers: { 'Accept': 'application/json' }
        });
        const json = await res.json();
        if (res.ok && json.data) {
          finishOrderSuccess(json.order || pesanan.savedOrder, json.data);
          return;
        }
        showBoxError(wizardPaymentError, wizardPaymentErrorText, (json && json.message) || 'Konfirmasi gagal.');
      } catch (e) {
        showBoxError(wizardPaymentError, wizardPaymentErrorText, 'Gagal mengonfirmasi pembayaran.');
      }
      btnConfirmDemo.disabled = false;
      btnConfirmDemo.textContent = 'Konfirmasi Pembayaran';
    });
  }

  window.pindahLangkah = function (tujuan) {
    if (tujuan < 1 || tujuan > 5) return;

    if (tujuan > 1 && !fileSudahDipilih) {
      showBoxError(wizardUploadError, wizardUploadErrorText, 'Unggah berkas dokumen atau foto terlebih dahulu sebelum melanjutkan.');
      return;
    }

    if (tujuan === 4 && pesanan.deliveryType === 'campus') {
      if (langkahSaatIni !== 3) {
        langkahSaatIni = 3;
        wizardSteps.forEach(function (step, index) {
          const idx = index + 1;
          step.classList.remove('active', 'completed');
          if (idx === 3) step.classList.add('active');
          else if (idx < 3) step.classList.add('completed');
        });
        stepPanels.forEach(function (panel) {
          panel.classList.toggle('active-panel', parseInt(panel.dataset.step, 10) === 3);
        });
        try { initCetakMap(); } catch (e) {}
      }
      if (!validateCampusDeliveryFields()) {
        return;
      }
    }

    if (tujuan !== 4) {
      stopPaymentPolling();
    }

    langkahSaatIni = tujuan;

    wizardSteps.forEach(function (step, index) {
      const stepIndex = index + 1;
      step.classList.remove('active', 'completed');
      if (stepIndex === langkahSaatIni) step.classList.add('active');
      else if (stepIndex < langkahSaatIni) step.classList.add('completed');
    });

    stepPanels.forEach(function (panel) {
      panel.classList.remove('active-panel');
      if (parseInt(panel.dataset.step, 10) === langkahSaatIni) {
        panel.classList.add('active-panel');
      }
    });

    if (langkahSaatIni === 3) {
      try { initCetakMap(); } catch (e) {}
    }

    window.scrollTo({ top: 80, behavior: 'smooth' });
  };

  const params = new URLSearchParams(window.location.search);
  const preKiosk = params.get('kiosk');
  if (preKiosk) {
    const matchCard = document.querySelector(`.opsi-app-kiosk[data-kiosk-id="${preKiosk}"][data-online="1"]`);
    if (matchCard) matchCard.click();
  }

  const cetakStarPicker = document.getElementById('cetakStarPicker');
  const cetakReviewRating = document.getElementById('cetakReviewRating');
  const formCetakReview = document.getElementById('formCetakReview');

  if (cetakStarPicker && cetakReviewRating) {
    cetakStarPicker.querySelectorAll('.star-pick-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const val = Number(this.getAttribute('data-rating')) || 5;
        cetakReviewRating.value = String(val);
        cetakStarPicker.querySelectorAll('.star-pick-btn').forEach(function (b) {
          b.classList.toggle('active', Number(b.getAttribute('data-rating')) <= val);
        });
      });
    });
  }

  if (formCetakReview) {
    formCetakReview.addEventListener('submit', async function (e) {
      e.preventDefault();
      const fb = document.getElementById('cetakReviewFeedback');
      const btn = document.getElementById('btnSubmitCetakReview');
      if (btn) btn.disabled = true;
      if (fb) { fb.textContent = 'Mengirim rating...'; fb.className = 'review-feedback-msg'; }

      try {
        const res = await fetch(`${getApiBase()}/reviews`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify({
            ticket_code: pesanan.tiket || '',
            reviewer_name: document.getElementById('cetakReviewName').value.trim(),
            faculty: document.getElementById('cetakReviewFaculty').value.trim(),
            rating: parseInt(cetakReviewRating ? cetakReviewRating.value : '5', 10),
            comment: document.getElementById('cetakReviewComment').value.trim()
          })
        });
        const json = await res.json();
        if (!res.ok) {
          if (fb) { fb.textContent = json.message || 'Gagal mengirim rating.'; fb.className = 'review-feedback-msg is-error'; }
          if (btn) btn.disabled = false;
        } else {
          if (fb) { fb.textContent = 'Terima kasih! Rating kamu sudah tayang di Beranda.'; fb.className = 'review-feedback-msg is-success'; }
          formCetakReview.querySelectorAll('input, button').forEach(function (el) { el.disabled = true; });
        }
      } catch (err) {
        if (fb) { fb.textContent = 'Gagal terhubung ke server.'; fb.className = 'review-feedback-msg is-error'; }
        if (btn) btn.disabled = false;
      }
    });
  }

  hitungTotal();
});
