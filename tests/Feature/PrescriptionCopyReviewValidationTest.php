<?php

namespace Tests\Feature;

use App\Services\PrescriptionCopy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class PrescriptionCopyReviewValidationTest extends TestCase
{
    private function validator(array $data)
    {
        $request=Request::create('/','POST',$data);
        return Validator::make($request->all(),[
            'copied_from_prescription_id'=>['nullable','integer','min:1'],
            'copy_reviewed'=>PrescriptionCopy::reviewRules($request->filled('copied_from_prescription_id')),
        ]);
    }

    public function test_new_prescription_does_not_require_copy_review(): void
    {
        foreach ([[],['copied_from_prescription_id'=>null],['copied_from_prescription_id'=>''],['copy_reviewed'=>'0']] as $data) {
            $v=$this->validator($data);
            $this->assertTrue($v->passes(),json_encode($v->errors()->toArray()));
            $this->assertArrayNotHasKey('copy_reviewed',$v->validated());
        }
    }

    public function test_copy_requires_explicit_review_confirmation(): void
    {
        foreach ([[],['copy_reviewed'=>null],['copy_reviewed'=>'0'],['copy_reviewed'=>false],['copy_reviewed'=>'no']] as $flag){
            $v=$this->validator(['copied_from_prescription_id'=>1]+$flag);
            $this->assertTrue($v->fails());
            $this->assertTrue($v->errors()->has('copy_reviewed'));
        }
        $v=$this->validator(['copied_from_prescription_id'=>1,'copy_reviewed'=>'1']);
        $this->assertTrue($v->passes());
        $this->assertSame('1',$v->validated()['copy_reviewed']);
    }
}
