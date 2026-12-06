<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// T-15 · CA-03.4: JPG/PNG cover up to 2 MB, opaque key, null without cover, type validated by content.

/** Valid 1x1 PNG padded to the requested size (the extra bytes do not change the detected type). */
function pngOfSize(int $bytes): UploadedFile
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent('caratula.png', str_pad($png, $bytes, "\0"));
}

beforeEach(function () {
    Storage::fake('local');
    $this->admin = headersFor('admin');
    $this->dossier = createDossier($this->admin, '2025-000200');
});

it('starts without a cover: cover_key is null, never an empty string', function () {
    expect($this->dossier['cover_key'])->toBeNull();
    $this->getJson("/api/v1/dossiers/{$this->dossier['id']}/cover", $this->admin)->assertNotFound();
});

it('accepts a 2 MB PNG and stores an opaque key', function () {
    $response = $this->put("/api/v1/dossiers/{$this->dossier['id']}/cover", ['file' => pngOfSize(2 * 1024 * 1024)], $this->admin)
        ->assertOk();

    $key = $response->json('cover_key');
    expect($key)->toMatch('/^[0-9a-f-]{36}\.png$/')->and($key)->not->toContain('/');

    $this->get("/api/v1/dossiers/{$this->dossier['id']}/cover", $this->admin)
        ->assertOk()->assertHeader('Content-Type', 'image/png');
});

it('rejects more than 2 MB and files that are not images even if named .png', function () {
    $this->put("/api/v1/dossiers/{$this->dossier['id']}/cover", ['file' => pngOfSize(3 * 1024 * 1024)], $this->admin)
        ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_ERROR');

    $fake = UploadedFile::fake()->createWithContent('falsa.png', 'esto es texto, no una imagen');
    $this->put("/api/v1/dossiers/{$this->dossier['id']}/cover", ['file' => $fake], $this->admin)
        ->assertStatus(422)->assertJsonPath('details.0.field', 'file');
});

it('removes the cover: first clears the key and then deletes the file', function () {
    $key = $this->put("/api/v1/dossiers/{$this->dossier['id']}/cover", ['file' => pngOfSize(1024)], $this->admin)->json('cover_key');
    Storage::disk('local')->assertExists("covers/{$key}");

    $this->deleteJson("/api/v1/dossiers/{$this->dossier['id']}/cover", [], $this->admin)->assertNoContent();

    $this->getJson("/api/v1/dossiers/{$this->dossier['id']}", $this->admin)->assertJsonPath('cover_key', null);
    Storage::disk('local')->assertMissing("covers/{$key}");
});
