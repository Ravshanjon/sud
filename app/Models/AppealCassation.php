<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AppealCassation extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $casts = [
        'heard_at' => 'date:Y-m-d',
    ];

    public function judges(): BelongsToMany
    {
        return $this->belongsToMany(Judges::class, 'appeal_cassation_judge', 'appeal_cassation_id', 'judge_id')
            ->withPivot(['applied_score', 'role', 'weight'])
            ->withTimestamps();
    }

    protected $fillable = [

        'proceeding_id', 'kind', 'heard_at', 'region_id', 'instance_id', 'reason_id',
        'judge_a_id', 'judge_b_id', 'judge_c_id', 'rapporteur_judge_id', 'applied_score',
    ];

    public function proceeding()
    {
        return $this->belongsTo(\App\Models\Proceeding::class);
    }

    public function region()
    {
        return $this->belongsTo(\App\Models\Regions::class, 'region_id');
    }

    public function reason()
    {
        return $this->belongsTo(\App\Models\Reason::class, 'reason_id');
    }

    public function instance()
    {
        return $this->belongsTo(\App\Models\Instance::class, 'instance_id');
    }

    public function judgeA()
    {
        return $this->belongsTo(\App\Models\Judges::class, 'judge_a_id');
    }

    public function judgeB()
    {
        return $this->belongsTo(\App\Models\Judges::class, 'judge_b_id');
    }

    public function judgeC()
    {
        return $this->belongsTo(\App\Models\Judges::class, 'judge_c_id');
    }

    public function rapporteur()
    {
        return $this->belongsTo(\App\Models\Judges::class, 'rapporteur_judge_id');
    }

    public function taftishOne()
    {
        return $this->hasOne(TaftishOne::class,
            'appeal_cassation_id');
    }

    public function taftishTwo()
    {
        // jadval nomi 'taftish_two', FK 'appeal_cassation_id'
        return $this->hasOne(TaftishTwo::class, 'appeal_cassation_id');
    }
    public function Presidency()
    {
        return $this->hasOne(Presidency::class);
    }


    protected static function booted(): void
    {
        static::creating(function ($m) {
            if (empty($m->id)) $m->id = (string)Str::uuid();
        });
        static::deleting(function ($model) {
            if ($model->proceeding_id) {
                $proc = Proceeding::find($model->proceeding_id);
                if ($proc) \App\Services\ProceedingScoring::deleteStage($proc, 'ac');
            }
        });
    }
    public function getAutoRefundAtDisplayAttribute(): ?string
    {
        return $this->auto_refund_at ? Carbon::parse($this->auto_refund_at)->format('Y-m-d') : null;
    }
    public function panelJudges(): array
    {
        return array_filter([
            $this->judge_a_id,
            $this->judge_b_id,
            $this->judge_c_id,
        ]);
    }
}
