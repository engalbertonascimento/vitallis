<?php

namespace Tests\Unit;

use App\Services\PrescriptionDuration;
use PHPUnit\Framework\TestCase;

final class PrescriptionDurationTest extends TestCase
{
    public function test_explicit_presets_and_custom_durations(): void
    {
        foreach (array_merge(PrescriptionDuration::PRESETS,['1 hora','2 horas','1 semana','4 semanas','1 mês','2 meses','9999 dias']) as $value)
            self::assertTrue(PrescriptionDuration::valid($value),$value);
    }
    public function test_invalid_and_ambiguous_durations_are_rejected(): void
    {
        foreach ([null,'','custom','Se necessário','0 dias','-1 dia','1.5 dias','1 dias','2 mês','10000 dias','7 dias depois',[],7] as $value)
            self::assertFalse(PrescriptionDuration::valid($value));
    }
}
