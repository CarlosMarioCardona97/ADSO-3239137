<?php

/*
| Feature tests boot Laravel and use a real PostgreSQL (archive_test database):
| RefreshDatabase runs the migrations once and wraps each test in a transaction.
| Domain and application unit tests are plain PHP: they do not boot Laravel.
*/

use App\Application\Port\PasswordHasher;
use App\Application\Port\TokenIssuer;
use App\Application\Port\UserRepository;
use App\Domain\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

require_once __DIR__.'/Fakes/InMemory.php';

pest()->extend(Tests\TestCase::class)->use(RefreshDatabase::class)->in('Feature');

const CATEGORY_CONTRACTS = '11111111-1111-4111-8111-111111111111';
const CATEGORY_RECORDS = '44444444-4444-4444-8444-444444444444';

/** Creates a user with the given role and returns the headers with its token. */
function headersFor(string $role, string $username = ''): array
{
    $username = $username !== '' ? $username : $role.'-'.Str::random(6);
    $user = User::restore((string) Str::uuid(), strtolower($username), app(PasswordHasher::class)->hash('Clave-segura-1'), $role);
    app(UserRepository::class)->add($user);

    return ['Authorization' => 'Bearer '.app(TokenIssuer::class)->issue($user), 'Accept' => 'application/json'];
}

/** Creates a dossier through the API and returns its JSON. */
function createDossier(array $admin, string $filing, int $units = 1, string $title = 'Contrato de obra 045'): array
{
    return test()->postJson('/api/v1/dossiers', [
        'title' => $title,
        'producing_office' => 'Secretaría de Infraestructura',
        'filing_number' => $filing,
        'category_id' => CATEGORY_CONTRACTS,
        'total_units' => $units,
    ], $admin)->assertCreated()->json();
}

/** Creates an official through the API and returns its JSON. */
function createOfficial(array $headers, string $document, string $name = 'María Pérez'): array
{
    return test()->postJson('/api/v1/officials', ['full_name' => $name, 'document_number' => $document], $headers)
        ->assertCreated()->json();
}
