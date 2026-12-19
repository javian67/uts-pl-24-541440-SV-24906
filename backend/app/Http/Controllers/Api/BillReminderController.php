<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class BillReminderController extends Controller
{
    /**
     * List all reminders for a bill belonging to the authenticated user.
     */
    public function index(Request $request, string|int $billId): JsonResponse
    {
        $bill = $request->user()->bills()->find($billId);

        if (!$bill) {
            return response()->json([
                'message' => 'Tagihan tidak ditemukan',
            ], 404);
        }

        $reminders = $bill->reminders()
            ->orderByDesc('remind_days_before')
            ->get();

        return response()->json([
            'message' => 'Daftar pengingat berhasil diambil',
            'data' => $reminders,
        ], 200);
    }

    /**
     * Store a new reminder for a bill, enforcing business rules.
     */
    public function store(Request $request, string|int $billId): JsonResponse
    {
        $bill = $request->user()->bills()->find($billId);

        if (!$bill) {
            return response()->json([
                'message' => 'Tagihan tidak ditemukan',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'remind_days_before' => 'required|integer|min:1|max:30',
            'note' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            Log::warning('Validasi pengingat tagihan gagal', [
                'user' => $request->user()->id,
                'aksi' => 'tambah_pengingat',
                'sebab' => 'Input tidak valid: ' . implode(', ', array_keys($validator->errors()->toArray())),
            ]);

            return response()->json([
                'message' => 'Data pengingat tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($bill->status === 'Sudah Dibayar') {
            return $this->rejectRule(
                $request->user()->id,
                'Tagihan yang sudah lunas tidak dapat dipasangi pengingat.',
                'status',
                'Tagihan sudah berstatus Sudah Dibayar'
            );
        }

        if ($bill->reminders()->count() >= 3) {
            return $this->rejectRule(
                $request->user()->id,
                'Maksimal 3 pengingat aktif per tagihan.',
                'remind_days_before',
                'Batas maksimal 3 pengingat per tagihan tercapai'
            );
        }

        $daysBefore = (int) $validator->validated()['remind_days_before'];

        if ($bill->reminders()->where('remind_days_before', $daysBefore)->exists()) {
            return $this->rejectRule(
                $request->user()->id,
                "Pengingat H-{$daysBefore} sudah terdaftar pada tagihan ini.",
                'remind_days_before',
                "Duplikasi pengingat H-{$daysBefore}"
            );
        }

        $remindDate = Carbon::parse($bill->tanggal_jatuh_tempo)->startOfDay()->subDays($daysBefore);

        if ($remindDate->lt(now()->startOfDay())) {
            return $this->rejectRule(
                $request->user()->id,
                'Tanggal pengingat tidak boleh berada di masa lalu.',
                'remind_days_before',
                'Jadwal pengingat sudah terlewat dari hari ini'
            );
        }

        try {
            $reminder = $bill->reminders()->create([
                'user_id' => $request->user()->id,
                'remind_days_before' => $daysBefore,
                'remind_date' => $remindDate->format('Y-m-d'),
                'note' => $validator->validated()['note'] ?? null,
            ]);

            Log::info('Jadwal pengingat tagihan berhasil disimpan', [
                'user' => $request->user()->id,
                'aksi' => 'tambah_pengingat',
                'sebab' => "Pengingat H-{$daysBefore} untuk tagihan ID {$bill->id} berhasil dibuat",
            ]);

            return response()->json([
                'message' => 'Pengingat berhasil ditambahkan',
                'data' => $reminder,
            ], 201);
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan jadwal pengingat ke basis data', [
                'user' => $request->user()->id,
                'aksi' => 'tambah_pengingat',
                'sebab' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan sistem saat menyimpan pengingat.',
            ], 500);
        }
    }

    /**
     * Delete a reminder belonging to the authenticated user's bill.
     */
    public function destroy(Request $request, string|int $billId, string|int $reminderId): JsonResponse
    {
        $bill = $request->user()->bills()->find($billId);

        if (!$bill) {
            return response()->json([
                'message' => 'Tagihan tidak ditemukan',
            ], 404);
        }

        $reminder = $bill->reminders()->find($reminderId);

        if (!$reminder) {
            return response()->json([
                'message' => 'Pengingat tidak ditemukan',
            ], 404);
        }

        $reminder->delete();

        Log::info('Jadwal pengingat tagihan dihapus', [
            'user' => $request->user()->id,
            'aksi' => 'hapus_pengingat',
            'sebab' => "Pengingat ID {$reminderId} pada tagihan ID {$bill->id} dihapus",
        ]);

        return response()->json([
            'message' => 'Pengingat berhasil dihapus',
        ], 200);
    }

    private function rejectRule(int $userId, string $message, string $field, string $reason): JsonResponse
    {
        Log::warning('Aturan bisnis pengingat tagihan ditolak', [
            'user' => $userId,
            'aksi' => 'tambah_pengingat',
            'sebab' => $reason,
        ]);

        return response()->json([
            'message' => $message,
            'errors' => [
                $field => [$message],
            ],
        ], 422);
    }
}
