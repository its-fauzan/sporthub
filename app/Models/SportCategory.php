<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SportCategory extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'description', 'image'];
    
    public function courts() { return $this->hasMany(Court::class); }
    public function equipment() { return $this->hasMany(Equipment::class); }
}
