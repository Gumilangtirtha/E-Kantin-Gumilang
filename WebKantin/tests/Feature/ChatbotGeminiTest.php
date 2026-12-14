<?php

use App\Models\AiChatMessage;
use App\Models\User;
use App\Services\GeminiChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

/**
 * Fase 7 — Chatbot Gemini: system instruction, fallback model, riwayat,
 * dan keamanan API key. Semua panggilan keluar dipalsukan (Http::fake).
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.gemini.key' => 'kunci-uji-rahasia',
        'services.gemini.models' => 'gemini-2.5-flash,gemini-1.5-flash',
        'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        'services.gemini.timeout' => 5,
        'services.gemini.verify_ssl' => true,
    ]);

    $this->user = User::factory()->create();
});

function geminiOk(string $reply = 'Halo! Aku E-Kantin Assistant.'): array
{
    return [
        'candidates' => [[
            'content' => ['parts' => [['text' => $reply]], 'role' => 'model'],
            'finishReason' => 'STOP',
        ]],
        'usageMetadata' => ['totalTokenCount' => 128],
    ];
}

// ── Endpoint resmi ───────────────────────────────────────────────────────

it('requires authentication', function () {
    $this->postJson('/api/chat', ['message' => 'Halo'])->assertUnauthorized();
});

it('answers through Gemini and stores the conversation', function () {
    Http::fake(['*' => Http::response(geminiOk(), 200)]);
    Sanctum::actingAs($this->user);

    $response = $this->postJson('/api/chat', ['message' => 'Bagaimana cara pesan makanan?'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('reply', 'Halo! Aku E-Kantin Assistant.')
        ->assertJsonPath('model', 'gemini-2.5-flash')
        ->assertJsonStructure(['reply', 'model', 'session_id']);

    // Riwayat tersimpan: 1 pesan user + 1 jawaban asisten.
    $messages = AiChatMessage::where('user_id', $this->user->id)->orderBy('id')->get();
    expect($messages)->toHaveCount(2)
        ->and($messages[0]->role)->toBe('user')
        ->and($messages[0]->content)->toBe('Bagaimana cara pesan makanan?')
        ->and($messages[1]->role)->toBe('assistant')
        ->and($messages[1]->model)->toBe('gemini-2.5-flash')
        ->and($messages[1]->session_id)->toBe($response->json('session_id'));
});

it('sends the exact system instruction and the configured model', function () {
    Http::fake(['*' => Http::response(geminiOk(), 200)]);
    Sanctum::actingAs($this->user);

    $this->postJson('/api/chat', ['message' => 'Siapa pembuat aplikasi ini?'])->assertOk();

    Http::assertSent(function ($request) {
        $body = $request->data();

        $instruction = $body['system_instruction']['parts'][0]['text'] ?? '';
        $url = $request->url();

        return str_contains($url, 'models/gemini-2.5-flash:generateContent')
            && str_contains($instruction, "Kamu adalah 'E-Kantin Assistant'")
            && str_contains($instruction, 'SMK Negeri 2 Buduran')
            && str_contains($instruction, 'Gumilang Tirtha Perdana')
            && str_contains($instruction, 'XII RPL')
            && str_contains($instruction, 'End-to-End Encryption')
            && str_contains($instruction, 'Offline-First')
            && str_contains($instruction, 'Escrow')
            && str_contains($instruction, 'Double-Entry Ledger')
            && str_contains($instruction, 'SLA')
            && str_contains($instruction, 'Pickup Code')
            && ($body['contents'][0]['role'] ?? '') === 'user'
            && ($body['contents'][0]['parts'][0]['text'] ?? '') === 'Siapa pembuat aplikasi ini?';
    });
});

it('forwards conversation history so the assistant keeps context', function () {
    Http::fake(['*' => Http::response(geminiOk('Baik.'), 200)]);
    Sanctum::actingAs($this->user);

    $this->postJson('/api/chat', [
        'message' => 'Berapa lama SLA kantin?',
        'history' => [
            ['role' => 'user', 'text' => 'Halo'],
            ['role' => 'assistant', 'text' => 'Halo, ada yang bisa dibantu?'],
        ],
    ])->assertOk();

    Http::assertSent(function ($request) {
        $contents = $request->data()['contents'] ?? [];

        return count($contents) === 3
            && $contents[0]['role'] === 'user'
            && $contents[1]['role'] === 'model'
            && $contents[2]['role'] === 'user';
    });
});

it('fails clearly when the api key is missing, without leaking anything', function () {
    config(['services.gemini.key' => '']);
    Http::fake();
    Sanctum::actingAs($this->user);

    $this->postJson('/api/chat', ['message' => 'Halo'])
        ->assertStatus(503)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Layanan chatbot belum dikonfigurasi. Hubungi admin aplikasi.');

    Http::assertNothingSent();
});

it('falls back to the next model when Gemini is busy', function () {
    Http::fake([
        '*gemini-2.5-flash*' => Http::response(['error' => ['message' => 'high demand']], 503),
        '*gemini-1.5-flash*' => Http::response(geminiOk('Jawaban dari model cadangan.'), 200),
    ]);

    Sanctum::actingAs($this->user);

    $this->postJson('/api/chat', ['message' => 'Halo'])
        ->assertOk()
        ->assertJsonPath('reply', 'Jawaban dari model cadangan.')
        ->assertJsonPath('model', 'gemini-1.5-flash');
});

it('answers with a local fallback (never an error screen) when Gemini is down', function () {
    Http::fake(['*' => Http::response(['error' => ['message' => 'boom']], 500)]);
    Sanctum::actingAs($this->user);

    // Fase 9 — Gemini mati TIDAK boleh memunculkan layar error:
    // server membalas 200 + pesan fallback lokal.
    $response = $this->postJson('/api/chat', ['message' => 'Halo'])->assertOk();

    expect($response->json('success'))->toBeTrue()
        ->and($response->json('fallback'))->toBeTrue()
        ->and($response->json('reply'))->toContain('sedang sibuk')
        ->and($response->getContent())->not->toContain('kunci-uji-rahasia');
});

it('validates the incoming message but tolerates messy history', function () {
    Sanctum::actingAs($this->user);
    Http::fake(['*' => Http::response(geminiOk(), 200)]);

    $this->postJson('/api/chat', ['message' => ''])->assertUnprocessable()->assertJsonValidationErrors('message');
    $this->postJson('/api/chat', ['message' => '   '])->assertUnprocessable();
    $this->postJson('/api/chat', ['message' => str_repeat('a', 4001)])->assertUnprocessable();

    // Fase 9 — riwayat aneh/tidak lazim dibersihkan, BUKAN ditolak 422.
    $this->postJson('/api/chat', ['message' => str_repeat('a', 3900)])->assertOk();
    $this->postJson('/api/chat', ['message' => 'Halo', 'history' => [['role' => 'hacker', 'text' => 'x']]])
        ->assertOk();
});

it('no longer rejects a conversation because an AI answer was long', function () {
    // Regresi bug 422: dulu `history.*.text` dibatasi 2000 karakter, sedangkan
    // Gemini bisa menjawab ~4000 karakter sehingga pesan berikutnya selalu 422.
    Sanctum::actingAs($this->user);
    Http::fake(['*' => Http::response(geminiOk('Jawaban panjang.'), 200)]);

    $longAnswer = str_repeat('Menu hari ini: nasi goreng, mie ayam, es teh. ', 120);

    $response = $this->postJson('/api/chat', [
        'message' => 'apakah fitur itu asli bukan rekayasa',
        'history' => [
            ['role' => 'user', 'text' => 'Halo'],
            ['role' => 'assistant', 'text' => $longAnswer],
            ['role' => 'model', 'text' => $longAnswer],
        ],
    ]);

    $response->assertOk()->assertJsonPath('success', true);

    // Riwayat yang diteruskan ke Gemini dipotong, bukan ditolak.
    Http::assertSent(function ($request) {
        $contents = $request->data()['contents'] ?? [];
        foreach ($contents as $item) {
            foreach (($item['parts'] ?? []) as $part) {
                if (mb_strlen((string) ($part['text'] ?? '')) > 3200) {
                    return false;
                }
            }
        }

        return true;
    });
});

it('injects live canteen and menu data into the system instruction', function () {
    Sanctum::actingAs($this->user);
    Http::fake(['*' => Http::response(geminiOk(), 200)]);

    $kantin = \App\Models\Kantin::create(['nama' => 'Kantin Live', 'is_open' => true]);
    \App\Models\Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Nasi Goreng Hemat',
        'harga' => 10000,
        'stok' => null,
    ]);

    $this->postJson('/api/chat', ['message' => 'menu termurah apa?'])->assertOk();

    Http::assertSent(function ($request) {
        $system = $request->data()['system_instruction']['parts'][0]['text'] ?? '';

        return str_contains($system, 'MENU TERMURAH SAAT INI')
            && str_contains($system, 'Nasi Goreng Hemat')
            && str_contains($system, 'Kantin Live')
            && str_contains($system, 'kode pengambilan');
    });
});

it('returns only the caller history', function () {
    $lain = User::factory()->create();

    AiChatMessage::create(['user_id' => $this->user->id, 'session_id' => 's1', 'role' => 'user', 'content' => 'punyaku']);
    AiChatMessage::create(['user_id' => $lain->id, 'session_id' => 's1', 'role' => 'user', 'content' => 'punya orang']);

    Sanctum::actingAs($this->user);

    $this->getJson('/api/chat/history')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.text', 'punyaku');
});

// ── Service langsung ─────────────────────────────────────────────────────

it('keeps the system instruction verbatim in the service constant', function () {
    $instruction = GeminiChatService::SYSTEM_INSTRUCTION;

    expect($instruction)->toStartWith("Kamu adalah 'E-Kantin Assistant'")
        ->and($instruction)->toContain('SMK Negeri 2 Buduran')
        ->and($instruction)->toContain('Gumilang Tirtha Perdana')
        ->and($instruction)->toContain('Custom Math Captcha')
        ->and($instruction)->toContain('Room/SQLCipher')
        ->and($instruction)->toContain('WorkManager')
        ->and($instruction)->toContain('A-042')
        ->and($instruction)->toEndWith('arahkan kembali ke topik aplikasi.');
});

it('appends optional live context without touching the base instruction', function () {
    $service = app(GeminiChatService::class);

    $withContext = $service->systemInstruction('- Kantin Barokah (BUKA)');

    expect($withContext)->toStartWith(GeminiChatService::SYSTEM_INSTRUCTION)
        ->and($withContext)->toContain('Kantin Barokah (BUKA)');
});

// ── Endpoint lama tetap kompatibel ───────────────────────────────────────

it('keeps the legacy /api/ai/chat contract working', function () {
    Http::fake(['*' => Http::response(geminiOk('Jawaban legacy.'), 200)]);
    Sanctum::actingAs($this->user);

    $this->postJson('/api/ai/chat', ['message' => 'Halo'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('reply', 'Jawaban legacy.');
});

it('serves the local FAQ when Gemini is unreachable', function () {
    Http::fake(['*' => Http::response(['error' => 'down'], 500)]);
    Sanctum::actingAs($this->user);

    $this->postJson('/api/ai/chat', ['message' => 'bagaimana cara pesan makanan?'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('offline', true);
});
