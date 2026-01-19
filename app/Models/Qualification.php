<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Qualification extends Model
{
    protected $fillable = [
        'qualification_names_id',
        'judge_id',
        'date',
        'counter',
        'file'
    ];
    protected $table = 'qualification';

    public function qualificationNames()
    {
        return $this->belongsTo(QualificationName::class, 'qualification_names_id');
    }

    public function judge()
    {
        return $this->belongsTo(Judges::class);
    }
}
