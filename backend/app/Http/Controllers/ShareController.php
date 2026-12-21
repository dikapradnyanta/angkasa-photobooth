<?php

namespace App\Http\Controllers;

use App\Models\Session;
use Illuminate\Http\JsonResponse;

/**
 * Controller untuk tautan unduh foto berbatas waktu — AB-15.
 *
 * Endpoint public (tanpa autentikasi):
 *   GET /api/share/{token} — akses foto sesi via share_token
 *
 * Keamanan:
 *   - share_token adalah string random 32 karakter (tidak bisa ditebak)
 *   - Tautan aktif selama 24 jam sejak sesi selesai (completed_at + 24h)
 *   - 404 jika token tidak valid (prevent enumeration)
 *   - 410 Gone jika tautan sudah expired atau sesi bukan DONE
 *   - 202 Accepted jika sesi belum selesai tapi sedang berlangsung
 */
class ShareController extends Controller
{
    /**
     * GET /api/share/{token}
     *
     * Kembalikan data foto sesi berdasarkan share_token.
     *
     * Response codes:
     *   200 — sesi DONE, tautan valid, kembalikan foto
     *   202 — sesi masih berjalan (ACTIVE/CAPTURING/DECORATING), belum bisa diunduh
     *   404 — token tidak ditemukan (tidak bocorkan info token invalid vs expired)
     *   410 — tautan expired (sesi DONE tapi sudah > 24 jam)
     */
    public function show(string $token): JsonResponse
    {
        // Cari sesi berdasarkan share_token
        $session = Session::byShareToken($token)->first();

        // Token tidak ditemukan — kembalikan 404 (jangan bocorkan apakah expired atau tidak ada)
        if (! $session) {
            return response()->json([
                'error' => [
                    'code' => 'SHARE_LINK_NOT_FOUND',
                    'message' => 'Tautan tidak valid atau tidak ditemukan.',
                ],
            ], 404);
        }

        // Sesi masih berlangsung — foto yang sudah tersimpan tetap ditampilkan
        // ke pemegang share_token (dashboard/booth memakai tautan ini sebagai QR sesi).
        if ($session->isAccessible()) {
            return response()->json([
                'data' => [
                    'status' => 'in_progress',
                    'message' => 'Sesi foto sedang berlangsung. Tautan unduh akan tersedia setelah sesi selesai.',
                    'session_status' => $session->status,
                    'photos' => $session->photos ?? [],
                    'photo_count' => $session->photoCount(),
                    // Bingkai yang dipilih — dipakai halaman unduh untuk menggambar frame.
                    'frame_geometry' => $session->preset_snapshot['frame_geometry'] ?? null,
                ],
            ], 202);
        }

        // Sesi bukan DONE (PENDING, CANCELLED, EXPIRED) — tautan tidak valid
        if ($session->status !== 'DONE') {
            return response()->json([
                'error' => [
                    'code' => 'SHARE_LINK_UNAVAILABLE',
                    'message' => 'Tautan unduh tidak tersedia untuk sesi ini.',
                ],
            ], 410);
        }

        // Sesi DONE tapi tautan expired (> 24 jam) → 410 Gone
        if (! $session->isShareLinkValid()) {
            return response()->json([
                'error' => [
                    'code' => 'SHARE_LINK_EXPIRED',
                    'message' => 'Tautan unduh foto sudah kedaluwarsa (lebih dari 24 jam sejak sesi selesai).',
                    'expired_at' => $session->share_link_expires_at?->toIso8601String(),
                ],
            ], 410);
        }

        // ✅ Valid — kembalikan data foto
        return response()->json([
            'data' => [
                'session_number' => $session->session_number,
                'status' => $session->status,
                'photos' => $session->photos ?? [],
                'photo_count' => $session->photoCount(),
                'final_image_url' => $session->final_image_url,
                'completed_at' => $session->completed_at?->toIso8601String(),
                'share_link_expires_at' => $session->share_link_expires_at?->toIso8601String(),
                'hours_remaining' => max(0, (int) now()->diffInHours($session->share_link_expires_at, false)),
                // Bingkai yang dipilih — dipakai halaman unduh untuk menggambar frame.
                'frame_geometry' => $session->preset_snapshot['frame_geometry'] ?? null,
            ],
        ]);
    }
}
