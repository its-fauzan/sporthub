<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Booking extends Model
{
    use HasFactory;
    protected $fillable = ['booking_code', 'user_id', 'court_id', 'created_by', 'customer_name', 'customer_phone', 'booking_date', 'start_time', 'end_time', 'duration', 'court_price', 'court_subtotal', 'equipment_subtotal', 'total_price', 'source', 'status', 'expires_at', 'notes'];
    protected function casts(): array { return ['booking_date' => 'date', 'expires_at' => 'datetime', 'duration' => 'integer', 'court_price' => 'integer', 'court_subtotal' => 'integer', 'equipment_subtotal' => 'integer', 'total_price' => 'integer']; }
    
    public function user() { return $this->belongsTo(User::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function court() { return $this->belongsTo(Court::class); }
    public function bookingEquipment() { return $this->hasMany(BookingEquipment::class); }
    public function payment() { return $this->hasOne(Payment::class); }
}
