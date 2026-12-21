<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Skill extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category',
        'level',
        'image',
        'status',
    ];

    // المستخدم الذي أضاف المهارة
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // طلبات التبادل التي ظهرت فيها المهارة كمهارة مطلوبة
    public function requestedInExchangeRequests(): HasMany
    {
        return $this->hasMany(ExchangeRequest::class, 'requested_skill_id');
    }

    // طلبات التبادل التي ظهرت فيها المهارة كمهارة معروضة
    public function offeredInExchangeRequests(): HasMany
    {
        return $this->hasMany(ExchangeRequest::class, 'offered_skill_id');
    }

    // البلاغات المقدمة على هذه المهارة
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
