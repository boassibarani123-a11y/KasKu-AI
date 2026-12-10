<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Str;

/* ---------- Landing & demo ---------- */

test('landing publik menampilkan hero, demo, fitur, cara kerja, FAQ, dan footer legal tanpa harga', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Tahu ke mana uangmu pergi')
        ->assertSee('x-data="kaskuDemo"', false)
        ->assertSee('id="fitur"', false)
        ->assertSee('id="cara-kerja"', false)
        ->assertSee('id="faq"', false)
        ->assertSee(route('login'), false)
        ->assertDontSee('id="harga"', false)
        ->assertDontSee('Coba gratis')->assertDontSee('Sekali bayar')
        ->assertDontSee(route('register'), false)
        ->assertSee(route('legal.privacy'), false)
        ->assertSee(route('legal.terms'), false);
});

test('landing tidak memakai harga coret palsu', function () {
    $this->get('/')->assertDontSee('line-through', false);
});

test('demo berjalan di klien: landing tidak memuat data transaksi dari database', function () {
    $user = User::factory()->create();
    Transaction::factory()->forUser($user)->create(['note' => 'Catatan asli user']);

    $this->get('/')->assertDontSee('Catatan asli user');
});

test('user yang sudah login melihat tombol buka aplikasi', function () {
    $this->actingAs(User::factory()->create())->get('/')
        ->assertOk()->assertSee('Buka aplikasi')->assertSee(route('dashboard'), false);
});

/* ---------- Legal ---------- */

test('halaman legal tersedia dan jelas ditandai draf yang perlu ditinjau', function (string $route, string $title) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee($title)
        ->assertSee('DRAF')
        ->assertSee('perlu ditinjau manusia');
})->with([
    ['legal.privacy', 'Kebijakan Privasi'],
    ['legal.terms', 'Syarat Layanan'],
]);

test('syarat layanan menyatakan pemakaian pribadi tanpa biaya', function () {
    $this->get(route('legal.terms'))->assertSee('pemakaian pribadi')->assertSee('tanpa langganan atau pembayaran');
});

test('halaman daftar (bila dibuka) menautkan syarat dan privasi', function () {
    config(['kasku.registration_open' => true]);
    $this->get('/register')->assertSee(route('legal.terms'), false)->assertSee(route('legal.privacy'), false);
});

/* ---------- PWA ---------- */

test('manifest PWA valid dan ikonnya ada', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);

    expect($manifest)->toBeArray()
        ->and($manifest['name'])->toBe('KasKu AI')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['scope'])->toBe('/')
        ->and(collect($manifest['icons'])->pluck('sizes'))->toContain('192x192', '512x512')
        ->and(collect($manifest['icons'])->pluck('purpose')->filter())->toContain('maskable');

    foreach ($manifest['icons'] as $icon) {
        expect(file_exists(public_path(ltrim($icon['src'], '/'))))->toBeTrue();
    }
});

test('semua halaman memuat tautan manifest dan theme color', function () {
    $this->get('/')->assertSee('rel="manifest" href="/manifest.webmanifest"', false)->assertSee('name="theme-color"', false);
    $this->actingAs(User::factory()->create())->get('/dashboard')
        ->assertSee('rel="manifest"', false)
        ->assertSee('name="kasku-sync-url"', false);
});

test('halaman offline tidak membawa sesi, cookie, atau token CSRF', function () {
    $response = $this->get('/offline');

    $response->assertOk()->assertSee('Kamu sedang offline')->assertSee('x-data="offlineEntry"', false);
    expect($response->headers->getCookies())->toBeEmpty();
    $response->assertDontSee('csrf-token', false);
});

test('halaman offline tidak menampilkan data user walau diminta saat login', function () {
    $user = User::factory()->create(['name' => 'Nama Rahasia']);

    $this->actingAs($user)->get('/offline')->assertOk()->assertDontSee('Nama Rahasia')->assertDontSee($user->email);
});

/* ---------- Sinkron transaksi offline ---------- */

function offlinePayload(array $overrides = []): array
{
    return array_merge([
        'client_ref' => (string) Str::uuid(),
        'type' => 'expense',
        'amount' => '18.000',
        'note' => 'Gojek ke kampus',
        'transaction_date' => now()->toDateString(),
        'wallet' => 'GoPay',
    ], $overrides);
}

test('sinkron offline membuat transaksi dan idempotent untuk client_ref yang sama', function () {
    $user = User::factory()->create();
    $payload = offlinePayload();
    $this->actingAs($user);

    $first = $this->postJson('/transactions/sync', $payload)->assertCreated()->assertJsonPath('data.amount', 18000);
    $this->postJson('/transactions/sync', $payload)->assertOk()->assertJsonPath('data.id', $first->json('data.id'));

    $tx = Transaction::withoutGlobalScopes()->sole();
    expect($tx->client_ref)->toBe($payload['client_ref'])
        ->and($tx->user_id)->toBe($user->id)
        ->and($tx->workspace_id)->toBe($user->current_workspace_id)
        ->and($tx->source)->toBe('manual')
        // Kategori otomatis lewat aturan kata kunci.
        ->and($tx->category?->name)->toBe('Transportasi');
});

test('client_ref sama di workspace berbeda tidak saling bertabrakan', function () {
    $ref = (string) Str::uuid();
    $a = User::factory()->create();
    $b = User::factory()->create();

    $this->actingAs($a)->postJson('/transactions/sync', offlinePayload(['client_ref' => $ref]))->assertCreated();
    $this->actingAs($b)->postJson('/transactions/sync', offlinePayload(['client_ref' => $ref]))->assertCreated();

    expect(Transaction::withoutGlobalScopes()->count())->toBe(2);
});

test('sinkron offline divalidasi seperti input biasa', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $foreignCategory = Category::withoutGlobalScopes()->where('workspace_id', $other->current_workspace_id)->first();
    $this->actingAs($user);

    $this->postJson('/transactions/sync', offlinePayload(['client_ref' => 'bukan-uuid']))->assertUnprocessable()->assertJsonValidationErrors('client_ref');
    $this->postJson('/transactions/sync', offlinePayload(['amount' => '0']))->assertUnprocessable()->assertJsonValidationErrors('amount');
    $this->postJson('/transactions/sync', offlinePayload(['category_id' => $foreignCategory->id]))->assertUnprocessable()->assertJsonValidationErrors('category_id');

    expect(Transaction::withoutGlobalScopes()->count())->toBe(0);
});

test('sinkron offline butuh login dan akun aktif', function () {
    $this->postJson('/transactions/sync', offlinePayload())->assertUnauthorized();

    $this->actingAs(User::factory()->disabled()->create())
        ->postJson('/transactions/sync', offlinePayload())
        ->assertForbidden();

    expect(Transaction::withoutGlobalScopes()->count())->toBe(0);
});

test('tombol tengah navigasi bawah membuka scan struk dengan ikon scanner', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')
        ->assertOk()
        ->assertSee('href="'.route('scans.create').'" aria-label="Scan struk"', false)
        ->assertSee('document_scanner');
});

test('animasi pembuka ada di halaman aplikasi & login, tidak di landing', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertSee('id="kasku-splash"', false)
        ->assertSee("classList.add('kasku-splash')", false);

    auth()->logout();
    $this->get('/login')->assertSee('id="kasku-splash"', false);
    $this->get('/')->assertDontSee('id="kasku-splash"', false);

    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
    expect($manifest['background_color'])->toBe('#6D5BD0');
});

test('di belakang proxy tepercaya, header X-Forwarded-Proto https membuat URL https', function () {
    config(['kasku.trusted_proxies' => '*']);
    TrustProxies::at('*');

    $this->get('/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'kaskuai.web.id', 'X-Forwarded-Port' => '443'])
        ->assertOk()->assertSee('https://kaskuai.web.id/login', false);

    TrustProxies::flushState();
});

test('tombol pasang aplikasi ada di Lainnya & Beranda, dan tawaran instal ditangkap di head', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/more')->assertOk()
        ->assertSee('Pasang aplikasi')->assertSee('$store.install.install()', false)
        ->assertSee('Tambah ke Layar Utama'); // petunjuk iPhone di lembar instal

    $this->get('/dashboard')->assertOk()
        ->assertSee('$store.install.offer', false)
        ->assertSee("addEventListener('beforeinstallprompt'", false);
});
