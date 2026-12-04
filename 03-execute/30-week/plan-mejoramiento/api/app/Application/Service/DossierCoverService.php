<?php

namespace App\Application\Service;

use App\Application\Port\CoverStorage;
use App\Application\Port\DossierRepository;
use App\Domain\Dossier;
use App\Domain\Exception\BusinessRuleViolation;

/** HU-03 · Scanned cover (CA-03.4): JPG or PNG up to 2 MB, stored under an opaque key. */
final class DossierCoverService
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

    public function __construct(
        private readonly DossierRepository $dossiers,
        private readonly CoverStorage $storage,
    ) {}

    /** `$detectedMime` is detected by the HTTP adapter from the file CONTENT, not from its extension. */
    public function upload(string $id, string $bytes, string $detectedMime): Dossier
    {
        $dossier = $this->dossiers->findActive($id) ?? throw BusinessRuleViolation::notFound('el expediente');
        if (! isset(self::EXTENSIONS[$detectedMime])) {
            throw BusinessRuleViolation::validation('file', 'solo se aceptan imágenes JPG o PNG');
        }
        if (strlen($bytes) > self::MAX_BYTES) {
            throw BusinessRuleViolation::validation('file', 'la carátula no puede pesar más de 2 MB');
        }

        $oldKey = $dossier->coverKey();
        $dossier->setCoverKey($this->storage->put($bytes, self::EXTENSIONS[$detectedMime]));
        $this->dossiers->saveCoverKey($dossier);
        if ($oldKey !== null) {
            $this->storage->delete($oldKey);
        }

        return $dossier;
    }

    /** @return array{bytes: string, mime: string} */
    public function get(string $id): array
    {
        $dossier = $this->dossiers->findActive($id) ?? throw BusinessRuleViolation::notFound('el expediente');
        $key = $dossier->coverKey();
        $bytes = $key !== null ? $this->storage->get($key) : null;
        if ($key === null || $bytes === null) {
            throw BusinessRuleViolation::notFound('la carátula');
        }

        return ['bytes' => $bytes, 'mime' => str_ends_with($key, '.png') ? 'image/png' : 'image/jpeg'];
    }

    /** Mandatory order (data-model §7): first clear cover_key and save; then delete the binary. */
    public function remove(string $id): void
    {
        $dossier = $this->dossiers->findActive($id) ?? throw BusinessRuleViolation::notFound('el expediente');
        $oldKey = $dossier->coverKey();
        if ($oldKey === null) {
            return;
        }
        $dossier->setCoverKey(null);
        $this->dossiers->saveCoverKey($dossier);
        $this->storage->delete($oldKey);
    }
}
