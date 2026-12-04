<?php

namespace App\Application\Port;

use App\Application\Page;
use App\Domain\Dossier;
use App\Domain\Loan;
use App\Domain\LoanItem;
use DateTimeImmutable;

interface LoanRepository
{
    /**
     * Saves the loan and the units of its dossiers in ONE transaction, using the version token
     * (ADR-002). If another operator changed a dossier meanwhile, throws DOSSIER_NOT_AVAILABLE and saves nothing.
     *
     * @param  list<Dossier>  $dossiers
     */
    public function addWithDossiers(Loan $loan, array $dossiers): void;

    public function find(string $id): ?Loan;

    public function search(LoanFilter $filter, DateTimeImmutable $now): Page;

    /** Saves the return and adds the unit back in ONE transaction. If already returned: ITEM_ALREADY_RETURNED. */
    public function recordReturn(LoanItem $item, Dossier $dossier): void;

    /**
     * Q8: unreturned items whose due_at is before now.
     *
     * @return list<array{loan_id: string, item_id: string, dossier_title: string, filing_number: string, official_name: string, due_at: DateTimeImmutable}>
     */
    public function overdueItems(DateTimeImmutable $now): array;
}
