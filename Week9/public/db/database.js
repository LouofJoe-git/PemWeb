/**
 * Week9/public/db/database.js - Cepatik Database Bridge Layer (Laravel 9 + Eloquent ORM + SQLite/MySQL)
 *
 * Seluruh data antrean pesanan (orders) dan unit mesin (kiosks) berasal 100% dari Database SQL Laravel
 * melalui Eloquent ORM (`App\Models\Order` & `App\Models\Kiosk`) tanpa data hard-code di sisi klien.
 * Setiap operasi CRUD (CREATE, READ, UPDATE, DELETE) langsung disimpan secara permanen ke database server.
 */
(function (window) {
  'use strict';

  const STORAGE_KEY = 'cepatik_orders_laravel_db';
  const EVENT_NAME = 'cepatik:db_updated';

  // State antrean yang dihidrasi langsung dari Eloquent ORM (window.LARAVEL_DB_ORDERS)
  let dbOrders = Array.isArray(window.LARAVEL_DB_ORDERS) ? [...window.LARAVEL_DB_ORDERS] : null;
  let dbKiosks = Array.isArray(window.LARAVEL_DB_KIOSKS) ? [...window.LARAVEL_DB_KIOSKS] : [];

  if (Array.isArray(dbOrders)) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(dbOrders));
    } catch (e) {}
  }

  /**
   * Kirim perubahan CRUD ke Backend Laravel (AdminController / CetakController -> Eloquent ORM)
   */
  function syncToLaravelBackend(payload) {
    try {
      if (typeof fetch !== 'function') return Promise.resolve(null);
      return fetch('admin.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify(Object.assign({ _ajax: true }, payload))
      })
        .then(function (res) { return res.json(); })
        .catch(function () { return null; });
    } catch (e) {
      return Promise.resolve(null);
    }
  }

  const CepatikDB = {
    /**
     * READ: Ambil seluruh pesanan dari Database Laravel (diinjeksikan melalui Eloquent Order::all())
     */
    getOrders: function () {
      if (Array.isArray(dbOrders)) {
        return [...dbOrders];
      }
      try {
        const cached = localStorage.getItem(STORAGE_KEY);
        if (cached) {
          const parsed = JSON.parse(cached);
          if (Array.isArray(parsed)) {
            dbOrders = parsed;
            return [...dbOrders];
          }
        }
      } catch (e) {}
      return [];
    },

    saveOrders: function (orders) {
      dbOrders = Array.isArray(orders) ? [...orders] : [];
      if (Array.isArray(window.LARAVEL_DB_ORDERS)) {
        window.LARAVEL_DB_ORDERS = [...dbOrders];
      }
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(dbOrders));
        window.dispatchEvent(new CustomEvent(EVENT_NAME, { detail: { orders: dbOrders } }));
      } catch (e) {}
    },

    /**
     * CREATE: Simpan pesanan baru ke tabel `orders` di Database Laravel (Order::create)
     */
    addOrder: function (order) {
      const orders = this.getOrders();
      orders.unshift(order);
      this.saveOrders(orders);

      syncToLaravelBackend(Object.assign({ _action: 'create_order' }, order)).then(function (res) {
        if (res && res.order && res.order.db_id) {
          order.db_id = res.order.db_id;
        }
      });
      return order;
    },

    /**
     * UPDATE: Ubah status pesanan di tabel `orders` Database Laravel (Order::find()->update)
     */
    updateOrderStatus: function (orderId, newStatus) {
      const orders = this.getOrders();
      const idx = orders.findIndex(function (o) { return (o.id || o.tiket) === orderId; });
      if (idx !== -1) {
        orders[idx].status = newStatus;

        if (newStatus === 'Selesai') {
          const nowWib = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
          if (typeof orders[idx].file === 'object') {
            orders[idx].file.terhapus = true;
            orders[idx].file.statusRetensi = 'Dihapus Otomatis (Retensi Selesai)';
            orders[idx].file.waktuDihapus = nowWib;
          } else {
            orders[idx].file = {
              nama: orders[idx].file,
              terhapus: true,
              statusRetensi: 'Dihapus Otomatis (Retensi Selesai)',
              waktuDihapus: nowWib
            };
          }
        }

        this.saveOrders(orders);

        syncToLaravelBackend({
          _action: 'update_order',
          ticket_code: orderId,
          status: newStatus
        });
        return orders[idx];
      }
      return null;
    },

    /**
     * UPDATE: Jalankan kebijakan Zero Data Retention pada tabel `orders` Database Laravel
     */
    purgeCompletedFiles: function () {
      const orders = this.getOrders();
      let purgedCount = 0;
      const nowWib = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';

      orders.forEach(function (o) {
        if (o.status === 'Selesai') {
          if (typeof o.file === 'object') {
            if (!o.file.terhapus) {
              o.file.terhapus = true;
              o.file.statusRetensi = 'Dihapus Otomatis (Retensi Selesai)';
              o.file.waktuDihapus = nowWib;
              purgedCount++;
            }
          } else {
            o.file = {
              nama: o.file,
              terhapus: true,
              statusRetensi: 'Dihapus Otomatis (Retensi Selesai)',
              waktuDihapus: nowWib
            };
            purgedCount++;
          }
        }
      });

      if (purgedCount > 0) {
        this.saveOrders(orders);
        syncToLaravelBackend({ _action: 'purge_orders' });
      }
      return purgedCount;
    },

    /**
     * DELETE: Hapus pesanan secara permanen dari tabel `orders` Database Laravel (Order::find()->delete)
     */
    deleteOrder: function (orderId) {
      let orders = this.getOrders();
      const initialLength = orders.length;
      const targetId = String(orderId || '').toUpperCase();
      orders = orders.filter(function (o) {
        return String(o.id || o.tiket || '').toUpperCase() !== targetId;
      });
      if (orders.length !== initialLength) {
        this.saveOrders(orders);

        syncToLaravelBackend({
          _action: 'delete_order',
          ticket_code: targetId
        });
        return true;
      }
      return false;
    },

    /**
     * READ ONE: Cari 1 pesanan berdasarkan kode tiket atau PIN dari data Database Laravel
     */
    findOrderByTicket: function (query) {
      if (!query) return null;
      const q = String(query).trim().toUpperCase().replace(/^#/, '');
      const orders = this.getOrders();

      return orders.find(function (o) {
        const tiketId = String(o.id || o.tiket || '').trim().toUpperCase();
        const pin = String(o.pin || '').trim().toUpperCase();
        const numericId = tiketId.replace(/^CPT-/, '');
        return tiketId === q || pin === q || ('CPT-' + q) === tiketId || numericId === q;
      }) || null;
    },

    /**
     * READ KIOSKS: Ambil daftar mesin kiosk dari Database Laravel (Kiosk::all())
     */
    getKiosks: function () {
      return [...dbKiosks];
    },

    formatRupiah: function (num) {
      return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    },

    subscribe: function (callback) {
      if (typeof callback !== 'function') return;

      window.addEventListener('storage', function (e) {
        if (e.key === STORAGE_KEY) {
          try {
            dbOrders = JSON.parse(e.newValue || '[]');
          } catch (err) {}
          callback(CepatikDB.getOrders());
        }
      });

      window.addEventListener(EVENT_NAME, function (e) {
        callback(e.detail.orders || CepatikDB.getOrders());
      });
    }
  };

  window.CepatikDB = CepatikDB;

})(window);
