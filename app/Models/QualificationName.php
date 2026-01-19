<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QualificationName extends Model
{
    public $table = 'qualification_names';
    public $fillable = ['name'];

    public function qualification()
    {
        return $this->hasMany(Qualification::class, 'qualification_name_id');
    }
}
