<?php

namespace App\Application\Port;

use App\Application\Page;
use App\Domain\Dossier;

interface DossierRepository
{
    /** Q1: active only, partial text in title, producing office or filing number, ordered by title. */
    public function search(?string $text, ?string $categoryId, int $page, int $size): Page;

    /** Q2: null when it does not exist or was retired. */
    public function findActive(string $id): ?Dossier;

    /** Includes retired dossiers (needed to return old loans). */
    public function find(string $id): ?Dossier;

    /**
     * Q3: active dossiers in a batch.
     *
     * @param  list<string>  $ids
     * @return array<string, Dossier> keyed by id
     */
    public function findActiveMany(array $ids): array;

    public function filingNumberInUse(string $filingNumber): bool;

    public function hasOpenLoans(string $id): bool;

    public function add(Dossier $dossier): void;

    /** Saves title, producing office, category and total; adjusts available units in the database. */
    public function saveDetails(Dossier $dossier): void;

    public function saveCoverKey(Dossier $dossier): void;

    public function saveRetirement(Dossier $dossier): void;
}
