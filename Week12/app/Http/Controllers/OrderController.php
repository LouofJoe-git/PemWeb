<?php

namespace App\Http\Controllers;

use App\Models\Kiosk;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * OrderController - Modul Backend & Database (Week 10: Controller CRUD, Validation & RESTful API)
 *
 * Implementasi Pertemuan 10:
 * - Task 01: Move CRUD into Controller (index, create, store, show, edit, update, destroy)
 * - Task 02: Add Request & Validation ($request->validate / Validator dengan pesan error & HTTP 422)
 * - Task 03: Build RESTful API (GET /api/orders, POST /api/orders, GET /api/orders/{id}, PUT /api/orders/{id}, DELETE /api/orders/{id})
 */
class OrderController extends Controller
{
    /**
     * Helper URL redirect dinamis untuk mendukung `php artisan serve` maupun `start_server.bat` (/Week12/admin.php)
     */
    private function adminRedirectUrl(Request $request, string $query = ''): string
    {
        $referer = (string) $request->headers->get('referer', '');
        $base = stripos($referer, '/Week12/') !== false ? '/Week12/admin.php' : '/admin';
        return $query !== '' ? ($base . '?' . ltrim($query, '?')) : $base;
    }

    /**
     * Helper URL redirect kembali ke halaman Cetak (`cetak.php` / `/cetak`)
     */
    private function cetakRedirectUrl(Request $request): string
    {
        $referer = (string) $request->headers->get('referer', '');
        return stripos($referer, '/Week12/') !== false ? '/Week12/cetak.php#uploadGambarWeek12' : '/cetak#uploadGambarWeek12';
    }

    /**
     * Apakah request mengharapkan response JSON (RESTful API / AJAX)
     */
    private function isApiRequest(Request $request): bool
    {
        return $request->expectsJson()
            || $request->is('api/*')
            || $request->boolean('_api')
            || $request->boolean('_ajax');
    }

    /**
     * Format objek Order menjadi struktur JSON RESTful API standar Pertemuan 10
     */
    public static function toApiResource(Order $order): array
    {
        return array_merge($order->toClientArray(), [
            'id' => (int) $order->id,
            'ticket_code' => $order->ticket_code,
            'file_name' => $order->file_name,
            'image' => $order->image,
            'image_url' => $order->getImageUrl(),
            'file_size' => $order->file_size,
            'paper_type' => $order->paper_type,
            'ink_mode' => $order->ink_mode,
            'pages' => (int) $order->pages,
            'copies' => (int) ($order->copies ?: 1),
            'is_duplex' => (bool) $order->is_duplex,
            'finishing' => $order->finishing,
            'kiosk_name' => $order->kiosk_name,
            'total_price' => (int) $order->calculateTotal(),
            'formatted_total' => $order->getFormattedTotal(),
            'pin' => $order->pin,
            'status' => $order->status,
            'notes' => $order->notes,
            'display_time' => $order->getTimestamp(),
        ]);
    }

    /**
     * 1. READ (GET /orders, GET /admin, atau GET /api/orders)
     * Mengambil seluruh data pesanan dari database melalui Eloquent ORM.
     */
    public function index(Request $request)
    {
        HomeController::ensureDatabaseReady();

        $orders = Order::orderBy('id', 'desc')->get();

        // Jika dipanggil melalui endpoint RESTful API (GET /api/orders)
        if ($this->isApiRequest($request)) {
            return response()->json([
                'message' => 'Berhasil mengambil semua data pesanan.',
                'data' => $orders->map(fn(Order $o) => self::toApiResource($o))->values()->all(),
                'orders' => $orders->map(fn(Order $o) => $o->toClientArray())->values()->all(),
            ], 200);
        }

        $kiosks = Kiosk::orderBy('id', 'asc')->get();

        $editingOrder = null;
        if ($request->filled('edit_id')) {
            $editingOrder = Order::find((int) $request->query('edit_id'));
        }

        $totalOrdersCount = $orders->count();
        $totalRevenue = $orders->sum(fn($o) => $o->calculateTotal());
        $pendingOrdersCount = $orders->filter(fn($o) => in_array($o->status, ['Menunggu Cetak', 'Sedang Diproses'], true))->count();
        $completedOrdersCount = $orders->filter(fn($o) => in_array($o->status, ['Siap Diambil', 'Siap di Loker', 'Selesai'], true))->count();
        $onlineKiosksCount = $kiosks->filter(fn($k) => $k->isOnline())->count();
        $clientOrders = $orders->map(fn($o) => $o->toClientArray())->values()->all();

        return view('admin.index', compact(
            'kiosks',
            'orders',
            'editingOrder',
            'totalOrdersCount',
            'totalRevenue',
            'pendingOrdersCount',
            'completedOrdersCount',
            'onlineKiosksCount',
            'clientOrders'
        ));
    }

    /**
     * 2. FORM CREATE (GET /orders/create)
     * Menampilkan halaman form tambah pesanan baru.
     */
    public function create(Request $request)
    {
        return $this->index($request);
    }

    /**
     * Normalisasi input dari berbagai sumber (Form Blade CRUD, RESTful API JSON, maupun Wizard Cetak)
     */
    private function normalizeInput(Request $request, ?Order $existing = null): array
    {
        $fileInput = $request->input('file');
        if (is_array($fileInput)) {
            $fileName = (string) ($fileInput['nama'] ?? '');
            $fileSize = (string) ($fileInput['ukuran'] ?? '1.4 MB');
            $pages = $fileInput['halaman'] ?? $request->input('pages', 12);
        } else {
            $fileName = (string) $request->input('file_name', $request->input('nama', $fileInput ?? ($existing ? $existing->file_name : '')));
            $fileSize = (string) $request->input('file_size', $existing ? $existing->file_size : '1.4 MB');
            $pages = $request->input('pages', $request->input('halaman', $existing ? $existing->pages : 15));
        }

        // Jika request hanya mengubah status dari dropdown tabel cepat
        if ($existing && $request->has('status') && !$request->has('file_name') && !$request->has('nama')) {
            $fileName = $existing->file_name;
        }

        $paperRaw = (string) $request->input('paper_type', $request->input('kertas', $existing ? $existing->paper_type : 'a4_75'));
        if (stripos($paperRaw, '80') !== false && stripos($paperRaw, 'F4') === false) {
            $paperType = 'a4_80';
        } elseif (stripos($paperRaw, 'F4') !== false || stripos($paperRaw, 'f4_80') !== false) {
            $paperType = 'f4_80';
        } elseif (in_array($paperRaw, ['a4_75', 'a4_80', 'f4_80'], true)) {
            $paperType = $paperRaw;
        } else {
            $paperType = $paperRaw !== '' ? $paperRaw : 'a4_75';
        }

        $inkRaw = (string) $request->input('ink_mode', $request->input('tinta', $existing ? $existing->ink_mode : 'bw'));
        if (stripos($inkRaw, 'Full') !== false || $inkRaw === 'color_full') {
            $inkMode = 'color_full';
        } elseif (stripos($inkRaw, 'Warna') !== false || $inkRaw === 'color_std') {
            $inkMode = 'color_std';
        } elseif ($inkRaw === 'bw' || stripos($inkRaw, 'Hitam') !== false) {
            $inkMode = 'bw';
        } else {
            $inkMode = $inkRaw !== '' ? $inkRaw : 'bw';
        }

        $finishingRaw = (string) $request->input('finishing', $request->input('jilid', $existing ? $existing->finishing : 'none'));
        if (stripos($finishingRaw, 'Lakban') !== false || stripos($finishingRaw, 'Spiral') !== false || $finishingRaw === 'lakban') {
            $finishing = 'lakban';
        } elseif (stripos($finishingRaw, 'Steples') !== false || $finishingRaw === 'steples') {
            $finishing = 'steples';
        } else {
            $finishing = 'none';
        }

        $copies = $request->input('copies', $request->input('rangkap', $existing ? ($existing->copies ?: 1) : 1));
        $isDuplex = $request->has('is_duplex') || $request->has('duplex')
            ? filter_var($request->input('is_duplex', $request->input('duplex', false)), FILTER_VALIDATE_BOOLEAN)
            : ($existing ? (bool) $existing->is_duplex : false);

        $kioskName = (string) $request->input('kiosk_name', $request->input('kiosk', $existing ? $existing->kiosk_name : 'Kiosk Perpustakaan Pusat UMM (Lt. 1)'));
        $status = (string) $request->input('status', $existing ? $existing->status : 'Menunggu Cetak');
        $notes = (string) $request->input('notes', $request->input('deskripsi', $existing ? ($existing->notes ?? '') : ''));

        return [
            'file_name' => trim($fileName),
            'file_size' => trim($fileSize) ?: '1.4 MB',
            'paper_type' => trim($paperType),
            'ink_mode' => trim($inkMode),
            'pages' => $pages,
            'copies' => $copies,
            'is_duplex' => $isDuplex,
            'finishing' => $finishing,
            'kiosk_name' => trim($kioskName),
            'status' => trim($status) ?: 'Menunggu Cetak',
            'notes' => trim($notes),
        ];
    }

    private function validateOrderData(array $normalized, Request $request, bool $requireImage = false, bool $allowPrintableDocs = false)
    {
        $dataToValidate = $normalized;
        if ($request->hasFile('image')) {
            $dataToValidate['image'] = $request->file('image');
        } elseif ($requireImage || $allowPrintableDocs) {
            $dataToValidate['image'] = $request->input('image');
        }

        if ($allowPrintableDocs) {
            $imageRule = 'required|file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,ppt,pptx|max:2048';
        } elseif ($requireImage) {
            $imageRule = 'required|image|mimes:jpg,jpeg,png,webp|max:2048';
        } else {
            $imageRule = 'nullable|file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,ppt,pptx|max:2048';
        }

        return Validator::make($dataToValidate, [
            'file_name' => 'required|string|max:100',
            'pages' => 'required|integer|min:1|max:2000',
            'copies' => 'required|integer|min:1|max:500',
            'paper_type' => 'required|string|max:50',
            'ink_mode' => 'required|string|max:50',
            'kiosk_name' => 'required|string|max:100',
            'notes' => 'nullable|string|max:500',
            'image' => $imageRule,
        ], [
            'file_name.required' => 'Nama berkas dokumen wajib diisi.',
            'file_name.max' => 'Nama berkas maksimal 100 karakter.',
            'pages.required' => 'Jumlah halaman wajib diisi.',
            'pages.integer' => 'Jumlah halaman harus berupa angka.',
            'pages.min' => 'Jumlah halaman minimal 1 halaman.',
            'pages.max' => 'Jumlah halaman maksimal 2000 halaman.',
            'copies.required' => 'Jumlah rangkap wajib diisi.',
            'copies.min' => 'Jumlah rangkap minimal 1 rangkap.',
            'paper_type.required' => 'Jenis kertas wajib dipilih.',
            'ink_mode.required' => 'Mode tinta wajib dipilih.',
            'kiosk_name.required' => 'Lokasi mesin kiosk wajib dipilih.',
            'kiosk_name.max' => 'Nama lokasi kiosk maksimal 100 karakter.',
            'image.required' => $allowPrintableDocs ? 'File cetak (foto/dokumen) wajib diunggah terlebih dahulu.' : 'File gambar wajib diunggah terlebih dahulu.',
            'image.file' => 'Berkas yang diunggah tidak valid.',
            'image.image' => 'File yang diunggah harus berupa gambar (bukan PDF, DOCX, atau teks).',
            'image.mimes' => $allowPrintableDocs ? 'Format berkas harus foto (JPG/PNG/WEBP) atau dokumen cetak (PDF/DOCX/PPTX).' : 'Format gambar yang didukung hanya JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran file tidak boleh lebih besar dari 2048 KB (2 MB).',
        ]);
    }

    /**
     * 3. CREATE / STORE (POST /cetak, POST /orders, POST /admin/orders, atau POST /api/orders)
     * Memvalidasi input + upload foto/dokumen cetak (Week 12) dan menyimpan ke storage + database melalui Eloquent ORM.
     */
    public function store(Request $request)
    {
        HomeController::ensureDatabaseReady();

        $allowPrintableDocs = $request->input('upload_scope') === 'printable';
        $isCetakUploadForm = !$allowPrintableDocs && ($request->boolean('require_image') || $request->is('cetak') || $request->is('cetak.php'));
        $normalized = $this->normalizeInput($request, null);

        // Jika nama berkas dikosongkan tapi file diupload, gunakan nama asli file
        if ($normalized['file_name'] === '' && $request->hasFile('image') && $request->file('image')->isValid()) {
            $normalized['file_name'] = substr((string) $request->file('image')->getClientOriginalName(), 0, 100);
        }

        $validator = $this->validateOrderData($normalized, $request, $isCetakUploadForm, $allowPrintableDocs);

        if ($validator->fails()) {
            if ($this->isApiRequest($request)) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $redirectTarget = $isCetakUploadForm ? $this->cetakRedirectUrl($request) : $this->adminRedirectUrl($request);
            return redirect($redirectTarget)
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Validasi gagal: ' . $validator->errors()->first());
        }

        // Simpan file gambar fisik ke `storage/app/public/orders` jika ada
        $imagePath = null;
        $computedFileSize = $normalized['file_size'];
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $uploadedFile = $request->file('image');
            $imagePath = $uploadedFile->store('orders', 'public');
            $bytes = (int) $uploadedFile->getSize();
            $computedFileSize = $bytes >= 1048576
                ? number_format($bytes / 1048576, 2) . ' MB'
                : max(1, (int) round($bytes / 1024)) . ' KB';
        }

        $rawDigits = (string) random_int(1000, 9999);
        $ticketCode = strtoupper(trim((string) $request->input('ticket_code', $request->input('id', 'CPT-' . $rawDigits))));
        $pin = trim((string) $request->input('pin', preg_replace('/^CPT-/', '', $ticketCode)));

        $pages = (int) $normalized['pages'];
        $copies = (int) $normalized['copies'];
        $calculatedTotal = Order::calculatePrice(
            $normalized['paper_type'],
            $normalized['ink_mode'],
            $pages,
            $copies,
            $normalized['is_duplex'],
            $normalized['finishing']
        );
        $totalPrice = (int) $request->input('total_price', $request->input('total', $calculatedTotal));
        if ($totalPrice <= 0) {
            $totalPrice = $calculatedTotal;
        }

        // ELOQUENT ORM CREATE (termasuk kolom `image` path storage)
        $order = Order::updateOrCreate(
            ['ticket_code' => $ticketCode],
            [
                'file_name' => $normalized['file_name'],
                'image' => $imagePath,
                'file_size' => $computedFileSize,
                'paper_type' => $normalized['paper_type'],
                'ink_mode' => $normalized['ink_mode'],
                'pages' => $pages,
                'copies' => $copies,
                'is_duplex' => $normalized['is_duplex'],
                'finishing' => $normalized['finishing'],
                'kiosk_name' => $normalized['kiosk_name'],
                'total_price' => $totalPrice,
                'pin' => $pin,
                'status' => $normalized['status'],
                'notes' => $normalized['notes'],
                'is_purged' => $normalized['status'] === 'Selesai',
                'display_time' => (string) $request->input('waktu', date('H:i') . ' WIB'),
            ]
        );

        if ($this->isApiRequest($request)) {
            return response()->json([
                'message' => 'Berhasil',
                'data' => self::toApiResource($order),
                'order' => $order->toClientArray(),
            ], 201);
        }

        $redirectTarget = $isCetakUploadForm ? $this->cetakRedirectUrl($request) : $this->adminRedirectUrl($request);
        $extraImgInfo = $imagePath ? " & gambar tersimpan di storage ({$imagePath})" : '';
        return redirect($redirectTarget)
            ->with('success', "Pesanan baru [{$order->ticket_code}] untuk '{$order->file_name}' berhasil disimpan ke database{$extraImgInfo}!");
    }

    /**
     * 4. SHOW DETAIL (GET /api/orders/{id} atau GET /orders/{id})
     * Mengambil detail 1 pesanan berdasarkan ID database atau Kode Tiket.
     */
    public function show(Request $request, $idOrTicket)
    {
        HomeController::ensureDatabaseReady();

        $order = is_numeric($idOrTicket)
            ? Order::find((int) $idOrTicket)
            : Order::where('ticket_code', strtoupper((string) $idOrTicket))->first();

        if (!$order) {
            return response()->json([
                'message' => 'Data pesanan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Berhasil',
            'data' => self::toApiResource($order),
        ], 200);
    }

    /**
     * 5. FORM EDIT (GET /orders/{id}/edit)
     * Menampilkan halaman form edit untuk pesanan tertentu.
     */
    public function edit(Request $request, $id)
    {
        $request->merge(['edit_id' => $id]);
        return $this->index($request);
    }

    /**
     * 6. UPDATE (PUT/PATCH /api/orders/{id} atau POST /admin/orders/{id}/update)
     * Memvalidasi input (Task 02) dan memperbarui data pesanan di database.
     */
    public function update(Request $request, $idOrTicket)
    {
        HomeController::ensureDatabaseReady();

        $order = is_numeric($idOrTicket)
            ? Order::find((int) $idOrTicket)
            : Order::where('ticket_code', strtoupper((string) $idOrTicket))->first();

        if (!$order) {
            if ($this->isApiRequest($request)) {
                return response()->json([
                    'message' => 'Pesanan tidak ditemukan di database.',
                ], 404);
            }
            return redirect($this->adminRedirectUrl($request))->with('error', 'Pesanan tidak ditemukan di database.');
        }

        $normalized = $this->normalizeInput($request, $order);
        $validator = $this->validateOrderData($normalized, $request, false);

        if ($validator->fails()) {
            if ($this->isApiRequest($request)) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect($this->adminRedirectUrl($request, 'edit_id=' . $order->id))
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Validasi update gagal: ' . $validator->errors()->first());
        }

        $imagePath = $order->image;
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $imagePath = $request->file('image')->store('orders', 'public');
        }

        $pages = (int) $normalized['pages'];
        $copies = (int) $normalized['copies'];
        $totalPrice = Order::calculatePrice(
            $normalized['paper_type'],
            $normalized['ink_mode'],
            $pages,
            $copies,
            $normalized['is_duplex'],
            $normalized['finishing']
        );

        $order->update([
            'file_name' => $normalized['file_name'],
            'image' => $imagePath,
            'paper_type' => $normalized['paper_type'],
            'ink_mode' => $normalized['ink_mode'],
            'pages' => $pages,
            'copies' => $copies,
            'is_duplex' => $normalized['is_duplex'],
            'finishing' => $normalized['finishing'],
            'kiosk_name' => $normalized['kiosk_name'],
            'total_price' => $totalPrice,
            'status' => $normalized['status'],
            'notes' => $normalized['notes'],
            'is_purged' => $normalized['status'] === 'Selesai' ? true : (bool) $order->is_purged,
        ]);

        if ($this->isApiRequest($request)) {
            return response()->json([
                'message' => 'Berhasil',
                'data' => self::toApiResource($order->fresh()),
                'order' => $order->fresh()->toClientArray(),
            ], 200);
        }

        return redirect($this->adminRedirectUrl($request))
            ->with('success', "Data pesanan [{$order->ticket_code}] berhasil divalidasi dan diperbarui di database!");
    }

    /**
     * 7. DESTROY / DELETE (DELETE /api/orders/{id} atau POST /admin/orders/{id}/delete)
     * Menghapus data pesanan dari database melalui Eloquent ORM.
     */
    public function destroy(Request $request, $idOrTicket)
    {
        HomeController::ensureDatabaseReady();

        $order = is_numeric($idOrTicket)
            ? Order::find((int) $idOrTicket)
            : Order::where('ticket_code', strtoupper((string) $idOrTicket))->first();

        if (!$order) {
            if ($this->isApiRequest($request)) {
                return response()->json([
                    'message' => 'Pesanan tidak ditemukan.',
                ], 404);
            }
            return redirect($this->adminRedirectUrl($request))->with('error', 'Pesanan tidak ditemukan.');
        }

        $ticketCode = $order->ticket_code;
        $order->delete();

        if ($this->isApiRequest($request)) {
            return response()->json([
                'success' => true,
                'message' => "Pesanan [{$ticketCode}] berhasil dihapus.",
            ], 200);
        }

        return redirect($this->adminRedirectUrl($request))
            ->with('success', "Pesanan [{$ticketCode}] berhasil dihapus permanen dari database!");
    }
}
