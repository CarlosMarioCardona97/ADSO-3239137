<?php

// T-16 · RNF-4: every HTTP error uses the same body { code, message, details } and never leaks internals.

dataset('error cases', [
    'without token' => fn () => [test()->getJson('/api/v1/dossiers'), 401],
    'insufficient role' => fn () => [test()->getJson('/api/v1/reports/most-requested?from=2026-01-01&to=2026-01-02', headersFor('archivist')), 403],
    'unknown id' => fn () => [test()->getJson('/api/v1/loans/00000000-0000-4000-8000-000000000000', headersFor('admin')), 404],
    'id that is not a uuid' => fn () => [test()->getJson('/api/v1/officials/abc', headersFor('admin')), 404],
    'unknown route' => fn () => [test()->getJson('/api/v1/no-existe', headersFor('admin')), 404],
    'validation' => fn () => [test()->postJson('/api/v1/officials', ['full_name' => ''], headersFor('admin')), 422],
]);

it('uses the single error body', function (array $case) {
    [$response, $status] = $case;

    $response->assertStatus($status)->assertJsonStructure(['code', 'message', 'details']);
    expect(array_keys($response->json()))->toBe(['code', 'message', 'details'])
        ->and($response->getContent())
        ->not->toContain('SQLSTATE')
        ->not->toContain('vendor/')
        ->not->toContain('trace')
        ->not->toContain('password');
})->with('error cases');

it('lists every invalid field in details', function () {
    $this->postJson('/api/v1/dossiers', ['title' => 'Solo título'], headersFor('admin'))
        ->assertStatus(422)
        ->assertJsonPath('details.0.field', 'producing_office')
        ->assertJsonCount(4, 'details');
});
