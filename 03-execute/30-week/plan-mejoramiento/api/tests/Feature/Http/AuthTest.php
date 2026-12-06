<?php

use App\Domain\Role;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// T-14 · HU-01, HU-02 and RNF-3 over HTTP: 8-hour token, 401/403 and the password never leaks or gets logged.

it('creates the initial admin from the environment and allows logging in (T-17)', function () {
    // ADMIN_USERNAME=Admin and ADMIN_PASSWORD=Admin-de-pruebas-1 come from phpunit.xml.
    expect(Artisan::call('archive:bootstrap-admin'))->toBe(0)
        ->and(Artisan::call('archive:bootstrap-admin'))->toBe(0);   // the second run does not duplicate

    $this->postJson('/api/v1/auth/login', ['username' => 'admin', 'password' => 'Admin-de-pruebas-1'])
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('expires_in', 28800)
        ->assertJsonPath('role', Role::Admin->value);
});

it('responds the same 401 whether the username or the password is wrong (CA-01.2)', function () {
    headersFor('archivist', 'ana');

    $wrongUser = $this->postJson('/api/v1/auth/login', ['username' => 'nadie', 'password' => 'Clave-segura-1']);
    $wrongPass = $this->postJson('/api/v1/auth/login', ['username' => 'ana', 'password' => 'otra']);

    $wrongUser->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');
    expect($wrongPass->status())->toBe(401)->and($wrongPass->json())->toBe($wrongUser->json());
});

it('requires a token and a role (CA-01.3)', function () {
    $this->getJson('/api/v1/categories')->assertStatus(401)->assertJsonPath('code', 'UNAUTHENTICATED');
    $this->getJson('/api/v1/categories', ['Authorization' => 'Bearer no-es-un-jwt'])->assertStatus(401);

    $archivist = headersFor('archivist');
    $this->getJson('/api/v1/categories', $archivist)->assertOk()->assertJsonCount(5);
    $this->postJson('/api/v1/users', ['username' => 'x', 'password' => 'Clave-segura-1', 'role' => 'archivist'], $archivist)
        ->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN_ROLE');
});

it('creates archivists without returning the password or the hash and rejects the admin role (CA-02)', function () {
    $admin = headersFor('admin');

    $response = $this->postJson('/api/v1/users', ['username' => ' Luis ', 'password' => 'Clave-secreta-99', 'role' => 'archivist'], $admin)
        ->assertCreated()
        ->assertJsonPath('username', 'luis')
        ->assertJsonMissingPath('password')
        ->assertJsonMissingPath('password_hash');
    expect($response->getContent())->not->toContain('Clave-secreta-99');

    $this->postJson('/api/v1/users', ['username' => 'LUIS', 'password' => 'Clave-secreta-99', 'role' => 'archivist'], $admin)
        ->assertStatus(409)->assertJsonPath('code', 'USERNAME_TAKEN');
    $this->postJson('/api/v1/users', ['username' => 'mallory', 'password' => 'Clave-secreta-99', 'role' => 'admin'], $admin)
        ->assertStatus(422);
    expect(DB::table('user')->where('password_hash', 'like', '%Clave-secreta%')->exists())->toBeFalse();
});

it('never writes the password to the logs (RNF-3)', function () {
    $logged = [];
    Log::listen(function ($message) use (&$logged) {
        $logged[] = json_encode([$message->message, $message->context]);
    });

    $this->postJson('/api/v1/auth/login', ['username' => 'nadie', 'password' => 'Secreto-que-no-debe-salir']);

    expect(implode("\n", $logged))->not->toContain('Secreto-que-no-debe-salir');
});
