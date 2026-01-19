<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AppealCassationPanel extends Model
{
    use HasUuids;

    protected $fillable = [
        'id',
        'appeal_cassation_id',
        'judge_id',
        'is_rapporteur',
        'weight',
    ];

    public function appealCassation()
    {
        return $this->belongsTo(AppealCassation::class);
    }

    public function judge()
    {
        return $this->belongsTo(Judges::class);
    }
    public function region()
    {
        return $this->belongsTo(Regions::class, 'region_id');
    }
}
