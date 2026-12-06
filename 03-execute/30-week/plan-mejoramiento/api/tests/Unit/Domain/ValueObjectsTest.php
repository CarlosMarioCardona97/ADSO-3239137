<?php

use App\Domain\Exception\BusinessRuleViolation;
use App\Domain\ValueObject\DateRange;
use App\Domain\ValueObject\FilingNumber;
use App\Domain\ValueObject\Quantity;

// T-03 · Value objects: filing number AAAA-NNNNNN, quantity > 0, end >= start.

it('accepts a filing number with the AAAA-NNNNNN format and trims it', function () {
    expect(FilingNumber::fromString(' 2024-000153 ')->value)->toBe('2024-000153');
});

it('rejects filing numbers with an invalid format', function (string $raw) {
    FilingNumber::fromString($raw);
})->with(['2024-153', '24-000153', '2024000153', 'ABCD-000153', ''])
    ->throws(BusinessRuleViolation::class);

it('rejects quantities lower than 1', function (int $value) {
    Quantity::of($value);
})->with([0, -3])->throws(BusinessRuleViolation::class);

it('accepts quantities from 1', function () {
    expect(Quantity::of(1)->value)->toBe(1);
});

it('rejects a range whose end is before its start with INVALID_DATE_RANGE', function () {
    try {
        DateRange::fromDates('2026-11-10', '2026-11-01');
        $this->fail('It should have thrown the exception');
    } catch (BusinessRuleViolation $e) {
        expect($e->errorCode)->toBe('INVALID_DATE_RANGE');
    }
});

it('treats the end of the range as inclusive', function () {
    $range = DateRange::fromDates('2026-11-01', '2026-11-01');
    expect($range->toExclusive()->format('Y-m-d'))->toBe('2026-11-02');
});

it('rejects dates that are not AAAA-MM-DD', function () {
    DateRange::fromDates('2026-13-01', '2026-11-30');
})->throws(BusinessRuleViolation::class);
