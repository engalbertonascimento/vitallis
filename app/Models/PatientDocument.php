<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientDocument extends Model
{
    // No automatic mass assignment. Future service must explicitly populate validated fields.
    protected $guarded = ['*'];
    protected $hidden = ['storage_disk', 'file_path', 'checksum_sha256'];
    protected $casts = [
        'document_date' => 'date',
        'file_size' => 'integer',
        'inactivated_at' => 'datetime',
    ];

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function network(): BelongsTo { return $this->belongsTo(Network::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by_user_id'); }
    public function inactivatedBy(): BelongsTo { return $this->belongsTo(User::class, 'inactivated_by_user_id'); }
    public function events(): HasMany { return $this->hasMany(PatientDocumentEvent::class); }
}
