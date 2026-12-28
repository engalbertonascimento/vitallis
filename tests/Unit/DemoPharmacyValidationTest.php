<?php
namespace Tests\Unit;

use App\Services\DemoPharmacyValidation as QA;
use PHPUnit\Framework\TestCase;

final class DemoPharmacyValidationTest extends TestCase
{
    public function test_only_ten_exact_demo_products_can_match(): void
    {
        foreach(range(17,26) as $n){
            $r=(object)['network_id'=>1,'code'=>'VTDEMO-F01-MED-'.$n,'name'=>'[DEMO] Produto fictício '.$n.' — NÃO UTILIZAR',
                'trade_name'=>'[DEMO] Simulação QA '.$n,'presentation'=>'Embalagem simulada — sem uso clínico'];
            $this->assertTrue(QA::isFixtureIdentity($r));
            foreach(['network_id'=>2,'code'=>'VTDEMO-F01-MED-27','name'=>'Medicamento real','presentation'=>'Uso clínico','trade_name'=>'Produto'] as $key=>$value){
                $wrong=clone $r;$wrong->$key=$value;$this->assertFalse(QA::isFixtureIdentity($wrong));
            }
        }
    }
}
