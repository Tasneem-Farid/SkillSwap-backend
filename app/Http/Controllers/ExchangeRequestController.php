<?php

namespace App\Http\Controllers;

use App\Models\ExchangeRequest;
use App\Models\Notification;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExchangeRequestController extends Controller
{
    // عرض طلبات التبادل الخاصة بالمستخدم
    public function index()
    {
        $userId = Auth::id();

        $requests = ExchangeRequest::with([
            'sender:id,name',
            'receiver:id,name',
            'requestedSkill',
            'offeredSkill',
        ])
            ->where(function ($query) use ($userId) {
                $query->where('sender_id', $userId)
                    ->orWhere('receiver_id', $userId);
            })
            ->latest()
            ->get();

        return response()->json([
            'requests' => $requests,
        ]);
    }

    // إرسال طلب تبادل جديد
    public function store(Request $request)
    {
        $validated = $request->validate([
            'requested_skill_id' => [
                'required',
                'exists:skills,id',
            ],
            'offered_skill_id' => [
                'required',
                'exists:skills,id',
                'different:requested_skill_id',
            ],
        ]);

        $senderId = Auth::id();

        $requestedSkill = Skill::findOrFail(
            $validated['requested_skill_id']
        );

        $offeredSkill = Skill::findOrFail(
            $validated['offered_skill_id']
        );

        // منع طلب مهارة يملكها المستخدم نفسه
        if ($requestedSkill->user_id == $senderId) {
            return response()->json([
                'message' => 'لا يمكنك طلب تبادل مهارة تملكها.',
            ], 422);
        }

        // التأكد أن المهارة المعروضة ملك للمستخدم المرسل
        if ($offeredSkill->user_id != $senderId) {
            return response()->json([
                'message' => 'يجب أن تكون المهارة المعروضة ملكك.',
            ], 403);
        }

        // منع التبادل بين مهارات المستخدم نفسه
        if ($requestedSkill->user_id == $offeredSkill->user_id) {
            return response()->json([
                'message' => 'لا يمكن إرسال طلب تبادل بين مهارات المستخدم نفسه.',
            ], 422);
        }

        // منع تكرار طلب قيد الانتظار لنفس المهارة
        $existingRequest = ExchangeRequest::where(
            'sender_id',
            $senderId
        )
            ->where(
                'requested_skill_id',
                $requestedSkill->id
            )
            ->where('status', 'pending')
            ->exists();

        if ($existingRequest) {
            return response()->json([
                'message' => 'لديك طلب تبادل قيد الانتظار لهذه المهارة بالفعل.',
            ], 422);
        }

        // إنشاء الطلب والإشعار داخل معاملة واحدة
        $exchangeRequest = DB::transaction(function () use (
            $senderId,
            $requestedSkill,
            $offeredSkill
        ) {
            $newRequest = ExchangeRequest::create([
                'sender_id' => $senderId,
                'receiver_id' => $requestedSkill->user_id,
                'requested_skill_id' => $requestedSkill->id,
                'offered_skill_id' => $offeredSkill->id,
                'status' => 'pending',
            ]);

            Notification::create([
                'user_id' => $requestedSkill->user_id,
                'title' => 'طلب تبادل جديد',
                'message' => 'لديك طلب جديد لتبادل المهارات.',
                'type' => 'new-request',
                'request_id' => $newRequest->id,
                'is_read' => false,
            ]);

            return $newRequest;
        });

        return response()->json([
            'message' => 'تم إرسال طلب التبادل بنجاح.',
            'request' => $exchangeRequest->load([
                'sender:id,name',
                'receiver:id,name',
                'requestedSkill',
                'offeredSkill',
            ]),
        ], 201);
    }

    // قبول أو رفض طلب التبادل
    public function updateStatus(
        Request $request,
        ExchangeRequest $exchangeRequest
    ) {
        $validated = $request->validate([
            'status' => [
                'required',
                'in:accepted,rejected',
            ],
        ]);

        // التأكد أن المستخدم هو صاحب الطلب المستلم
        if ($exchangeRequest->receiver_id != Auth::id()) {
            return response()->json([
                'message' => 'غير مسموح لك بتحديث هذا الطلب.',
            ], 403);
        }

        // التأكد أن الطلب لم تتم معالجته مسبقًا
        if ($exchangeRequest->status !== 'pending') {
            return response()->json([
                'message' => 'تمت معالجة هذا الطلب مسبقًا.',
            ], 422);
        }

        DB::transaction(function () use (
            $exchangeRequest,
            $validated
        ) {
            $exchangeRequest->update([
                'status' => $validated['status'],
            ]);

            Notification::create([
                'user_id' => $exchangeRequest->sender_id,

                'title' => $validated['status'] === 'accepted'
                    ? 'تم قبول طلبك'
                    : 'تم رفض طلبك',

                'message' => $validated['status'] === 'accepted'
                    ? 'تمت الموافقة على طلب تبادل المهارات.'
                    : 'لم تتم الموافقة على طلب تبادل المهارات.',

                'type' => $validated['status'] === 'accepted'
                    ? 'request-accepted'
                    : 'request-rejected',

                'request_id' => $exchangeRequest->id,
                'is_read' => false,
            ]);
        });

        return response()->json([
            'message' => 'تم تحديث حالة الطلب بنجاح.',
            'request' => $exchangeRequest->fresh()->load([
                'sender:id,name',
                'receiver:id,name',
                'requestedSkill',
                'offeredSkill',
            ]),
        ]);
    }
}
