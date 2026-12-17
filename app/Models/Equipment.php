<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Equipment extends Model
{
    use HasFactory;
    protected $table = 'equipment';
    protected $fillable = ['sport_category_id', 'name', 'description', 'image', 'stock', 'price_per_hour', 'is_active'];
    protected function casts(): array { return ['stock' => 'integer', 'price_per_hour' => 'integer', 'is_active' => 'boolean']; }
    
    public function sportCategory() { return $this->belongsTo(SportCategory::class); }
    public function bookingEquipment() { return $this->hasMany(BookingEquipment::class); }
}
