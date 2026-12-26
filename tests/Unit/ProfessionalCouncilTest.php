<?php

namespace Tests\Unit;

use App\Services\ProfessionalCouncil as Council;
use PHPUnit\Framework\TestCase;

final class ProfessionalCouncilTest extends TestCase
{
    public function test_list_uses_canonical_codes_including_crf(): void
    {
        $options=array_column(Council::options(),'name','id');
        foreach(['CRM','COREN','CRF','CRO','CRP','CRN','CREFITO'] as $code)
            $this->assertArrayHasKey($code,$options);
        $this->assertSame('CRF — Farmácia',$options['CRF']);
        $this->assertTrue(Council::accepts(' crf '));
        $this->assertFalse(Council::accepts(''));
        $this->assertFalse(Council::accepts('ARBITRARIO'));
    }

    public function test_preserves_only_same_legacy_code(): void
    {
        $this->assertTrue(Council::accepts('LEGADO',' legado '));
        $this->assertFalse(Council::accepts('OUTRO','LEGADO'));
        $this->assertFalse(Council::accepts('LEGADO'));
    }
}
