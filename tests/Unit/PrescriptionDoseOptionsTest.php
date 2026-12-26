<?php
namespace Tests\Unit;

use App\Services\PrescriptionDoseOptions as Doses;
use PHPUnit\Framework\TestCase;

final class PrescriptionDoseOptionsTest extends TestCase
{
    public function test_normalizes_configured_values_without_generating_doses(): void
    {
        self::assertSame(['1','2.5','0.25'],Doses::normalize("01\n2,500;0.25"));
        self::assertSame(['1 QA','2,5 QA'],Doses::labels(['1','2.5'],'QA'));
        self::assertSame([],Doses::labels(['1'],null));
        self::assertSame([],Doses::labels(null,'QA'));
    }
    public function test_rejects_invalid_or_duplicate_values(): void
    {
        foreach (['0','-1','1 QA','1e3',"1\n1,0",['x'],[1],array_fill(0,41,'1')] as $bad) {
            try {Doses::normalize($bad);self::fail('Valor inválido aceito.');}
            catch (\InvalidArgumentException) {self::assertSame([],Doses::labels($bad,'QA'));}
        }
    }
}
