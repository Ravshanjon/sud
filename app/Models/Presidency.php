<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presidency extends Model
{
    protected $table = 'taftish_presidencies';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'proceeding_id',
        'appeal_cassation_id',
        'taftish_two_id',
        'judge_id',
        'ac_instance_id',
        'ac_reason_id',
        't1_instance_id',
        't1_reason_id',
        't2_instance_id',
        't2_reason_id',
        'ac_applied_score',
        'fi_instance_id',
        'fi_reason_id',
        'fi_refund_score',
        'presidencies_decided_at',
        'file_path',
    ];

    protected $casts = [
        'presidencies_decided_at' => 'date',
        'ac_applied_score' => 'integer',
        'fi_refund_score' => 'integer',
    ];

    // --- Relations ---
    public function proceeding(): BelongsTo
    {
        return $this->belongsTo(Proceeding::class);
    }

    public function appealCassation(): BelongsTo
    {
        return $this->belongsTo(AppealCassation::class);
    }

    // Eslatma: agar jadval nomi 'taftish_two' bo‘lsa — alohida model nomi va $table ni moslang
    public function taftishTwo(): BelongsTo
    {
        return $this->belongsTo(TaftishTwo::class);
    }

    public function judge(): BelongsTo
    {
        return $this->belongsTo(Judges::class, 'judge_id');
    }

    public function instance(): BelongsTo
    {
        return $this->belongsTo(Instance::class, 'ac_instance_id');
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(Reason::class, 'ac_reason_id');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (!$model->id) {
                $model->id = (string)\Illuminate\Support\Str::uuid();
            }
        });
    }
}
