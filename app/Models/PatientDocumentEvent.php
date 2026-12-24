<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientDocumentEvent extends Model
{
    public $timestamps = false;
    protected $guarded = ['*'];
    protected $casts = ['metadata' => 'array', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(function () { throw new \LogicException('Eventos de auditoria nao podem ser alterados.'); });
        static::deleting(function () { throw new \LogicException('Eventos de auditoria nao podem ser excluidos.'); });
    }

    public function document(): BelongsTo { return $this->belongsTo(PatientDocument::class, 'patient_document_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_user_id'); }
    public function network(): BelongsTo { return $this->belongsTo(Network::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function role(): BelongsTo { return $this->belongsTo(Role::class, 'actor_role_id'); }
}
