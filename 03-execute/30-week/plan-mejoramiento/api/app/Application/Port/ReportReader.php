<?php

namespace App\Application\Port;

use App\Domain\ValueObject\DateRange;

/** Report read port (ADR-004): one aggregate query over the frozen values. */
interface ReportReader
{
    /** @return list<array{dossier_id: string, dossier_title: string, filing_number: string, category_name: string, times_requested: int}> */
    public function mostRequested(DateRange $range): array;
}
