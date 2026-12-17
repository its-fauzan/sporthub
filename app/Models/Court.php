<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Court extends Model
{
    use HasFactory;
    protected $fillable = ['sport_category_id', 'name', 'description', 'type', 'image', 'price_per_hour', 'opening_time', 'closing_time', 'is_active'];
    protected function casts(): array { return ['price_per_hour' => 'integer', 'is_active' => 'boolean']; }
    
    public function sportCategory() { return $this->belongsTo(SportCategory::class); }
    public function facilities() { return $this->belongsToMany(Facility::class, 'court_facility'); }
    public function bookings() { return $this->hasMany(Booking::class); }
    public function blockedSchedules() { return $this->hasMany(BlockedSchedule::class); }
}
