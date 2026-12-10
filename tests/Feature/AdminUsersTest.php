<?php

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

test('hanya admin yang bisa membuka dan memakai halaman kelola akun', function () {
    $this->get('/admin/users')->assertRedirect(route('login'));

    $user = User::factory()->create();
    $this->actingAs($user)->get('/admin/users')->assertForbidden();
    $this->post('/admin/users', ['name' => 'X', 'email' => 'x@kasku.test', 'password' => 'rahasia123'])->assertForbidden();
    $this->get('/more')->assertDontSee('Kelola akun');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($user->email);
    $this->get('/more')->assertSee('Kelola akun');
});

test('admin membuat akun yang langsung terverifikasi dan bisa login', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'Budi', 'email' => 'BUDI@Gmail.com', 'password' => 'rahasia123',
    ])->assertRedirect(route('admin.users.index'))->assertSessionHas('success');

    $budi = User::where('email', 'budi@gmail.com')->first();
    expect($budi)->not->toBeNull()
        ->and($budi->hasVerifiedEmail())->toBeTrue()
        ->and($budi->isAdmin())->toBeFalse()
        ->and($budi->current_workspace_id)->not->toBeNull()
        ->and(Hash::check('rahasia123', $budi->password))->toBeTrue();

    auth()->logout();
    $this->post('/login', ['email' => 'budi@gmail.com', 'password' => 'rahasia123'])->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($budi);
});

test('validasi buat akun: email unik dan kata sandi minimal 8', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $this->post('/admin/users', ['name' => 'A', 'email' => $admin->email, 'password' => 'rahasia123'])->assertSessionHasErrors('email');
    $this->post('/admin/users', ['name' => 'A', 'email' => 'a@kasku.test', 'password' => 'pendek'])->assertSessionHasErrors('password');
    $this->post('/admin/users', ['name' => '', 'email' => 'bukan-email', 'password' => 'rahasia123'])->assertSessionHasErrors(['name', 'email']);
});

test('admin tidak bisa melihat transaksi pengguna lain', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->create();
    $tx = Transaction::factory()->forUser($other)->create(['note' => 'Rahasia teman']);

    $this->actingAs($admin)->get('/transactions')->assertDontSee('Rahasia teman');
    $this->get("/transactions/{$tx->id}/edit")->assertNotFound();
});

test('reset kata sandi oleh admin mengganti sandi dan mencabut token', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $user->createToken('hp');

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/password", ['password' => 'barubaru1'])->assertSessionHas('success');

    expect(Hash::check('barubaru1', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
    $this->patch("/admin/users/{$user->id}/password", ['password' => '123'])->assertSessionHasErrors('password');
});

test('menonaktifkan akun memblokir login dan sesi yang masih berjalan, data tetap ada', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    Transaction::factory()->forUser($user)->create();

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/status")->assertSessionHas('success');
    expect($user->fresh()->isDisabled())->toBeTrue()
        ->and(Transaction::withoutGlobalScopes()->where('user_id', $user->id)->count())->toBe(1);

    // Sesi yang masih login langsung dikeluarkan.
    $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();

    // Login baru ditolak.
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    // Diaktifkan kembali.
    $this->actingAs($admin)->patch("/admin/users/{$user->id}/status");
    expect($user->fresh()->isDisabled())->toBeFalse();
});

test('admin tidak bisa menonaktifkan, mereset, atau menghapus akunnya sendiri', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $this->patch("/admin/users/{$admin->id}/status")->assertForbidden();
    $this->patch("/admin/users/{$admin->id}/password", ['password' => 'barubaru1'])->assertForbidden();
    $this->delete("/admin/users/{$admin->id}")->assertForbidden();
    expect($admin->fresh())->not->toBeNull()->and($admin->fresh()->isDisabled())->toBeFalse();
});

test('menghapus akun ikut menghapus workspace dan transaksinya', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    Transaction::factory()->forUser($user)->count(2)->create();
    $workspaceId = $user->current_workspace_id;

    $this->actingAs($admin)->delete("/admin/users/{$user->id}")->assertSessionHas('success');

    expect(User::find($user->id))->toBeNull()
        ->and(DB::table('workspaces')->where('id', $workspaceId)->exists())->toBeFalse()
        ->and(Transaction::withoutGlobalScopes()->where('workspace_id', $workspaceId)->count())->toBe(0);
});

test('perintah kasku:user membuat admin lalu bisa mengganti kata sandinya', function () {
    $this->artisan('kasku:user', ['email' => 'Pemilik@KasKu.test', '--name' => 'Pemilik', '--admin' => true, '--password' => 'rahasia123'])
        ->assertSuccessful();

    $owner = User::where('email', 'pemilik@kasku.test')->first();
    expect($owner->isAdmin())->toBeTrue()->and($owner->hasVerifiedEmail())->toBeTrue();

    $this->artisan('kasku:user', ['email' => 'pemilik@kasku.test', '--password' => 'gantibaru9'])->assertSuccessful();
    expect(Hash::check('gantibaru9', $owner->fresh()->password))->toBeTrue()->and($owner->fresh()->isAdmin())->toBeTrue();

    $this->artisan('kasku:user', ['email' => 'x@kasku.test', '--password' => 'pendek'])->assertFailed();
    $this->artisan('kasku:user', ['email' => 'bukan-email', '--password' => 'rahasia123'])->assertFailed();
});

test('kolom admin dan status tidak bisa diisi lewat mass assignment', function () {
    $user = User::create(['name' => 'A', 'email' => 'a@kasku.test', 'password' => 'x', 'is_admin' => true, 'disabled_at' => now()]);

    expect($user->fresh()->isAdmin())->toBeFalse()->and($user->fresh()->isDisabled())->toBeFalse();
});

test('token API akun nonaktif ditolak', function () {
    $user = User::factory()->disabled()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/user')->assertForbidden();
});

test('akun dari halaman Kelola akun selalu pengguna biasa, walau ada is_admin di request', function () {
    $owner = User::factory()->admin()->create();

    $this->actingAs($owner)->post('/admin/users', [
        'name' => 'Sisipan', 'email' => 'sisip@kasku.test', 'password' => 'rahasia123', 'is_admin' => '1',
    ])->assertSessionHas('success');

    $created = User::where('email', 'sisip@kasku.test')->first();
    expect($created->isAdmin())->toBeFalse();

    // Pengguna biasa tidak bisa menambah akun.
    $this->actingAs($created)->post('/admin/users', ['name' => 'X', 'email' => 'x2@kasku.test', 'password' => 'rahasia123'])->assertForbidden();
    $this->get('/admin/users')->assertForbidden();
    $this->get('/admin/users')->assertDontSee('Jadikan admin');
});

test('halaman Kelola akun tidak menampilkan data keuangan pengguna dan tidak bisa mengubah admin lain', function () {
    $owner = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $friend = User::factory()->create();
    Transaction::factory()->forUser($friend)->create(['note' => 'Gaji rahasia teman', 'amount' => 7654321]);

    $this->actingAs($owner)->get('/admin/users')->assertOk()
        ->assertSee($friend->email)
        ->assertDontSee('Gaji rahasia teman')->assertDontSee('7.654.321')
        ->assertDontSee('Jadikan admin');

    $this->patch("/admin/users/{$otherAdmin->id}/status")->assertForbidden();
    $this->patch("/admin/users/{$otherAdmin->id}/password", ['password' => 'barubaru1'])->assertForbidden();
    $this->delete("/admin/users/{$otherAdmin->id}")->assertForbidden();
    $this->get('/dashboard')->assertDontSee('7.654.321');
});
