<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'request_id',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    // المستخدم الذي يستقبل الإشعار
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // طلب التبادل المرتبط بالإشعار
    public function exchangeRequest(): BelongsTo
    {
        return $this->belongsTo(ExchangeRequest::class, 'request_id');
    }
}
