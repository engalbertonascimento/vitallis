<?php

namespace Tests\Unit;

use App\Services\PrescriptionCopy;
use PHPUnit\Framework\TestCase;

final class PrescriptionCopyTest extends TestCase
{
    private function item(array $overrides = []): object
    {
        return (object)($overrides + [
            'medication_name'=>'[DEMO] QA','presentation'=>'Simulação','dose'=>'QA',
            'route'=>'Via QA','frequency'=>'Frequência QA','duration'=>'QA','instructions'=>'QA',
            'pharmacy_medication_id'=>1,'authorized_quantity'=>'2.000','authorized_unit'=>'un',
        ]);
    }
    private function catalog(): array
    {
        return [1=>['name'=>'[DEMO] QA','presentation'=>'Simulação','unit'=>'un',
            'dose_options'=>['QA'],'routes'=>['Via QA'],'frequencies'=>['Frequência QA'],'fingerprint'=>str_repeat('a',64)]];
    }
    public function test_copies_clinical_fields_without_identity_or_signature(): void
    {
        $item=$this->item(['id'=>123,'medical_prescription_id'=>99,'signed_at'=>'original','created_at'=>'original']);
        $r=PrescriptionCopy::payload('registered',[$item],'Orientações QA',$this->catalog());
        $this->assertNull($r['blocked']);
        $this->assertSame('QA',$r['items'][0]['dose']);
        $this->assertSame('2.000',$r['items'][0]['authorized_quantity']);
        $this->assertSame(str_repeat('a',64),$r['items'][0]['catalog_fingerprint']);
        foreach(['id','medical_prescription_id','signed_at','created_at','authorized_unit'] as $key)
            $this->assertArrayNotHasKey($key,$r['items'][0]);
        $this->assertSame(99,$item->medical_prescription_id);
        $this->assertSame('Orientações QA',$r['general_instructions']);
    }
    public function test_never_silently_copies_unavailable_or_changed_catalog_items(): void
    {
        $this->assertNotNull(PrescriptionCopy::payload('registered',[$this->item()],null,[])['blocked']);
        foreach([['dose'=>'Outra'],['presentation'=>'Outra apresentação'],['authorized_unit'=>'Outra'],['route'=>'Outra'],['frequency'=>'Outra'],['authorized_quantity'=>'0']] as $change)
            $this->assertNotNull(PrescriptionCopy::payload('registered',[$this->item($change)],null,$this->catalog())['blocked']);
        $this->assertSame([],PrescriptionCopy::payload('registered',[$this->item()],null,[])['items']);
    }
    public function test_source_must_be_registered_and_in_limits(): void
    {
        foreach(['draft','cancelled','completed','submitted'] as $status)
            $this->assertNotNull(PrescriptionCopy::payload($status,[$this->item()],null,$this->catalog())['blocked']);
        $this->assertNotNull(PrescriptionCopy::payload('registered',[],null,[])['blocked']);
        $this->assertNotNull(PrescriptionCopy::payload('registered',array_fill(0,31,$this->item()),null,$this->catalog())['blocked']);
    }
    public function test_external_copy_does_not_authorize_dispensing(): void
    {
        $r=PrescriptionCopy::payload('registered',[$this->item(['pharmacy_medication_id'=>null])],null,[]);
        $this->assertNull($r['blocked']);
        $this->assertArrayNotHasKey('pharmacy_medication_id',$r['items'][0]);
        $this->assertArrayNotHasKey('authorized_quantity',$r['items'][0]);
    }
}
