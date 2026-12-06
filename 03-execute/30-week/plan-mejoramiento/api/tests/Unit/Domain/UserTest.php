<?php

use App\Domain\Exception\BusinessRuleViolation;
use App\Domain\Official;
use App\Domain\Role;
use App\Domain\User;

// T-06 · User and Official: name normalization and valid role.

it('stores the username lowercase and trimmed (CA-02.2)', function () {
    $user = User::createArchivist('u-1', ' Ana ', 'hash', 'archivist');
    expect($user->username)->toBe('ana')->and($user->role)->toBe(Role::Archivist);
});

it('rejects creating an admin through the API (CA-02.3)', function () {
    User::createArchivist('u-1', 'mallory', 'hash', 'admin');
})->throws(BusinessRuleViolation::class, 'Hay datos inválidos');

it('creates the initial admin only at startup', function () {
    expect(User::bootstrapAdmin('u-0', 'Admin', 'hash')->role)->toBe(Role::Admin);
});

it('validates the name and document of the official', function () {
    $official = Official::register('o-1', ' María Pérez ', '1075123456');
    expect($official->fullName)->toBe('María Pérez');

    Official::register('o-2', 'Sin documento', '');
})->throws(BusinessRuleViolation::class);
