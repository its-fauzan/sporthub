<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Facility extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'description', 'icon'];
    
    public function courts() { return $this->belongsToMany(Court::class, 'court_facility'); }
}
