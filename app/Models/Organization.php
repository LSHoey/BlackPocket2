<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Organization extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['uuid', 'name', 'api_token', 'plan', 'timezone'];

    public function projects()
    {
        return $this->hasMany(Project::class);
    }
}
