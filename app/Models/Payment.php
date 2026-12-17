<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payment extends Model
{
    use HasFactory;
    protected $fillable = ['booking_id', 'order_id', 'transaction_id', 'snap_token', 'payment_type', 'payment_method', 'amount', 'status', 'paid_at', 'received_by', 'refund_amount', 'refunded_at', 'refund_notes'];
    protected $hidden = ['snap_token'];
    protected function casts(): array { return ['amount' => 'integer', 'refund_amount' => 'integer', 'paid_at' => 'datetime', 'refunded_at' => 'datetime']; }
    
    public function booking() { return $this->belongsTo(Booking::class); }
    public function receiver() { return $this->belongsTo(User::class, 'received_by'); }
}
