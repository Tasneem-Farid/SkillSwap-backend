<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    // عرض إشعارات المستخدم المسجل
    public function index()
    {
        $notifications = Notification::where('user_id', Auth::id())
            ->latest()
            ->get();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $notifications->where('is_read', false)->count(),
        ]);
    }

    // تحديد إشعار واحد كمقروء
    public function markAsRead(Notification $notification)
    {
        if ($notification->user_id != Auth::id()) {
            return response()->json([
                'message' => 'غير مسموح لك بتعديل هذا الإشعار.',
            ], 403);
        }

        $notification->update([
            'is_read' => true,
        ]);

        return response()->json([
            'message' => 'تم تحديد الإشعار كمقروء.',
            'notification' => $notification,
        ]);
    }

    // تحديد جميع إشعارات المستخدم كمقروءة
    public function markAllAsRead()
    {
        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update([
                'is_read' => true,
            ]);

        return response()->json([
            'message' => 'تم تحديد جميع الإشعارات كمقروءة.',
        ]);
    }

    // حذف إشعار
    public function destroy(Notification $notification)
    {
        if ($notification->user_id != Auth::id()) {
            return response()->json([
                'message' => 'غير مسموح لك بحذف هذا الإشعار.',
            ], 403);
        }

        $notification->delete();

        return response()->json([
            'message' => 'تم حذف الإشعار بنجاح.',
        ]);
    }
}
