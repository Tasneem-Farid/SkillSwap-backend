<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['skill_id', 'reporter_id', 'reason'])]
class Report extends Model
{
    // جدول البلاغات لا يستخدم created_at و updated_at
    public $timestamps = false;

    // المهارة التي تم تقديم بلاغ عليها
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    // المستخدم الذي قدّم البلاغ
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
