<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalExamRequestItem extends Model
{
    protected $fillable = [
        'medical_exam_request_id',
        'exam_category',
        'exam_name',
        'instructions',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(
            MedicalExamRequest::class,
            'medical_exam_request_id'
        );
    }
}
