<?php

namespace App\Domain;

use App\Domain\Exception\BusinessRuleViolation;
use DateTimeImmutable;

/**
 * Loan item: one dossier inside a loan. Keeps FROZEN the title, filing number and category
 * from the moment of the loan (RN-4, article VIII). Only `returnedAt` changes.
 */
final class LoanItem
{
    public function __construct(
        public readonly string $id,
        public readonly string $dossierId,
        public readonly string $dossierTitle,
        public readonly string $filingNumber,
        public readonly string $categoryName,
        public readonly DateTimeImmutable $dueAt,
        private ?DateTimeImmutable $returnedAt = null,
    ) {}

    /** CA-07.2: returning an already returned item is 409 and never adds twice. */
    public function markReturned(DateTimeImmutable $at): void
    {
        if ($this->returnedAt !== null) {
            throw BusinessRuleViolation::itemAlreadyReturned();
        }
        $this->returnedAt = $at;
    }

    public function returnedAt(): ?DateTimeImmutable
    {
        return $this->returnedAt;
    }

    public function isReturned(): bool
    {
        return $this->returnedAt !== null;
    }

    public function isOverdue(DateTimeImmutable $now): bool
    {
        return $this->returnedAt === null && $this->dueAt < $now;
    }

    /** Days late (HU-09): counts every started day after the due date. 0 when not overdue. */
    public function daysLate(DateTimeImmutable $now): int
    {
        if (! $this->isOverdue($now)) {
            return 0;
        }

        return (int) ceil(($now->getTimestamp() - $this->dueAt->getTimestamp()) / 86400);
    }
}
