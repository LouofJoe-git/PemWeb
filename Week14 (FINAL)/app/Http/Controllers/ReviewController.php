<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    public function index()
    {
        HomeController::ensureDatabaseReady();
        $reviews = Review::orderBy('id', 'desc')->get();
        $count = $reviews->count();
        $average = $count > 0 ? round((float) $reviews->avg('rating'), 1) : 0.0;

        return response()->json([
            'ok' => true,
            'average' => $average,
            'count' => $count,
            'data' => $reviews->map(fn(Review $r) => $r->toApiArray())->values()->all(),
        ], 200);
    }

    public function store(Request $request)
    {
        HomeController::ensureDatabaseReady();

        $validator = Validator::make($request->all(), [
            'reviewer_name' => 'required|string|max:80',
            'faculty' => 'nullable|string|max:100',
            'ticket_code' => 'nullable|string|max:32',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:5|max:500',
        ], [
            'reviewer_name.required' => 'Nama wajib diisi.',
            'rating.required' => 'Pilih rating 1 sampai 5 bintang.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'comment.required' => 'Ulasan wajib diisi.',
            'comment.min' => 'Ulasan minimal 5 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $ticketInput = strtoupper(ltrim(trim((string) $request->input('ticket_code', '')), '#'));
        $ticketCode = null;
        $isVerified = false;
        $orderSummary = 'Layanan Cetak Cepatik';

        if ($ticketInput !== '') {
            $order = Order::where('ticket_code', $ticketInput)
                ->orWhere('ticket_code', 'CPT-' . $ticketInput)
                ->first();

            if ($order) {
                $existing = Review::where('ticket_code', $order->ticket_code)->first();
                if ($existing) {
                    return response()->json([
                        'ok' => false,
                        'message' => "Tiket {$order->ticket_code} sudah pernah memberikan ulasan.",
                    ], 422);
                }

                $ticketCode = $order->ticket_code;
                $isVerified = true;
                $loc = $order->delivery_type === 'campus'
                    ? ('Antar ' . ($order->delivery_location ?: 'Kampus'))
                    : ($order->kiosk_name ?: 'Kiosk UMM');
                $orderSummary = "{$order->pages} hlm · {$order->getPaperLabel()} · {$loc}";
            } else {
                $ticketCode = $ticketInput;
            }
        }

        $review = Review::create([
            'ticket_code' => $ticketCode,
            'reviewer_name' => trim((string) $request->input('reviewer_name')),
            'faculty' => trim((string) $request->input('faculty', '')) ?: 'Mahasiswa UMM',
            'rating' => (int) $request->input('rating'),
            'comment' => trim((string) $request->input('comment')),
            'order_summary' => $orderSummary,
            'is_verified' => $isVerified,
        ]);

        $all = Review::all();

        return response()->json([
            'ok' => true,
            'message' => 'Terima kasih, ulasanmu berhasil dikirim.',
            'average' => round((float) $all->avg('rating'), 1),
            'count' => $all->count(),
            'data' => $review->toApiArray(),
        ], 201);
    }

    public function destroy($id)
    {
        HomeController::ensureDatabaseReady();
        $review = Review::find((int) $id);
        if (!$review) {
            return response()->json(['ok' => false, 'message' => 'Ulasan tidak ditemukan.'], 404);
        }
        $review->delete();
        return response()->json(['ok' => true, 'message' => 'Ulasan berhasil dihapus.'], 200);
    }
}
