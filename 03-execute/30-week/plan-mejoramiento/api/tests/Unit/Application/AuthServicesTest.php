<?php

use App\Application\Service\CreateArchivistService;
use App\Application\Service\LoginService;
use App\Domain\Exception\BusinessRuleViolation;
use App\Domain\User;
use Tests\Fakes\FakeSecurity;
use Tests\Fakes\FakeTokens;
use Tests\Fakes\InMemoryStore;
use Tests\Fakes\InMemoryUsers;

// T-07 · HU-01 and HU-02 against fakes.

beforeEach(function () {
    $this->store = new InMemoryStore;
    $this->users = new InMemoryUsers($this->store);
    $this->security = new FakeSecurity;
    $this->login = new LoginService($this->users, $this->security, new FakeTokens);
    $this->create = new CreateArchivistService($this->users, $this->security, $this->security);
    $this->users->add(User::bootstrapAdmin('admin-id', 'admin', $this->security->hash('Admin-2026')));
});

it('returns an 8-hour token with valid credentials (CA-01.1)', function () {
    $result = $this->login->login(' ADMIN ', 'Admin-2026');
    expect($result['token_type'])->toBe('Bearer')
        ->and($result['expires_in'])->toBe(28800)
        ->and($result['role'])->toBe('admin');
});

it('responds the same whether the username or the password is wrong (CA-01.2)', function (string $user, string $pass) {
    try {
        $this->login->login($user, $pass);
        $this->fail('It should have failed');
    } catch (BusinessRuleViolation $e) {
        expect($e->errorCode)->toBe('INVALID_CREDENTIALS')
            ->and($e->getMessage())->toBe('Usuario o contraseña incorrectos.');
    }
})->with([['nadie', 'Admin-2026'], ['admin', 'otra-clave']]);

it('creates normalized archivists without returning the password (CA-02.1, CA-02.2)', function () {
    $user = $this->create->create('Ana ', 'clave-segura', 'archivist');
    expect($user->username)->toBe('ana')
        ->and($user->passwordHash)->not->toContain('clave-segura');
});

it('rejects repeated usernames with USERNAME_TAKEN (CA-02.2)', function () {
    $this->create->create('ana', 'clave-segura', 'archivist');
    try {
        $this->create->create(' ANA', 'otra-clave-1', 'archivist');
        $this->fail('It should have failed');
    } catch (BusinessRuleViolation $e) {
        expect($e->errorCode)->toBe('USERNAME_TAKEN');
    }
});

it('rejects asking for the admin role (CA-02.3)', function () {
    $this->create->create('mallory', 'clave-segura', 'admin');
})->throws(BusinessRuleViolation::class);
