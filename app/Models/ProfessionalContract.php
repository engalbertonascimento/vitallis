<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfessionalContract extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'network_id', 'unit_id', 'contract_type', 'employee_number',
        'job_title', 'cbo', 'cnpj', 'legal_name', 'starts_at', 'ends_at', 'notes', 'active',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'active' => 'boolean'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function network(): BelongsTo { return $this->belongsTo(Network::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
}
