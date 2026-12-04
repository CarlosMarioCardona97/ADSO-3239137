<?php

namespace App\Domain;

use App\Domain\Exception\BusinessRuleViolation;
use DateTimeImmutable;

/**
 * Loan: a completed fact, immutable except for returning its items (CA-06.7).
 * Protects: 1 to 3 items, no repeated dossier and a 5-day due date (RN-2).
 */
final class Loan
{
    public const LOAN_DAYS = 5;

    public const MAX_ITEMS = 3;

    /** @param list<LoanItem> $items */
    private function __construct(
        public readonly string $id,
        public readonly string $officialId,
        public readonly string $loanedByUserId,
        public readonly DateTimeImmutable $loanedAt,
        private array $items,
    ) {}

    public static function open(string $id, string $officialId, string $loanedByUserId, DateTimeImmutable $loanedAt): self
    {
        return new self($id, $officialId, $loanedByUserId, $loanedAt, []);
    }

    /** @param list<LoanItem> $items */
    public static function restore(string $id, string $officialId, string $loanedByUserId, DateTimeImmutable $loanedAt, array $items): self
    {
        return new self($id, $officialId, $loanedByUserId, $loanedAt, $items);
    }

    /**
     * Adds an item. Taking the unit and creating the item are ONE operation (architecture.md §3):
     * first Dossier::withdraw(), which fails when no units are left; then the item is frozen (CA-06.6).
     */
    public function addItem(string $itemId, Dossier $dossier): LoanItem
    {
        if (count($this->items) >= self::MAX_ITEMS) {
            throw BusinessRuleViolation::validation('items', 'un préstamo admite de 1 a 3 expedientes');
        }
        foreach ($this->items as $existing) {
            if ($existing->dossierId === $dossier->id) {
                throw BusinessRuleViolation::duplicateDossierInLoan($dossier->filingNumber->value);
            }
        }
        if (! $dossier->isActive()) {
            throw BusinessRuleViolation::notFound('el expediente');
        }

        $dossier->withdraw();

        $item = new LoanItem(
            $itemId,
            $dossier->id,
            $dossier->title(),
            $dossier->filingNumber->value,
            $dossier->categoryName(),
            $this->loanedAt->modify('+'.self::LOAN_DAYS.' days'),
        );
        $this->items[] = $item;

        return $item;
    }

    /** Returns ONE item (CA-07.1) and adds the unit back to the dossier only once (CA-07.2). */
    public function returnItem(string $itemId, Dossier $dossier, DateTimeImmutable $at): LoanItem
    {
        $item = $this->item($itemId);
        if ($item->dossierId !== $dossier->id) {
            throw new \LogicException('El expediente no corresponde a la línea.');
        }
        $item->markReturned($at);
        $dossier->restock();

        return $item;
    }

    public function item(string $itemId): LoanItem
    {
        foreach ($this->items as $item) {
            if ($item->id === $itemId) {
                return $item;
            }
        }
        throw BusinessRuleViolation::notFound('la línea del préstamo');
    }

    /** @return list<LoanItem> */
    public function items(): array
    {
        return $this->items;
    }

    /** CA-08.1 and CA-08.3: the status is computed from the items and the current instant; it is not stored. */
    public function status(DateTimeImmutable $now): LoanStatus
    {
        $pending = array_filter($this->items, fn (LoanItem $item) => ! $item->isReturned());
        if ($pending === []) {
            return LoanStatus::Closed;
        }
        foreach ($pending as $item) {
            if ($item->isOverdue($now)) {
                return LoanStatus::Overdue;
            }
        }

        return LoanStatus::Open;
    }
}
