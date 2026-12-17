<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BookingEquipment extends Model
{
    use HasFactory;
    protected $table = 'booking_equipment';
    protected $fillable = ['booking_id', 'equipment_id', 'quantity', 'price_per_hour', 'subtotal'];
    protected function casts(): array { return ['quantity' => 'integer', 'price_per_hour' => 'integer', 'subtotal' => 'integer']; }
    
    public function booking() { return $this->belongsTo(Booking::class); }
    public function equipment() { return $this->belongsTo(Equipment::class); }
}
