/**
 * SISTEM.JS - CEPATIK WEB APPLICATION (Week 12 · Real Multipart Upload & Public Storage)
 * Logika wizard alur pemesanan cetak mandiri 5-langkah:
 * 1. Unggah Dokumen / Foto & Validasi Berkas (maks. 2048 KB / 2 MB) + Pratinjau Foto Live
 * 2. Konfigurasi Kertas, Warna, Duplex, & Penjilidan
 * 3. Pemilihan Mesin Kiosk & Loker Mandiri
 * 4. Pembayaran Instan QRIS & Upload Multipart `FormData` ke Laravel Public Storage + MySQL
 * 5. Penerbitan Kode Tiket Kiosk & Pratinjau Berkas langsung dari Storage
 */

document.addEventListener('DOMContentLoaded', function () {
  const MAX_FILE_BYTES = 2048 * 1024; // 2048 KB (2 MB) sesuai aturan Week 12
  const ALLOWED_EXTENSIONS = ['PDF', 'DOC', 'DOCX', 'PPT', 'PPTX', 'JPG', 'JPEG', 'PNG', 'WEBP'];
  const IMAGE_EXTENSIONS = ['JPG', 'JPEG', 'PNG', 'WEBP'];

  const pesanan = {
    file: {
      nama: 'Belum dipilih',
      ukuran: '0 MB',
      halaman: 0,
      ekstensi: '',
      isImage: false
    },
    kertas: { code: 'a4_75', nama: 'A4 Standard (75 GSM)', tambah: 0 },
    warna: { code: 'bw', nama: 'Hitam Putih', harga: 350 },
    duplex: false,
    rangkap: 1,
    jilid: { code: 'none', nama: 'Tanpa Jilid', harga: 0 },
    kiosk: 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
    total: 0,
    tiket: '',
    pin: ''
  };

  let langkahSaatIni = 1;
  let fileSudahDipilih = false;
  let selectedRawFile = null;
  let previewObjectUrl = null;
  let qrisTimerInterval = null;

  // Elemen DOM Wizard
  const wizardSteps = document.querySelectorAll('.wizard-step');
  const stepPanels = document.querySelectorAll('.step-panel');
  const ringkasFile = document.getElementById('ringkasFile');
  const ringkasHalaman = document.getElementById('ringkasHalaman');
  const ringkasKertas = document.getElementById('ringkasKertas');
  const ringkasWarna = document.getElementById('ringkasWarna');
  const ringkasDuplex = document.getElementById('ringkasDuplex');
  const ringkasJilid = document.getElementById('ringkasJilid');
  const ringkasKiosk = document.getElementById('ringkasKiosk');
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
  const btnHapusBerkas = document.getElementById('btnHapusBerkas');
  const inputRangkap = document.getElementById('inputRangkap');
  const inputAppHalaman = document.getElementById('inputAppHalaman');
  const toggleDuplexApp = document.getElementById('toggleDuplexApp');

  function showUploadError(msg) {
    if (wizardUploadError && wizardUploadErrorText) {
      wizardUploadErrorText.textContent = msg;
      wizardUploadError.style.display = 'block';
    } else {
      alert(msg);
    }
  }

  function clearUploadError() {
    if (wizardUploadError) {
      wizardUploadError.style.display = 'none';
    }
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
    if (previewFileBadgeIcon) {
      previewFileBadgeIcon.style.display = 'flex';
    }
    if (sidebarImagePreviewWrap) {
      sidebarImagePreviewWrap.style.display = 'none';
    }
    if (sidebarImagePreview) {
      sidebarImagePreview.src = '';
    }
  }

  // =========================================================================
  // 1. PEMROSESAN & VALIDASI BERKAS / FOTO (MAKS. 2048 KB)
  // =========================================================================
  function prosesBerkas(file) {
    if (!file) return;
    clearUploadError();

    const fileExt = (file.name.split('.').pop() || '').toUpperCase();
    if (!ALLOWED_EXTENSIONS.includes(fileExt)) {
      showUploadError(`Format file ".${fileExt || '?'}" tidak didukung. Unggah foto (JPG/PNG/WEBP) atau dokumen cetak (PDF/DOCX/PPTX).`);
      if (inputAppFile) inputAppFile.value = '';
      return;
    }

    if (file.size > MAX_FILE_BYTES) {
      const sizeKb = Math.round(file.size / 1024);
      showUploadError(`Ukuran file terlalu besar (${sizeKb} KB). Maksimal ukuran berkas adalah 2048 KB (2 MB).`);
      if (inputAppFile) inputAppFile.value = '';
      return;
    }

    selectedRawFile = (file instanceof File) ? file : null;
    const isImage = IMAGE_EXTENSIONS.includes(fileExt);

    let ukuranFormatted = '';
    if (file.size >= 1024 * 1024) {
      ukuranFormatted = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
    } else {
      ukuranFormatted = Math.max(1, Math.round(file.size / 1024)) + ' KB';
    }

    let estimasiHalaman = 1;
    if (file.size > 0) {
      if (isImage) {
        estimasiHalaman = 1;
      } else if (fileExt === 'PPT' || fileExt === 'PPTX') {
        estimasiHalaman = Math.max(4, Math.min(30, Math.floor(file.size / 350000) || 12));
      } else {
        estimasiHalaman = Math.max(2, Math.min(60, Math.floor(file.size / 70000) || 10));
      }
    }

    pesanan.file.nama = file.name;
    pesanan.file.ukuran = ukuranFormatted;
    pesanan.file.halaman = estimasiHalaman;
    pesanan.file.ekstensi = fileExt;
    pesanan.file.isImage = isImage;
    fileSudahDipilih = true;

    if (inputAppHalaman) {
      inputAppHalaman.value = estimasiHalaman;
    }

    resetPreviewImages();

    if (isImage && selectedRawFile) {
      previewObjectUrl = URL.createObjectURL(selectedRawFile);
      if (previewThumbImg) {
        previewThumbImg.src = previewObjectUrl;
        previewThumbImg.style.display = 'block';
      }
      if (previewFileBadgeIcon) {
        previewFileBadgeIcon.style.display = 'none';
      }
      if (sidebarImagePreview && sidebarImagePreviewWrap) {
        sidebarImagePreview.src = previewObjectUrl;
        sidebarImagePreviewWrap.style.display = 'block';
      }
      // Otomatis pilih mode Full Color Foto untuk file gambar agar realistis
      const fullColorCard = document.querySelector('.opsi-app-warna input[value="color_full"]');
      if (fullColorCard && fullColorCard.closest('.opsi-app-warna')) {
        fullColorCard.closest('.opsi-app-warna').click();
      }
    } else if (previewFileBadgeIcon) {
      previewFileBadgeIcon.textContent = fileExt.slice(0, 4);
      previewFileBadgeIcon.style.display = 'flex';
    }

    if (previewNamaFile) previewNamaFile.textContent = file.name;
    if (previewInfoFile) {
      previewInfoFile.textContent = `${estimasiHalaman} Halaman · ${ukuranFormatted} · Format ${fileExt} · Siap Cetak`;
    }
    if (previewUpload) {
      previewUpload.style.display = 'flex';
    }

    hitungTotal();
  }

  if (inputAppFile) {
    inputAppFile.addEventListener('change', function () {
      if (this.files && this.files.length > 0) {
        prosesBerkas(this.files[0]);
      }
    });
  }

  if (btnHapusBerkas) {
    btnHapusBerkas.addEventListener('click', function (e) {
      e.stopPropagation();
      e.preventDefault();
      fileSudahDipilih = false;
      selectedRawFile = null;
      pesanan.file = { nama: 'Belum dipilih', ukuran: '0 MB', halaman: 0, ekstensi: '', isImage: false };
      if (inputAppFile) inputAppFile.value = '';
      if (previewUpload) previewUpload.style.display = 'none';
      resetPreviewImages();
      clearUploadError();
      hitungTotal();
    });
  }

  if (boxUploadArea) {
    ['dragenter', 'dragover'].forEach(eventName => {
      boxUploadArea.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        boxUploadArea.classList.add('drag-over');
      }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
      boxUploadArea.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        boxUploadArea.classList.remove('drag-over');
      }, false);
    });

    boxUploadArea.addEventListener('drop', function (e) {
      const dt = e.dataTransfer;
      if (dt && dt.files && dt.files.length > 0) {
        prosesBerkas(dt.files[0]);
      }
    }, false);
  }

  // =========================================================================
  // 2. FUNGSI PERPINDAHAN LANGKAH WIZARD
  // =========================================================================
  window.pindahLangkah = function (tujuan) {
    if (tujuan < 1 || tujuan > 5) return;

    if (tujuan > 1 && !fileSudahDipilih && langkahSaatIni === 1) {
      showUploadError('File cetak (foto/dokumen) wajib diunggah terlebih dahulu sebelum melanjutkan.');
      if (boxUploadArea) {
        boxUploadArea.scrollIntoView({ behavior: 'smooth', block: 'center' });
        boxUploadArea.classList.add('drag-over');
        setTimeout(() => boxUploadArea.classList.remove('drag-over'), 800);
      }
      return;
    }

    langkahSaatIni = tujuan;

    wizardSteps.forEach((step, index) => {
      const stepIndex = index + 1;
      step.classList.remove('active', 'completed');
      if (stepIndex === langkahSaatIni) {
        step.classList.add('active');
      } else if (stepIndex < langkahSaatIni) {
        step.classList.add('completed');
      }
    });

    stepPanels.forEach((panel) => {
      panel.classList.remove('active-panel');
      if (parseInt(panel.dataset.step) === langkahSaatIni) {
        panel.classList.add('active-panel');
      }
    });

    if (langkahSaatIni === 4) {
      mulaiTimerQRIS(15 * 60);
    } else if (qrisTimerInterval) {
      clearInterval(qrisTimerInterval);
    }

    window.scrollTo({ top: 100, behavior: 'smooth' });
  };

  // =========================================================================
  // 3. COUNTDOWN TIMER QRIS (LANGKAH 4)
  // =========================================================================
  function mulaiTimerQRIS(durasiDetik) {
    const timerElement = document.getElementById('qrisTimerText');
    if (!timerElement) return;

    if (qrisTimerInterval) clearInterval(qrisTimerInterval);

    let sisaWaktu = durasiDetik;
    qrisTimerInterval = setInterval(function () {
      const menit = Math.floor(sisaWaktu / 60);
      const detik = sisaWaktu % 60;
      const formatMenit = menit < 10 ? '0' + menit : menit;
      const formatDetik = detik < 10 ? '0' + detik : detik;

      timerElement.textContent = `⏱ Sisa Waktu Bayar: ${formatMenit}:${formatDetik} Menit`;

      if (sisaWaktu <= 0) {
        clearInterval(qrisTimerInterval);
        timerElement.textContent = '⚠️ Waktu Pembayaran Habis (Silakan Refresh)';
      }
      sisaWaktu--;
    }, 1000);
  }

  // =========================================================================
  // 4. PERHITUNGAN TOTAL HARGA REAL-TIME
  // =========================================================================
  function hitungTotal() {
    if (!fileSudahDipilih || pesanan.file.halaman === 0) {
      pesanan.total = 0;
      if (ringkasFile) ringkasFile.textContent = 'Belum dipilih';
      if (ringkasHalaman) ringkasHalaman.textContent = '0 lembar';
      if (ringkasTotal) ringkasTotal.textContent = 'Rp 0';
      const qrisTotalDisplay = document.getElementById('qrisTotalDisplay');
      if (qrisTotalDisplay) qrisTotalDisplay.textContent = 'Rp 0';
      return;
    }

    const biayaLembar = pesanan.warna.harga + pesanan.kertas.tambah;
    const totalHalaman = pesanan.file.halaman * pesanan.rangkap;

    let subtotalCetak = biayaLembar * totalHalaman;
    if (pesanan.duplex && pesanan.file.halaman > 1) {
      subtotalCetak = Math.round(subtotalCetak * 0.95);
    }

    const totalAkhir = subtotalCetak + (pesanan.jilid.harga * pesanan.rangkap);
    pesanan.total = totalAkhir;

    if (ringkasFile) ringkasFile.textContent = pesanan.file.nama;
    if (ringkasHalaman) ringkasHalaman.textContent = `${pesanan.file.halaman} lbr x ${pesanan.rangkap} rangkap`;
    if (ringkasKertas) ringkasKertas.textContent = pesanan.kertas.nama;
    if (ringkasWarna) ringkasWarna.textContent = pesanan.warna.nama;
    if (ringkasDuplex) ringkasDuplex.textContent = pesanan.duplex ? 'Bolak-balik (Duplex)' : '1 Sisi (Simplex)';
    if (ringkasJilid) ringkasJilid.textContent = pesanan.jilid.nama;
    if (ringkasKiosk) ringkasKiosk.textContent = pesanan.kiosk;
    if (ringkasTotal) ringkasTotal.textContent = 'Rp ' + totalAkhir.toLocaleString('id-ID');

    const qrisTotalDisplay = document.getElementById('qrisTotalDisplay');
    if (qrisTotalDisplay) {
      qrisTotalDisplay.textContent = 'Rp ' + totalAkhir.toLocaleString('id-ID');
    }
  }

  // =========================================================================
  // 5. EVENT LISTENERS OPSI FORMULIR (LANGKAH 2 & 3)
  // =========================================================================
  const opsiKertas = document.querySelectorAll('.opsi-app-kertas');
  opsiKertas.forEach(card => {
    card.addEventListener('click', function () {
      opsiKertas.forEach(c => c.classList.remove('selected'));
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

  const opsiWarna = document.querySelectorAll('.opsi-app-warna');
  opsiWarna.forEach(card => {
    card.addEventListener('click', function () {
      opsiWarna.forEach(c => c.classList.remove('selected'));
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

  const opsiJilid = document.querySelectorAll('.opsi-app-jilid');
  opsiJilid.forEach(card => {
    card.addEventListener('click', function () {
      opsiJilid.forEach(c => c.classList.remove('selected'));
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

  if (inputAppHalaman) {
    inputAppHalaman.addEventListener('input', function () {
      const val = Math.max(1, parseInt(this.value) || 1);
      pesanan.file.halaman = val;
      if (previewInfoFile && pesanan.file.nama !== 'Belum dipilih') {
        previewInfoFile.textContent = `${val} Halaman · ${pesanan.file.ukuran} · Format ${pesanan.file.ekstensi} · Siap Cetak`;
      }
      hitungTotal();
    });
  }

  if (inputRangkap) {
    inputRangkap.addEventListener('input', function () {
      pesanan.rangkap = Math.max(1, parseInt(this.value) || 1);
      hitungTotal();
    });
  }

  if (toggleDuplexApp) {
    toggleDuplexApp.addEventListener('change', function () {
      pesanan.duplex = this.checked;
      hitungTotal();
    });
  }

  const opsiKiosk = document.querySelectorAll('.opsi-app-kiosk');
  opsiKiosk.forEach(card => {
    card.addEventListener('click', function () {
      opsiKiosk.forEach(c => c.classList.remove('selected'));
      this.classList.add('selected');
      const input = this.querySelector('input');
      if (input) input.checked = true;

      pesanan.kiosk = input ? input.value : 'Kiosk Perpustakaan Pusat UMM (Lt. 1)';
      hitungTotal();
    });
  });

  // =========================================================================
  // 6. KONFIRMASI PEMBAYARAN QRIS & PENGIRIMAN BERKAS CETAK
  // =========================================================================
  const btnBayarQRIS = document.getElementById('btnBayarQRIS');
  if (btnBayarQRIS) {
    btnBayarQRIS.addEventListener('click', async function () {
      if (!selectedRawFile) {
        showUploadError('Silakan unggah berkas dokumen atau foto terlebih dahulu di Langkah 1.');
        pindahLangkah(1);
        return;
      }

      btnBayarQRIS.innerHTML = '<span>⏳ Memproses Pembayaran &amp; Mengirim Berkas...</span>';
      btnBayarQRIS.disabled = true;

      const randomNum = Math.floor(1000 + Math.random() * 9000);
      pesanan.tiket = 'CPT-' + randomNum;
      pesanan.pin = randomNum.toString();

      const formData = new FormData();
      formData.append('_ajax', '1');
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
      formData.append('kiosk_name', pesanan.kiosk);
      formData.append('total_price', String(pesanan.total));
      formData.append('image', selectedRawFile);

      try {
        const res = await fetch('cetak.php', {
          method: 'POST',
          headers: { 'Accept': 'application/json' },
          body: formData
        });

        const json = await res.json();

        if (!res.ok) {
          const firstErr = (json && json.errors)
            ? Object.values(json.errors)[0][0]
            : (json && json.message ? json.message : 'Gagal mengunggah berkas ke server.');
          btnBayarQRIS.innerHTML = '<span>Simulasi Bayar QRIS Berhasil</span>';
          btnBayarQRIS.disabled = false;
          showUploadError(firstErr);
          pindahLangkah(1);
          return;
        }

        const saved = json.data || {};
        const clientOrder = json.order || null;

        pesanan.tiket = saved.ticket_code || pesanan.tiket;
        pesanan.pin = saved.pin || pesanan.pin;

        const displayTiket = document.getElementById('displayTiket');
        const displayPIN = document.getElementById('displayPIN');
        const displayLokasiSukses = document.getElementById('displayLokasiSukses');
        const displayStorageStatus = document.getElementById('displayStorageStatus');
        const ticketStoragePreviewBox = document.getElementById('ticketStoragePreviewBox');
        const ticketStoragePreviewContent = document.getElementById('ticketStoragePreviewContent');

        if (displayTiket) displayTiket.textContent = pesanan.tiket;
        if (displayPIN) displayPIN.textContent = pesanan.pin;
        if (displayLokasiSukses) displayLokasiSukses.textContent = pesanan.kiosk;
        if (displayStorageStatus) {
          displayStorageStatus.textContent = '✓ Berkas Diterima & Siap Dicetak di Mesin Kiosk';
        }

        if (ticketStoragePreviewBox && ticketStoragePreviewContent && saved.image_url) {
          ticketStoragePreviewBox.style.display = 'block';
          if (saved.is_image) {
            ticketStoragePreviewContent.innerHTML = `
              <div style="display:flex; gap:14px; align-items:center; flex-wrap:wrap;">
                <a href="${saved.image_url}" target="_blank" rel="noopener noreferrer" title="Lihat foto ukuran penuh">
                  <img src="${saved.image_url}" alt="Pratinjau foto pesanan ${saved.file_name}" width="96" height="96" loading="lazy" decoding="async" style="width:96px; height:96px; object-fit:cover; border-radius:10px; border:1px solid var(--border-color); display:block;">
                </a>
                <div style="flex:1; min-width:180px; font-size:12px;">
                  <div style="font-weight:800; color:var(--text-dark); margin-bottom:4px;">${saved.file_name}</div>
                  <div style="font-size:11.5px; color:var(--text-muted); margin-bottom:8px;">Foto kamu sudah diterima dan siap dicetak.</div>
                  <a href="${saved.image_url}" target="_blank" style="color:var(--primary); font-weight:800; text-decoration:underline;">Lihat Foto Ukuran Penuh &rarr;</a>
                </div>
              </div>
            `;
          } else {
            ticketStoragePreviewContent.innerHTML = `
              <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; font-size:12px;">
                <div>
                  <div style="font-weight:800; color:var(--text-dark);">${saved.file_name}</div>
                  <div style="font-size:11.5px; color:var(--text-muted);">Dokumen kamu sudah diterima dan siap dicetak.</div>
                </div>
                <a href="${saved.image_url}" target="_blank" class="btn btn-cek" style="font-size:11.5px; padding:6px 12px; text-decoration:none;">
                  📄 Buka Dokumen &rarr;
                </a>
              </div>
            `;
          }
        }

        // Sinkronisasi ke CepatikDB lokal
        if (clientOrder && window.CepatikDB) {
          const current = window.CepatikDB.getOrders();
          current.unshift(clientOrder);
          window.CepatikDB.saveOrders(current);
        }

        btnBayarQRIS.innerHTML = '<svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg><span>✓ Pembayaran Berhasil</span>';
        btnBayarQRIS.disabled = false;

        pindahLangkah(5);
      } catch (err) {
        btnBayarQRIS.innerHTML = '<span>Konfirmasi Pembayaran &amp; Cetak</span>';
        btnBayarQRIS.disabled = false;
        showUploadError('Gagal mengirim berkas. Pastikan koneksi lancar lalu coba lagi.');
        pindahLangkah(1);
      }
    });
  }

  hitungTotal();
});
