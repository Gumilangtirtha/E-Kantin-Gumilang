<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GeminiChatException;
use App\Http\Controllers\Controller;
use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Setting;
use App\Services\GeminiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pusat Bantuan (Chatbot) — dipakai APK Android: POST /api/ai/chat.
 *
 * Fase 7: seluruh komunikasi ke Gemini dipindah ke
 * [GeminiChatService] supaya System Instruction & model hanya diatur di
 * satu tempat. Controller ini tinggal:
 *   • validasi input,
 *   • mengambil konteks live (kantin/menu/hari ini) yang di-cache 5 menit,
 *   • menerjemahkan kegagalan menjadi JSON + fallback FAQ lokal.
 *
 * Kontrak respons TIDAK berubah: { "success": true, "reply": "..." }
 * sehingga aplikasi Android versi sekarang tetap kompatibel.
 */
class AiChatController extends Controller
{
    public function __construct(private readonly GeminiChatService $gemini)
    {
    }

    /**
     * Jawaban cadangan saat Gemini tidak dapat dihubungi.
     * Dibuat dari FAQ statis agar Pusat Bantuan tetap berguna offline.
     */
    private const OFFLINE_FAQ = [
        [
            'keys' => ['cara pesan', 'cara order', 'bagaimana pesan', 'cara memesan', 'how to order', 'pesan makanan'],
            'answer' => 'Cara pesan di E-Kantin: buka Beranda, pilih kantin, pilih menu lalu tambahkan ke keranjang, tentukan metode pembayaran (Cash atau Cashless/QRIS), lalu konfirmasi pesanan. Setelah itu simpan nomor antrean dan pantau status pesanan sampai SELESAI.',
        ],
        [
            'keys' => ['pembayaran', 'bayar', 'qris', 'midtrans', 'e-wallet', 'ewallet', 'tunai', 'cash', 'payment'],
            'answer' => 'E-Kantin mendukung dua metode pembayaran: Cash (bayar tunai di kantin) dan Cashless (QRIS / E-Wallet melalui Midtrans Payment Gateway). Untuk Cashless, ikuti instruksi pembayaran yang muncul setelah checkout.',
        ],
        [
            'keys' => ['refund', 'pengembalian dana', 'kembalikan uang'],
            'answer' => 'Refund diajukan dari menu Pesanan: pilih transaksi, lalu kirim pengajuan refund beserta alasannya. Pengajuan akan diperiksa dan disetujui admin kantin; dana dikembalikan sesuai metode pembayaran setelah disetujui.',
        ],
        [
            'keys' => ['batal', 'cancel', 'pembatalan'],
            'answer' => 'Pembatalan bisa diajukan lewat tombol Ajukan Pembatalan pada detail pesanan. Pesanan yang sudah diproses kantin mungkin tidak bisa dibatalkan, jadi ajukan secepat mungkin.',
        ],
        [
            'keys' => ['status', 'antrean', 'antrian', 'timeline', 'dikemas', 'transit', 'tiba'],
            'answer' => 'Status pesanan berurutan: PENDING (menunggu dikonfirmasi), DIKEMAS (sedang disiapkan), TRANSIT (dalam perjalanan), TIBA (siap diambil), lalu SELESAI. Nomor antrean tampil di detail pesanan dan dipakai saat mengambil makanan.',
        ],
        [
            'keys' => ['otp', 'login', 'masuk', 'password', 'sandi', 'verifikasi'],
            'answer' => 'Login memakai OTP yang dikirim ke email Anda — cek juga folder Spam/Promosi. Jika OTP tetap tidak masuk, tunggu 1-2 menit lalu kirim ulang, cek koneksi internet, dan pastikan email yang dimasukkan benar.',
        ],
        [
            'keys' => ['biometric', 'sidik jari', 'fingerprint'],
            'answer' => 'Biometric (sidik jari) dipakai sebagai verifikasi tambahan sebelum checkout dan saat mengubah profil atau password, supaya transaksi lebih aman. Aktifkan lewat menu Keamanan & Akun bila perangkat Anda mendukung.',
        ],
        [
            'keys' => ['kantinkupay', 'saldo', 'top up', 'topup', 'dompet'],
            'answer' => 'KantinkuPay adalah dompet digital di dalam aplikasi. Ketuk kartu Kantinkupay di layar Profil untuk melihat riwayat transaksi dan melakukan top up saldo.',
        ],
        [
            'keys' => ['escrow', 'ditahan', 'pencairan', 'komisi'],
            'answer' => 'Saat checkout, dana Anda ditahan sistem (escrow). Dana baru diteruskan ke kantin setelah pesanan selesai — lewat tombol "Pesanan Diterima" atau saat kantin memasukkan Pickup Code. Bila pesanan dibatalkan, dana otomatis kembali ke saldo Anda.',
        ],
        [
            'keys' => ['pickup code', 'kode pickup', 'kode ambil'],
            'answer' => 'Pickup Code adalah kode singkat (contoh: A-042) yang muncul saat pesanan berstatus siap diambil. Tunjukkan kode itu ke kantin; kantin memasukkannya untuk menyelesaikan pesanan dan mencairkan dana.',
        ],
        [
            'keys' => ['offline', 'tanpa internet', 'internet mati'],
            'answer' => 'E-Kantin mendukung mode Offline-First: saat internet mati Anda tetap bisa menyusun pesanan. Pesanan disimpan di antrean terenkripsi di perangkat dan otomatis dikirim ketika internet kembali menyala.',
        ],
        [
            'keys' => ['bahasa', 'language', 'dark mode', 'gelap', 'tema', 'theme'],
            'answer' => 'E-Kantin mendukung Dark Mode serta empat bahasa: Indonesia, Inggris, Jepang, dan Arab (dengan tata letak RTL). Semua pengaturan ini bisa diubah dari menu Pengaturan.',
        ],
        [
            'keys' => ['chat admin', 'hubungi admin', 'kontak', 'whatsapp', 'admin'],
            'answer' => 'Anda bisa menghubungi admin kantin langsung lewat fitur Chat di halaman pesanan. Untuk kendala akun atau pembayaran yang butuh penanganan cepat, silakan hubungi admin lewat WhatsApp yang tersedia di halaman Pusat Bantuan.',
        ],
    ];

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1500'],
            // Opsional: riwayat percakapan agar AI mengingat konteks (multi-turn).
            'history' => ['sometimes', 'nullable', 'array', 'max:40'],
            'history.*.role' => ['required_with:history', 'string', 'in:user,assistant,model,ai'],
            'history.*.text' => ['required_with:history', 'string', 'max:2000'],
        ]);

        $question = (string) $validated['message'];

        try {
            $result = $this->gemini->ask(
                $question,
                $validated['history'] ?? [],
                $this->liveContext()
            );

            return response()->json([
                'success' => true,
                'reply' => $result['reply'],
                'model' => $result['model'],
            ]);
        } catch (GeminiChatException $e) {
            // Penolakan konten (status 200) tetap dianggap jawaban sah.
            if ($e->status() === 200) {
                return response()->json(['success' => true, 'reply' => $e->getMessage()]);
            }

            // Jaringan/kuota bermasalah → coba jawab dengan FAQ lokal dulu.
            if ($offline = $this->offlineAnswer($question)) {
                return response()->json(['success' => true, 'reply' => $offline, 'offline' => true]);
            }

            return $this->failure($e->getMessage(), $e->status());
        } catch (Throwable $e) {
            Log::error('AiChat: kesalahan tak terduga', ['error' => $e->getMessage()]);

            return $this->failure('Terjadi kesalahan saat menghubungi asisten. Coba lagi.', 500);
        }
    }

    /**
     * Ringkasan data aplikasi dari database (read-only, di-cache 5 menit).
     * Dipakai sebagai konteks tambahan bagi Gemini.
     */
    private function liveContext(): string
    {
        try {
            return (string) Cache::remember('ai_chat:context:v1', 300, function () {
                $lines = [];
                $lines[] = '- Tanggal hari ini: '.now()->translatedFormat('d F Y').' ('.now()->format('H:i').' WIB)';

                $whatsapp = Setting::query()->where('key', 'whatsapp_number')->value('value');

                if (is_string($whatsapp) && trim($whatsapp) !== '') {
                    $lines[] = '- Nomor WhatsApp admin: '.trim($whatsapp);
                }

                $kantins = Kantin::query()
                    ->orderByDesc('rating')
                    ->limit(10)
                    ->get(['nama', 'is_open', 'jam_buka', 'jam_tutup', 'rating']);

                if ($kantins->isNotEmpty()) {
                    $lines[] = '- Daftar kantin ('.$kantins->count().' teratas):';

                    foreach ($kantins as $kantin) {
                        $status = $kantin->is_open ? 'BUKA' : 'TUTUP';
                        $jamBuka = $kantin->jam_buka ? substr((string) $kantin->jam_buka, 0, 5) : null;
                        $jamTutup = $kantin->jam_tutup ? substr((string) $kantin->jam_tutup, 0, 5) : null;
                        $jam = ($jamBuka && $jamTutup) ? ' jam '.$jamBuka.'-'.$jamTutup : '';
                        $rating = $kantin->rating ? ' rating '.$kantin->rating : '';
                        $lines[] = '  - '.$kantin->nama.' ('.$status.$jam.$rating.')';
                    }
                }

                $menus = Menu::query()
                    ->with('kantin:id,nama')
                    ->orderBy('nama_menu')
                    ->limit(15)
                    ->get(['id', 'kantin_id', 'nama_menu', 'harga', 'discount_percentage']);

                if ($menus->isNotEmpty()) {
                    $lines[] = '- Contoh menu yang tersedia:';

                    foreach ($menus as $menu) {
                        $harga = (int) round($menu->price_after_discount);
                        $diskon = $menu->discount_percentage > 0 ? ' (diskon '.(int) $menu->discount_percentage.'%)' : '';
                        $kantin = $menu->kantin?->nama ?? 'kantin';
                        $lines[] = '  - '.$menu->nama_menu.' — Rp'.number_format($harga, 0, ',', '.').$diskon.' di '.$kantin;
                    }
                }

                return implode("\n", $lines);
            });
        } catch (Throwable $e) {
            Log::warning('AiChat: gagal memuat konteks live', ['error' => $e->getMessage()]);

            return '';
        }
    }

    /** Cari jawaban FAQ lokal berdasarkan kata kunci pertanyaan. */
    private function offlineAnswer(string $question): ?string
    {
        $haystack = mb_strtolower($question);

        foreach (self::OFFLINE_FAQ as $faq) {
            foreach ($faq['keys'] as $key) {
                if (str_contains($haystack, $key)) {
                    return $faq['answer'];
                }
            }
        }

        return null;
    }

    private function failure(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}
