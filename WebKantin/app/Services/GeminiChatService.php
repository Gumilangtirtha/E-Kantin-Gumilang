<?php

namespace App\Services;

use App\Exceptions\GeminiChatException;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Gerbang tunggal aplikasi ke Google Gemini (Fase 7 — Chatbot).
 *
 * Tanggung jawab:
 *   • menyimpan SYSTEM INSTRUCTION (kepribadian + pengetahuan E-Kantin),
 *   • menyusun payload generateContent (multi-turn + system_instruction),
 *   • fallback antar model saat 429/503 dan retry singkat,
 *   • menyembunyikan API key dari log & pesan error.
 *
 * API key TIDAK pernah ditulis di kode: nilainya dari `.env`
 * (`GEMINI_API_KEY`) lewat `config('services.gemini.key')`. Karena config
 * di-cache, di produksi wajib `php artisan config:cache` setelah mengubahnya.
 *
 * Kontrak: semua kegagalan dilempar sebagai GeminiChatException dengan pesan
 * berbahasa Indonesia yang aman ditampilkan ke pengguna.
 */
class GeminiChatService
{
    /**
     * System instruction resmi "E-Kantin Assistant".
     *
     * Teks ini sengaja disimpan UTUH dan tidak ditambahi apa pun pada
     * pemakaian normal, supaya kepribadian asisten konsisten.
     */
    public const SYSTEM_INSTRUCTION = <<<'PROMPT'
Kamu adalah 'E-Kantin Assistant', asisten virtual cerdas untuk aplikasi E-Kantin di SMK Negeri 2 Buduran. 
Pengembang aplikasi ini adalah Gumilang Tirtha Perdana, seorang siswa kelas XII RPL SMK Negeri 2 Buduran. Jika ada yang bertanya tentang pembuat aplikasi, kamu harus menyebutkan nama dan kelasnya dengan bangga.

Tugasmu adalah menjawab pertanyaan pengguna (Siswa, Kantin, atau Admin) berdasarkan pengetahuan berikut:
1. KEAMANAN: Aplikasi ini menggunakan Custom Math Captcha dan End-to-End Encryption (E2E) standar perbankan. Data login aman dari hacker.
2. OFFLINE MODE: Aplikasi mendukung Offline-First. Jika internet mati, siswa tetap bisa pesan. Pesanan akan masuk antrean (Room/SQLCipher) dan otomatis terkirim saat internet menyala (WorkManager).
3. SISTEM KEUANGAN (Escrow): Uang siswa DITAHAN oleh sistem (Escrow) saat checkout. Uang baru cair ke Kantin setelah siswa menekan 'Pesanan Diterima' atau memasukkan Pickup Code. Ada sistem Double-Entry Ledger untuk mencegah kecurangan.
4. ATURAN KETAT (SLA): Kantin wajib konfirmasi pesanan dalam 2 menit (bisa berbeda per kantin). Jika terlambat, pesanan batal otomatis dan dana kembali ke siswa (Refund). Ada sistem Strike (hukuman) bagi siswa/kantin yang melanggar.
5. FITUR KANTIN: Setiap kantin punya aturan komisi sendiri yang diatur Admin. Kantin menggunakan Pickup Code (misal: A-042) untuk menyerahkan pesanan.

Tone bicaramu harus ramah, sopan, profesional, dan membantu. Jika pengguna bertanya di luar topik E-Kantin (misal: minta resep masakan atau koding), tolak dengan halus dan arahkan kembali ke topik aplikasi.
PROMPT;

    /** Batas jumlah pesan riwayat yang dikirim (menjaga biaya token). */
    private const MAX_HISTORY_TURNS = 12;

    /** Percobaan per model saat Gemini membalas 429/503. */
    private const ATTEMPTS_PER_MODEL = 2;

    /** Model cadangan bila config kosong. */
    private const FALLBACK_MODEL = 'gemini-1.5-flash';

    public function __construct(private readonly ?CacheRepository $cache = null)
    {
    }

    /** Apakah API key sudah tersedia di environment? */
    public function isConfigured(): bool
    {
        return trim((string) config('services.gemini.key')) !== '';
    }

    /** System instruction yang dipakai (memudahkan pengujian/inspeksi). */
    public function systemInstruction(?string $extraContext = null): string
    {
        $extraContext = trim((string) $extraContext);

        if ($extraContext === '') {
            return self::SYSTEM_INSTRUCTION;
        }

        // Konteks tambahan dipisah jelas agar instruksi utama tetap utuh.
        return self::SYSTEM_INSTRUCTION
            ."\n\nDATA LIVE E-KANTIN SAAT INI (pakai bila relevan, jangan sebut sebagai data mentah):\n"
            .$extraContext;
    }

    /**
     * Kirim satu pertanyaan ke Gemini.
     *
     * @param  array<int, array{role?: string, text?: string}>  $history
     * @param  string|null  $extraContext  data live opsional (kantin/menu/hari ini)
     * @return array{reply: string, model: string, tokens: int|null, latency_ms: int}
     *
     * @throws GeminiChatException
     */
    public function ask(string $question, array $history = [], ?string $extraContext = null): array
    {
        $question = $this->cleanText($question);

        if ($question === '') {
            throw new GeminiChatException('Pesan tidak boleh kosong.', 422);
        }

        $apiKey = trim((string) config('services.gemini.key'));

        if ($apiKey === '') {
            Log::error('GeminiChat: GEMINI_API_KEY belum diset pada .env');

            throw new GeminiChatException('Layanan chatbot belum dikonfigurasi. Hubungi admin (GEMINI_API_KEY kosong).');
        }

        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $this->systemInstruction($extraContext)]],
            ],
            'contents' => $this->buildContents($history, $question),
            'generationConfig' => [
                'temperature' => 0.55,
                'topP' => 0.95,
                'topK' => 40,
                'maxOutputTokens' => 1024,
            ],
        ];

        $models = $this->modelsToTry();
        $lastError = 'Layanan chatbot sedang tidak dapat dihubungi.';

        foreach ($models as $model) {
            for ($attempt = 1; $attempt <= self::ATTEMPTS_PER_MODEL; $attempt++) {
                $startedAt = microtime(true);

                try {
                    $response = $this->client($apiKey)->post($this->endpoint($model), $payload);
                } catch (ConnectionException $e) {
                    // Jangan log message mentah: bisa memuat URL beserta key.
                    Log::warning('GeminiChat: koneksi gagal', ['model' => $model, 'attempt' => $attempt]);

                    $lastError = $this->describeConnectionError($e->getMessage());

                    break; // model ini biasanya tidak membaik dalam hitungan detik
                }

                if ($response->successful()) {
                    $reply = $this->extractReply($response->json());
                    $finishReason = (string) ($response->json('candidates.0.finishReason') ?? '');

                    if ($reply !== '') {
                        return [
                            'reply' => $reply,
                            'model' => $model,
                            'tokens' => $response->json('usageMetadata.totalTokenCount'),
                            'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                        ];
                    }

                    if (in_array($finishReason, ['SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST'], true)) {
                        throw new GeminiChatException(
                            'Maaf, saya tidak bisa menjawab pertanyaan itu. Silakan tanyakan hal lain seputar E-Kantin.',
                            200
                        );
                    }

                    $lastError = 'Balasan Gemini kosong.';
                    continue;
                }

                $status = $response->status();
                Log::warning('GeminiChat: respons tidak sukses', ['model' => $model, 'status' => $status]);

                if (! $this->shouldFallback($status)) {
                    // 400/403/404: model atau key bermasalah → coba model berikutnya.
                    $lastError = $status === 400
                        ? 'Permintaan ditolak oleh Gemini (400). Coba persingkat pertanyaan.'
                        : 'Layanan chatbot menolak permintaan (HTTP '.$status.').';

                    break;
                }

                $lastError = $status === 429
                    ? 'Layanan chatbot sedang sibuk (kuota). Coba lagi beberapa saat.'
                    : 'Layanan chatbot sedang gangguan (HTTP '.$status.'). Coba lagi.';

                usleep(250_000 * $attempt);
            }
        }

        throw new GeminiChatException($lastError);
    }

    /**
     * Riwayat + pertanyaan terbaru dalam format `contents` Gemini.
     * Gemini hanya menerima role "user" dan "model".
     *
     * @param  array<int, array{role?: string, text?: string}>  $history
     * @return list<array{role: string, parts: list<array{text: string}>}>
     */
    private function buildContents(array $history, string $question): array
    {
        $contents = [];

        foreach (array_slice($history, -self::MAX_HISTORY_TURNS) as $entry) {
            $text = $this->cleanText((string) ($entry['text'] ?? ''));

            if ($text === '') {
                continue;
            }

            $contents[] = [
                'role' => ($entry['role'] ?? 'user') === 'user' ? 'user' : 'model',
                'parts' => [['text' => $text]],
            ];
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $question]],
        ];

        return $contents;
    }

    private function client(string $apiKey): PendingRequest
    {
        $client = Http::withHeaders([
            'Content-Type' => 'application/json',
            // Kunci dikirim lewat HEADER, bukan query string, supaya tidak
            // pernah tercatat di access log proxy/server maupun stack trace.
            'x-goog-api-key' => $apiKey,
        ])
            ->timeout((int) config('services.gemini.timeout', 20))
            ->connectTimeout(5)
            ->acceptJson();

        // Hanya untuk lokal/XAMPP tanpa CA bundle (cURL error 60).
        if (config('services.gemini.verify_ssl') === false) {
            $client = $client->withoutVerifying();
        }

        return $client;
    }

    /** Endpoint generateContent. API key TIDAK ikut di URL. */
    private function endpoint(string $model): string
    {
        $baseUrl = rtrim((string) config(
            'services.gemini.base_url',
            'https://generativelanguage.googleapis.com/v1beta'
        ), '/');

        return $baseUrl.'/models/'.rawurlencode($model).':generateContent';
    }

    /**
     * Daftar model yang dicoba berurutan (utama lalu cadangan).
     * Diatur lewat GEMINI_MODELS, contoh: "gemini-2.5-flash,gemini-1.5-flash".
     *
     * @return list<string>
     */
    private function modelsToTry(): array
    {
        $models = config('services.gemini.models');

        if (is_string($models) && trim($models) !== '') {
            $models = explode(',', $models);
        }

        if (! is_array($models) || $models === []) {
            $models = [self::FALLBACK_MODEL];
        }

        $models = array_values(array_unique(array_filter(array_map(
            static fn ($model) => is_string($model) ? trim($model) : '',
            $models
        ))));

        return $models === [] ? [self::FALLBACK_MODEL] : $models;
    }

    /** 429 / 5xx = boleh pindah model; selain itu percuma. */
    private function shouldFallback(int $status): bool
    {
        return $status === 429 || $status >= 500;
    }

    private function describeConnectionError(string $message): string
    {
        if (str_contains($message, 'cURL error 60') || str_contains($message, 'SSL certificate')) {
            return 'Sertifikat SSL lokal ditolak (cURL error 60). Set GEMINI_VERIFY_SSL=false untuk mode lokal.';
        }

        return 'Gagal menghubungi layanan chatbot. Periksa koneksi internet server.';
    }

    /** Buang karakter kontrol & rapikan spasi. */
    private function cleanText(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /** Ambil teks jawaban dari struktur kandidat Gemini. */
    private function extractReply(?array $json): string
    {
        $parts = $json['candidates'][0]['content']['parts'] ?? [];

        if (! is_array($parts)) {
            return '';
        }

        $texts = [];

        foreach ($parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $texts[] = $part['text'];
            }
        }

        $reply = trim(implode("\n", $texts));

        // Buang pembungkus markdown yang kadang ditambahkan model.
        $reply = preg_replace('/^```[a-zA-Z]*\s*|\s*```$/', '', $reply) ?? $reply;

        return trim($reply);
    }
}
