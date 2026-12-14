<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GeminiChatException;
use App\Http\Controllers\Controller;
use App\Models\AiChatMessage;
use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Setting;
use App\Services\GeminiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class ChatbotController extends Controller
{
    /** Jumlah pesan riwayat maksimum yang dipakai sebagai konteks. */
    private const MAX_HISTORY_MESSAGES = 20;

    /** Panjang maksimum tiap entri riwayat yang dikirim ke Gemini. */
    private const HISTORY_TEXT_LIMIT = 3000;

    /** Umur cache konteks live (detik). Pendek supaya data benar-benar segar. */
    private const LIVE_CONTEXT_TTL = 60;

    public function __construct(private readonly GeminiChatService $gemini)
    {
    }

    public function chat(Request $request): JsonResponse
    {
        /*
         * Fase 9 — penyebab 422 yang sebenarnya:
         *   dulu `history.*.text` dibatasi 2000 karakter dan `message` 1500.
         *   Gemini bisa menjawab ±4000 karakter (maxOutputTokens 1024), sehingga
         *   SETELAH satu jawaban panjang, setiap pesan berikutnya ditolak 422
         *   dengan pesan validator berbahasa Inggris.
         *
         * Kebijakan baru: riwayat TIDAK divalidasi-kaku tetapi dibersihkan
         * (sanitasi + potong) supaya percakapan tidak pernah macet karena
         * panjang riwayat. Validasi ketat hanya untuk `message`.
         */
        $validator = Validator::make(
            [
                'message' => $request->input('message'),
                'session_id' => $request->input('session_id'),
            ],
            [
                'message' => ['required', 'string', 'max:4000'],
                'session_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            ],
            [
                'message.required' => 'Pesan tidak boleh kosong.',
                'message.string' => 'Format pesan tidak valid. Silakan coba lagi.',
                'message.max' => 'Pesan terlalu panjang. Maksimal 4000 karakter, ya.',
                'session_id.max' => 'Sesi percakapan tidak valid. Mulai percakapan baru.',
            ]
        );

        if ($validator->fails()) {
            $firstError = collect($validator->errors()->all())->first();

            return response()->json([
                'success' => false,
                'message' => $firstError ?: 'Format pesan tidak valid. Silakan coba lagi.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $question = trim((string) ($validated['message'] ?? ''));
        if ($question === '') {
            return response()->json([
                'success' => false,
                'message' => 'Pesan tidak boleh kosong.',
            ], 422);
        }

        $sessionId = $this->sessionId($validated['session_id'] ?? null);
        $userId = $request->user()?->id;

        // Riwayat dibersihkan, bukan ditolak: entri aneh/terlalu panjang dibuang/dipotong.
        $rawHistory = $request->input('history');
        $history = $this->normalizeHistory(is_array($rawHistory) ? $rawHistory : []);

        if (! $this->gemini->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Layanan chatbot belum dikonfigurasi. Hubungi admin aplikasi.',
            ], 503);
        }

        try {
            $result = $this->gemini->ask($question, $history, $this->liveContext());
        } catch (GeminiChatException $e) {
            if ($e->status() === 200) {
                $this->persist($userId, $sessionId, 'user', $question, null, null);
                $this->persist($userId, $sessionId, 'assistant', $e->getMessage(), null, null);
                return response()->json([
                    'success' => true,
                    'reply' => $e->getMessage(),
                    'model' => null,
                    'session_id' => $sessionId,
                ]);
            }

            $this->persist($userId, $sessionId, 'user', $question, null, null);
            Log::warning('Chatbot: Gemini gagal, fallback dipakai', [
                'status' => $e->status(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => true,
                'reply' => $this->fallbackReply(),
                'model' => null,
                'session_id' => $sessionId,
                'fallback' => true,
            ]);
        } catch (Throwable $e) {
            $this->persist($userId, $sessionId, 'user', $question, null, null);
            Log::error('Chatbot: kesalahan tak terduga', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => true,
                'reply' => $this->fallbackReply(),
                'model' => null,
                'session_id' => $sessionId,
                'fallback' => true,
            ]);
        }

        $this->persist($userId, $sessionId, 'user', $question, null, null);
        $this->persist($userId, $sessionId, 'assistant', $result['reply'], $result['model'], $result['latency_ms']);

        return response()->json([
            'success' => true,
            'reply' => $result['reply'],
            'model' => $result['model'],
            'session_id' => $sessionId,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AiChatMessage::query()
            ->where('user_id', $request->user()->id)
            ->when(
                ! empty($validated['session_id']),
                fn ($q) => $q->where('session_id', $validated['session_id'])
            )
            ->orderByDesc('id')
            ->limit($validated['limit'] ?? 50);

        $messages = $query->get()
            ->reverse()
            ->map(fn (AiChatMessage $message) => [
                'role' => $message->role,
                'text' => $message->content,
                'model' => $message->model,
                'at' => $message->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $messages,
        ]);
    }

    /**
     * @param  array<int, mixed>  $history
     * @return array<int, array{role:string,text:string}>
     */
    private function normalizeHistory(array $history): array
    {
        $normalized = [];

        foreach (array_slice($history, -self::MAX_HISTORY_MESSAGES) as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $text = trim((string) ($entry['text'] ?? ($entry['content'] ?? ($entry['message'] ?? ''))));
            if ($text === '') {
                continue;
            }

            // Role apa pun selain 'user' dianggap jawaban asisten.
            $roleRaw = strtolower(trim((string) ($entry['role'] ?? 'user')));
            $role = $roleRaw === 'user' ? 'user' : 'assistant';

            $normalized[] = [
                'role' => $role,
                'text' => Str::limit($text, self::HISTORY_TEXT_LIMIT, ''),
            ];
        }

        return $normalized;
    }

    private function liveContext(): string
    {
        try {
            return (string) Cache::remember('chatbot:context:v3', self::LIVE_CONTEXT_TTL, function () {
                $lines = [];
                $lines[] = '- Tanggal/jam sekarang: '.now()->translatedFormat('d F Y H:i').' WIB';

                $openKantins = Kantin::query()->where('is_open', true)->count();
                $totalKantins = Kantin::query()->count();
                $lines[] = '- Status kantin: '.$openKantins.' buka dari '.$totalKantins.' kantin terdaftar.';

                $kantins = Kantin::query()
                    ->orderByDesc('is_open')
                    ->orderByDesc('rating')
                    ->limit(8)
                    ->get(['nama', 'is_open', 'jam_buka', 'jam_tutup', 'rating']);

                if ($kantins->isNotEmpty()) {
                    $lines[] = '- Daftar kantin:';
                    foreach ($kantins as $kantin) {
                        $status = $kantin->is_open ? 'BUKA' : 'TUTUP';
                        $jamBuka = $kantin->jam_buka ? substr((string) $kantin->jam_buka, 0, 5) : null;
                        $jamTutup = $kantin->jam_tutup ? substr((string) $kantin->jam_tutup, 0, 5) : null;
                        $jam = ($jamBuka && $jamTutup) ? ' jam '.$jamBuka.'-'.$jamTutup : '';
                        $rating = $kantin->rating ? ' rating '.$kantin->rating : '';
                        $lines[] = '  - '.$kantin->nama.' ('.$status.$jam.$rating.')';
                    }
                }

                $cheapest = Menu::query()
                    ->with('kantin:id,nama,is_open')
                    ->where(function ($q) {
                        $q->whereNull('stok')->orWhere('stok', '>', 0);
                    })
                    ->orderBy('harga')
                    ->limit(5)
                    ->get(['nama_menu', 'harga', 'kantin_id']);

                $totalMenus = Menu::query()->count();
                $stokHabis = Menu::query()->where('stok', 0)->count();
                $lines[] = '- Total menu terdaftar: '.$totalMenus
                    .($stokHabis > 0 ? ', '.$stokHabis.' di antaranya stok habis' : '').'.';

                if ($cheapest->isNotEmpty()) {
                    // Fase 9 — kalimat eksplisit supaya Gemini menyebut angka yang benar.
                    $termurah = $cheapest->first();
                    $lines[] = '- MENU TERMURAH SAAT INI: '.$termurah->nama_menu
                        .' Rp'.number_format((int) round((float) $termurah->harga), 0, ',', '.')
                        .' di '.($termurah->kantin?->nama ?? 'kantin')
                        .' ('.($termurah->kantin?->is_open ? 'buka' : 'tutup').').';
                    $lines[] = '- Menu termurah/hemat saat ini:';
                    foreach ($cheapest as $menu) {
                        $harga = (int) round((float) $menu->harga);
                        $kantinNama = $menu->kantin?->nama ?? 'kantin';
                        $open = $menu->kantin?->is_open ? 'buka' : 'tutup';
                        $lines[] = '  - '.$menu->nama_menu.' Rp'.number_format($harga, 0, ',', '.').' di '.$kantinNama.' ('.$open.')';
                    }
                }

                // ── Aturan layanan yang berlaku (agar jawaban akurat) ──────
                $sla = (int) config('finance.default_sla_accept_minutes', 2);
                $strikeLimit = (int) config('finance.strike_limit', 3);
                $lines[] = '- Aturan: kantin punya waktu '.$sla.' menit untuk menerima pesanan; '
                    .'kalau lewat, pesanan dibatalkan otomatis dan saldo siswa dikembalikan.';
                $lines[] = '- Aturan: '.$strikeLimit.' pelanggaran dalam 30 hari membuat akun dibekukan sementara.';
                $lines[] = '- Setelah pesanan siap, siswa menerima kode pengambilan (contoh: A-042) yang ditunjukkan ke kantin.';

                $whatsapp = Setting::query()->where('key', 'whatsapp_number')->value('value');
                if (is_string($whatsapp) && trim($whatsapp) !== '') {
                    $lines[] = '- WhatsApp admin: '.trim($whatsapp);
                }

                return implode("\n", $lines);
            });
        } catch (Throwable $e) {
            Log::warning('Chatbot: gagal memuat konteks live', ['error' => $e->getMessage()]);
            return '';
        }
    }

    private function fallbackReply(): string
    {
        return 'Maaf, asisten E-Kantin sedang sibuk saat ini. Silakan coba beberapa saat lagi ya.';
    }

    private function persist(
        ?int $userId,
        string $sessionId,
        string $role,
        string $content,
        ?string $model,
        ?int $latencyMs
    ): void {
        try {
            AiChatMessage::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'role' => $role,
                'content' => $content,
                'model' => $model,
                'latency_ms' => $latencyMs,
            ]);
        } catch (Throwable $e) {
            Log::warning('Chatbot: gagal menyimpan riwayat', ['error' => $e->getMessage()]);
        }
    }

    private function sessionId(?string $provided): string
    {
        $provided = trim((string) $provided);

        return $provided !== '' ? Str::limit($provided, 64, '') : (string) Str::uuid();
    }
}
