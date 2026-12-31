<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    public function userMessages(Request $request)
    {
        HomeController::ensureDatabaseReady();
        $sessionId = trim((string) $request->query('session_id', ''));
        if ($sessionId === '') {
            return response()->json(['ok' => true, 'data' => []], 200);
        }

        $messages = ChatMessage::where('session_id', $sessionId)
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn(ChatMessage $m) => [
                'id' => $m->id,
                'session_id' => $m->session_id,
                'sender_name' => $m->sender_name,
                'ticket_code' => $m->ticket_code,
                'sender_role' => $m->sender_role,
                'message' => $m->message,
                'time' => $m->created_at ? $m->created_at->format('H:i') : date('H:i'),
                'date' => $m->created_at ? $m->created_at->format('d M') : date('d M'),
            ])
            ->values();

        return response()->json(['ok' => true, 'data' => $messages], 200);
    }

    public function userSend(Request $request)
    {
        HomeController::ensureDatabaseReady();

        $validator = Validator::make($request->all(), [
            'session_id' => 'required|string|max:64',
            'sender_name' => 'nullable|string|max:80',
            'ticket_code' => 'nullable|string|max:32',
            'message' => 'required|string|max:1000',
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $msg = ChatMessage::create([
            'session_id' => trim((string) $request->input('session_id')),
            'sender_name' => trim((string) $request->input('sender_name', '')) ?: 'Mahasiswa',
            'ticket_code' => strtoupper(trim((string) $request->input('ticket_code', ''))) ?: null,
            'sender_role' => 'user',
            'message' => trim((string) $request->input('message')),
            'is_read' => false,
        ]);

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $msg->id,
                'session_id' => $msg->session_id,
                'sender_name' => $msg->sender_name,
                'ticket_code' => $msg->ticket_code,
                'sender_role' => $msg->sender_role,
                'message' => $msg->message,
                'time' => $msg->created_at ? $msg->created_at->format('H:i') : date('H:i'),
                'date' => $msg->created_at ? $msg->created_at->format('d M') : date('d M'),
            ],
        ], 201);
    }

    public function adminThreads()
    {
        HomeController::ensureDatabaseReady();

        $all = ChatMessage::orderBy('id', 'desc')->get();
        $grouped = [];

        foreach ($all as $m) {
            $sid = $m->session_id;
            if (!isset($grouped[$sid])) {
                $grouped[$sid] = [
                    'session_id' => $sid,
                    'sender_name' => $m->sender_role === 'user' ? $m->sender_name : 'Mahasiswa',
                    'ticket_code' => $m->ticket_code,
                    'last_message' => $m->message,
                    'last_role' => $m->sender_role,
                    'last_time' => $m->created_at ? $m->created_at->format('H:i') : date('H:i'),
                    'last_date' => $m->created_at ? $m->created_at->format('d M') : date('d M'),
                    'unread_count' => 0,
                ];
            } else {
                if ($grouped[$sid]['sender_name'] === 'Mahasiswa' && $m->sender_role === 'user' && $m->sender_name !== '') {
                    $grouped[$sid]['sender_name'] = $m->sender_name;
                }
                if (empty($grouped[$sid]['ticket_code']) && !empty($m->ticket_code)) {
                    $grouped[$sid]['ticket_code'] = $m->ticket_code;
                }
            }

            if ($m->sender_role === 'user' && !$m->is_read) {
                $grouped[$sid]['unread_count']++;
            }
        }

        $threads = array_values($grouped);
        $totalUnread = array_sum(array_column($threads, 'unread_count'));

        return response()->json([
            'ok' => true,
            'total_unread' => $totalUnread,
            'data' => $threads,
        ], 200);
    }

    public function adminThreadMessages($sessionId)
    {
        HomeController::ensureDatabaseReady();

        ChatMessage::where('session_id', $sessionId)
            ->where('sender_role', 'user')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = ChatMessage::where('session_id', $sessionId)
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn(ChatMessage $m) => [
                'id' => $m->id,
                'session_id' => $m->session_id,
                'sender_name' => $m->sender_name,
                'ticket_code' => $m->ticket_code,
                'sender_role' => $m->sender_role,
                'message' => $m->message,
                'time' => $m->created_at ? $m->created_at->format('H:i') : date('H:i'),
                'date' => $m->created_at ? $m->created_at->format('d M') : date('d M'),
            ])
            ->values();

        return response()->json(['ok' => true, 'data' => $messages], 200);
    }

    public function adminReply(Request $request, $sessionId)
    {
        HomeController::ensureDatabaseReady();

        $validator = Validator::make($request->all(), [
            'message' => 'required|string|max:1000',
        ], [
            'message.required' => 'Balasan tidak boleh kosong.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $jwtUser = $request->attributes->get('jwt_user');
        $adminName = ($jwtUser && !empty($jwtUser->name)) ? $jwtUser->name : 'Operator Cepatik';

        $lastUserMsg = ChatMessage::where('session_id', $sessionId)
            ->where('sender_role', 'user')
            ->orderBy('id', 'desc')
            ->first();

        $msg = ChatMessage::create([
            'session_id' => (string) $sessionId,
            'sender_name' => $adminName,
            'ticket_code' => $lastUserMsg ? $lastUserMsg->ticket_code : null,
            'sender_role' => 'admin',
            'message' => trim((string) $request->input('message')),
            'is_read' => true,
        ]);

        ChatMessage::where('session_id', $sessionId)
            ->where('sender_role', 'user')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $msg->id,
                'session_id' => $msg->session_id,
                'sender_name' => $msg->sender_name,
                'ticket_code' => $msg->ticket_code,
                'sender_role' => $msg->sender_role,
                'message' => $msg->message,
                'time' => $msg->created_at ? $msg->created_at->format('H:i') : date('H:i'),
                'date' => $msg->created_at ? $msg->created_at->format('d M') : date('d M'),
            ],
        ], 201);
    }
}
