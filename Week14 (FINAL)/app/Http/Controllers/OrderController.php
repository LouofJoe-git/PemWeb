<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RoleMiddleware;
use App\Models\Kiosk;
use App\Models\Order;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    private function adminRedirectUrl(Request $request, string $query = ''): string
    {
        $referer = (string) $request->headers->get('referer', '');
        if (stripos($referer, 'Week14%20(FINAL)') !== false || stripos($referer, 'Week14 (FINAL)') !== false) {
            $base = '/Week14%20(FINAL)/admin.php';
        } elseif (stripos($referer, '/Week14/') !== false) {
            $base = '/Week14/admin.php';
        } else {
            $base = '/admin';
        }
        return $query !== '' ? ($base . '?' . ltrim($query, '?')) : $base;
    }

    private function cetakRedirectUrl(Request $request): string
    {
        $referer = (string) $request->headers->get('referer', '');
        if (stripos($referer, 'Week14%20(FINAL)') !== false || stripos($referer, 'Week14 (FINAL)') !== false) {
            return '/Week14%20(FINAL)/cetak.php';
        }
        return stripos($referer, '/Week14/') !== false ? '/Week14/cetak.php' : '/cetak';
    }

    private function isApiRequest(Request $request): bool
    {
        return $request->expectsJson()
            || $request->is('api/*')
            || $request->boolean('_api')
            || $request->boolean('_ajax');
    }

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
            'delivery_type' => $order->delivery_type ?: 'kiosk',
            'delivery_label' => $order->getDeliveryLabel(),
            'delivery_location' => $order->delivery_location,
            'delivery_detail' => $order->delivery_detail,
            'delivery_lat' => $order->delivery_lat,
            'delivery_lng' => $order->delivery_lng,
            'recipient_name' => $order->recipient_name,
            'delivery_fee' => (int) ($order->delivery_fee ?: 0),
            'total_price' => (int) $order->calculateTotal(),
            'formatted_total' => $order->getFormattedTotal(),
            'payment_method' => $order->payment_method ?: 'qris',
            'payment_method_label' => $order->getPaymentMethodLabel(),
            'payment_status' => $order->payment_status ?: 'PAID',
            'payment_id' => $order->payment_id,
            'payment_unique' => (int) ($order->payment_unique ?: 0),
            'payment_total' => (int) ($order->payment_total ?: $order->calculateTotal()),
            'pin' => $order->pin,
            'status' => $order->status,
            'notes' => $order->notes,
            'display_time' => $order->getTimestamp(),
        ]);
    }

    public function track($ticketCode)
    {
        HomeController::ensureDatabaseReady();
        $cleanQ = strtoupper(ltrim(trim((string) $ticketCode), '#'));

        $order = Order::where('ticket_code', $cleanQ)
            ->orWhere('ticket_code', 'CPT-' . $cleanQ)
            ->orWhere('pin', $cleanQ)
            ->first();

        if (!$order) {
            return response()->json([
                'ok' => false,
                'message' => 'Kode tiket tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => self::toApiResource($order),
        ], 200);
    }

    private function getOperatorKioskSlug(Request $request): ?string
    {
        $user = $request->attributes->get('jwt_user');
        if (!$user) {
            return null;
        }
        if (RoleMiddleware::normalizeRole($user->role ?? '') === 'super_admin') {
            return null;
        }
        $slug = trim((string) ($user->kiosk_slug ?? ''));
        return ($slug !== '' && $slug !== 'all') ? $slug : null;
    }

    private function orderMatchesOperatorSlug(Order $order, string $slug): bool
    {
        if (($order->delivery_type ?? 'kiosk') === 'campus') {
            return true;
        }
        $kiosk = Kiosk::where('slug', $slug)->first();
        if ($kiosk && stripos((string) $order->kiosk_name, (string) $kiosk->name) !== false) {
            return true;
        }
        $keywords = [
            'umm_perpus' => ['perpustakaan', 'perpus'],
            'umm_gkb1' => ['gkb 1', 'gkb1'],
            'umm_gkb2' => ['gkb 2', 'gkb2'],
            'umm_lab_it' => ['lab informatika', 'lab komputer'],
        ];
        foreach ($keywords[$slug] ?? [$slug] as $kw) {
            if (stripos((string) $order->kiosk_name, $kw) !== false) {
                return true;
            }
        }
        return false;
    }

    public function index(Request $request)
    {
        HomeController::ensureDatabaseReady();

        $orders = Order::orderBy('id', 'desc')->get();
        $operatorSlug = $this->getOperatorKioskSlug($request);
        if ($operatorSlug !== null) {
            $orders = $orders->filter(fn(Order $o) => $this->orderMatchesOperatorSlug($o, $operatorSlug))->values();
        }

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
        $pendingOrdersCount = $orders->filter(fn($o) => in_array($o->status, ['Menunggu Pembayaran', 'Menunggu Cetak', 'Sedang Diproses', 'Sedang Diantar'], true))->count();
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

    public function create(Request $request)
    {
        return $this->index($request);
    }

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

        $deliveryTypeRaw = strtolower(trim((string) $request->input('delivery_type', $existing ? ($existing->delivery_type ?: 'kiosk') : 'kiosk')));
        $deliveryType = $deliveryTypeRaw === 'campus' ? 'campus' : 'kiosk';

        $kioskName = (string) $request->input('kiosk_name', $request->input('kiosk', $existing ? $existing->kiosk_name : 'Kiosk Perpustakaan Pusat UMM (Lt. 1)'));
        $deliveryLocation = trim((string) $request->input('delivery_location', $existing ? ($existing->delivery_location ?? '') : ''));
        $deliveryDetail = trim((string) $request->input('delivery_detail', $existing ? ($existing->delivery_detail ?? '') : ''));
        $recipientName = trim((string) $request->input('recipient_name', $existing ? ($existing->recipient_name ?? '') : ''));
        $deliveryLat = $request->input('delivery_lat', $existing ? $existing->delivery_lat : null);
        $deliveryLng = $request->input('delivery_lng', $existing ? $existing->delivery_lng : null);

        if ($deliveryType === 'campus' && $deliveryLocation !== '') {
            $kioskName = 'Antar Kampus: ' . $deliveryLocation;
        }

        $paymentMethod = strtolower(trim((string) $request->input('payment_method', $existing ? ($existing->payment_method ?: 'qris') : 'qris')));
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
            'delivery_type' => $deliveryType,
            'delivery_location' => $deliveryLocation !== '' ? $deliveryLocation : null,
            'delivery_detail' => $deliveryDetail !== '' ? $deliveryDetail : null,
            'delivery_lat' => is_numeric($deliveryLat) ? (float) $deliveryLat : null,
            'delivery_lng' => is_numeric($deliveryLng) ? (float) $deliveryLng : null,
            'recipient_name' => $recipientName !== '' ? $recipientName : null,
            'delivery_fee' => $deliveryType === 'campus' ? Order::CAMPUS_DELIVERY_FEE : 0,
            'payment_method' => $paymentMethod ?: 'qris',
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

        $rules = [
            'file_name' => 'required|string|max:100',
            'pages' => 'required|integer|min:1|max:2000',
            'copies' => 'required|integer|min:1|max:500',
            'paper_type' => 'required|string|max:50',
            'ink_mode' => 'required|string|max:50',
            'kiosk_name' => 'required|string|max:150',
            'delivery_type' => 'in:kiosk,campus',
            'notes' => 'nullable|string|max:500',
            'image' => $imageRule,
        ];

        if (($normalized['delivery_type'] ?? 'kiosk') === 'campus' && $request->boolean('init_payment')) {
            $rules['delivery_location'] = 'required|string|max:120';
            $rules['delivery_detail'] = 'required|string|max:180';
            $rules['recipient_name'] = 'required|string|max:80';
        }

        return Validator::make($dataToValidate, $rules, [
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
            'kiosk_name.required' => 'Lokasi pengambilan wajib dipilih.',
            'delivery_location.required' => 'Titik gedung kampus wajib dipilih untuk pengantaran.',
            'delivery_detail.required' => 'Detail lantai atau ruangan wajib diisi.',
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'image.required' => $allowPrintableDocs ? 'File cetak wajib diunggah terlebih dahulu.' : 'File gambar wajib diunggah terlebih dahulu.',
            'image.file' => 'Berkas yang diunggah tidak valid.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => $allowPrintableDocs ? 'Format berkas harus JPG/PNG/WEBP atau PDF/DOCX/PPTX.' : 'Format gambar yang didukung hanya JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran file maksimal 2048 KB (2 MB).',
        ]);
    }

    public function store(Request $request)
    {
        HomeController::ensureDatabaseReady();

        $allowPrintableDocs = $request->input('upload_scope') === 'printable';
        $isCetakUploadForm = !$allowPrintableDocs && ($request->boolean('require_image') || $request->is('cetak') || $request->is('cetak.php'));
        $normalized = $this->normalizeInput($request, null);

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
            $normalized['finishing'],
            $normalized['delivery_type']
        );

        $initPayment = $request->boolean('init_payment');
        $initialStatus = $initPayment ? 'Menunggu Pembayaran' : $normalized['status'];
        $initialPaymentStatus = $initPayment ? 'PENDING' : 'PAID';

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
                'delivery_type' => $normalized['delivery_type'],
                'delivery_location' => $normalized['delivery_location'],
                'delivery_detail' => $normalized['delivery_detail'],
                'delivery_lat' => $normalized['delivery_lat'],
                'delivery_lng' => $normalized['delivery_lng'],
                'recipient_name' => $normalized['recipient_name'],
                'delivery_fee' => $normalized['delivery_fee'],
                'total_price' => $calculatedTotal,
                'payment_method' => $normalized['payment_method'],
                'payment_status' => $initialPaymentStatus,
                'payment_total' => $calculatedTotal,
                'pin' => $pin,
                'status' => $initialStatus,
                'notes' => $normalized['notes'],
                'is_purged' => $initialStatus === 'Selesai',
                'display_time' => (string) $request->input('waktu', date('H:i') . ' WIB'),
            ]
        );

        $paymentPayload = null;
        if ($initPayment) {
            $gateway = app(PaymentGatewayService::class);
            $customerName = $normalized['recipient_name'] ?: 'Mahasiswa UMM';
            $invoice = $gateway->createTransaction($calculatedTotal, $order->ticket_code, $normalized['payment_method'], $customerName);

            if (empty($invoice['ok'])) {
                return response()->json([
                    'ok' => false,
                    'message' => $invoice['error'] ?? 'Gagal membuat tagihan pembayaran.',
                    'data' => self::toApiResource($order),
                ], (int) ($invoice['status_code'] ?? 502));
            }

            $order->update([
                'payment_method' => $invoice['method'] ?? $normalized['payment_method'],
                'payment_mode' => $invoice['mode'] ?? 'bara',
                'payment_status' => $invoice['status'] ?? 'PENDING',
                'payment_id' => $invoice['id'] ?? null,
                'payment_unique' => (int) ($invoice['unique'] ?? 0),
                'payment_total' => (int) ($invoice['total'] ?? $calculatedTotal),
                'payment_qr_string' => $invoice['qr_string'] ?? null,
                'payment_expired_at' => $invoice['expired_at'] ?? null,
                'payment_paid_at' => $invoice['paid_at'] ?? null,
            ]);
            $order = $order->fresh();

            $dest = $gateway->resolveDestinationAccount((string) $order->payment_method);
            $paymentPayload = [
                'payment_id' => $order->payment_id,
                'ticket_code' => $order->ticket_code,
                'method' => $order->payment_method,
                'method_label' => $order->getPaymentMethodLabel(),
                'amount' => $calculatedTotal,
                'unique' => (int) $order->payment_unique,
                'total' => (int) $order->payment_total,
                'status' => $order->payment_status,
                'qr_string' => strtolower((string) $order->payment_method) === 'qris' ? $order->payment_qr_string : null,
                'account_number' => $invoice['account_number'] ?? $dest['number'],
                'account_name' => $invoice['account_name'] ?? $dest['name'],
                'expired_at' => $order->payment_expired_at,
                'simulated' => !empty($invoice['simulated']),
            ];
        }

        if ($this->isApiRequest($request)) {
            return response()->json([
                'ok' => true,
                'message' => 'Berhasil',
                'data' => self::toApiResource($order),
                'order' => $order->toClientArray(),
                'payment' => $paymentPayload,
            ], 201);
        }

        $redirectTarget = $isCetakUploadForm ? $this->cetakRedirectUrl($request) : $this->adminRedirectUrl($request);
        return redirect($redirectTarget)
            ->with('success', "Pesanan baru [{$order->ticket_code}] untuk '{$order->file_name}' berhasil disimpan.");
    }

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

        $operatorSlug = $this->getOperatorKioskSlug($request);
        if ($operatorSlug !== null && !$this->orderMatchesOperatorSlug($order, $operatorSlug)) {
            return response()->json([
                'ok' => false,
                'message' => 'Akses ditolak. Pesanan ini berada di lokasi kiosk lain.',
            ], 403);
        }

        return response()->json([
            'message' => 'Berhasil',
            'data' => self::toApiResource($order),
        ], 200);
    }

    public function edit(Request $request, $id)
    {
        $request->merge(['edit_id' => $id]);
        return $this->index($request);
    }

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

        $operatorSlug = $this->getOperatorKioskSlug($request);
        if ($operatorSlug !== null && !$this->orderMatchesOperatorSlug($order, $operatorSlug)) {
            return response()->json([
                'ok' => false,
                'message' => 'Akses ditolak. Operator hanya dapat mengubah pesanan di lokasi kiosk penugasannya.',
            ], 403);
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
            $normalized['finishing'],
            $normalized['delivery_type']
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
            'delivery_type' => $normalized['delivery_type'],
            'delivery_location' => $normalized['delivery_location'],
            'delivery_detail' => $normalized['delivery_detail'],
            'delivery_lat' => $normalized['delivery_lat'],
            'delivery_lng' => $normalized['delivery_lng'],
            'recipient_name' => $normalized['recipient_name'],
            'delivery_fee' => $normalized['delivery_fee'],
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
            ->with('success', "Perubahan pesanan [{$order->ticket_code}] berhasil disimpan.");
    }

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
            ->with('success', "Pesanan [{$ticketCode}] berhasil dihapus.");
    }
}
