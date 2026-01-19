<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class TaftishTwo extends Model
{
    use HasFactory;
    public $incrementing = false;
    protected $keyType   = 'string';
    protected $table = 'taftish_two';

    protected $fillable = [
        'proceeding_id',
        'appeal_cassation_id',
        'decided_at',
        'fi_instance_id',
        'fi_reason_id',

        't1_instance_id',
        't1_reason_id',

        'ac_instance_id',
        'ac_reason_id',

        't2_judge_a_id',
        't2_judge_b_id',
        't2_judge_c_id',

        'file_path',
    ];

    protected $casts = [
        'decided_at' => 'date',
    ];

    // Relationships
    public function proceeding()
    {
        return $this->belongsTo(Proceeding::class);
    }

    public function appealCassation()
    {
        return $this->belongsTo(\App\Models\AppealCassation::class, 'appeal_cassation_id');
    }

    public function taftishOne()
    {
        return $this->belongsTo(TaftishOne::class);
    }

    // Helpful (ixtiyoriy)
    public function acInstance()
    {
        return $this->belongsTo(Instance::class, 'ac_instance_id');
    }

    public function acReason()
    {
        return $this->belongsTo(Reason::class, 'ac_reason_id');
    }

    public function fiInstance()
    {
        return $this->belongsTo(Instance::class, 'fi_instance_id');
    }

    public function fiReason()
    {
        return $this->belongsTo(Reason::class, 'fi_reason_id');
    }

    public function t1Taf()
    {
        return $this->belongsTo(Reason::class, 't1_reason_id');
    }

    public function judgeA()
    {
        return $this->belongsTo(Judges::class, 'judge_a_id');
    }

    public function judgeB()
    {
        return $this->belongsTo(Judges::class, 'judge_b_id');
    }

    public function judgeC()
    {
        return $this->belongsTo(Judges::class, 'judge_c_id');
    }

    public function rapporteurJudge()
    {
        return $this->belongsTo(Judges::class, 'rapporteur_judge_id');
    }
    protected static function booted()
    {
        static::creating(function ($model) {
            if (! $model->id) {
                $model->id = (string) Str::uuid();
            }
        });
    }
    public function panelJudges(): array
    {
        return array_filter([
            $this->t2_judge_a_id,
            $this->t2_judge_b_id,
            $this->t2_judge_c_id,
        ]);
    }
}
