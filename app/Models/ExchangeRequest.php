<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExchangeRequest extends Model
{
    protected $fillable = [
        'sender_id',
        'receiver_id',
        'requested_skill_id',
        'offered_skill_id',
        'status',
    ];

    // المستخدم الذي أرسل طلب التبادل
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    // المستخدم الذي استقبل طلب التبادل
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    // المهارة التي يريد صاحب الطلب تعلمها
    public function requestedSkill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'requested_skill_id');
    }

    // المهارة التي يعرضها صاحب الطلب
    public function offeredSkill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'offered_skill_id');
    }

    // الرسائل المرتبطة بطلب التبادل
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'request_id');
    }

    // الإشعارات المرتبطة بطلب التبادل
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'request_id');
    }
}
