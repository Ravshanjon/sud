<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ScoreActivity extends Model
{
    protected $table = 'score_activity';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    protected $fillable = [
        'id',
        'proceeding_id',
        'judge_id',
        'stage',
        'delta',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'delta' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($m) {
            if (empty($m->id)) $m->id = (string)Str::uuid();
        });
    }

    public static function writeScoreActivity(Proceeding $proc, string $stage, int $delta, array $meta = []): void
    {
        ScoreActivity::updateOrCreate(
            [
                'proceeding_id' => $proc->id,
                'stage' => $stage,   // MUHIM!
            ],
            [
                'delta' => $delta,
                'meta' => $meta,
            ]
        );
    }

    public function judge()
    {
        return $this->belongsTo(Judges::class,'judge_id');
    }

    public function proceeding()
    {
        return $this->belongsTo(Proceeding::class);
    }


}
