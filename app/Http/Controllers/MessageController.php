<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Attachment;
use App\Models\ExchangeRequest;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MessageController extends Controller
{
    // التحقق من صلاحية الوصول للمحادثة
    private function checkAccess(ExchangeRequest $exchangeRequest)
    {
        $userId = (int) auth()->id();

        if (
            (int) $exchangeRequest->sender_id !== $userId &&
            (int) $exchangeRequest->receiver_id !== $userId
        ) {
            abort(403, 'ليس لديك صلاحية الوصول إلى هذه المحادثة.');
        }

        if ($exchangeRequest->status !== 'accepted') {
            abort(403, 'لا يمكن فتح المحادثة قبل قبول طلب التبادل.');
        }
    }

    // إضافة رابط التحميل المحمي للمرفقات
    private function addAttachmentUrls($message)
    {
        foreach ($message->attachments as $attachment) {
            $attachment->setAttribute(
                'download_url',
                url('/api/attachments/' . $attachment->id . '/download')
            );
        }

        return $message;
    }

    // جلب رسائل المحادثة
    public function index(ExchangeRequest $exchangeRequest)
    {
        $this->checkAccess($exchangeRequest);

        $messages = Message::where('request_id', $exchangeRequest->id)
            ->with([
                'sender:id,name',
                'attachments'
            ])
            ->orderBy('created_at', 'asc')
            ->get();

        $messages->each(function ($message) {
            $this->addAttachmentUrls($message);
        });

        return response()->json([
            'messages' => $messages
        ]);
    }

    // إرسال رسالة أو مرفقات
    public function store(Request $request, ExchangeRequest $exchangeRequest)
    {
        $this->checkAccess($exchangeRequest);

        $validated = $request->validate([
            'content' => 'nullable|string|max:5000',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => [
                'file',
               'max:2048',
                'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt'
            ],
        ]);

        $files = $request->file('attachments', []);
        $content = trim($validated['content'] ?? '');

        if ($content === '' && count($files) === 0) {
            return response()->json([
                'message' => 'اكتبي رسالة أو أرفقي ملفًا قبل الإرسال.'
            ], 422);
        }

        $sender = $request->user();

        $receiverId = (int) $exchangeRequest->sender_id === (int) $sender->id
            ? $exchangeRequest->receiver_id
            : $exchangeRequest->sender_id;

        $message = DB::transaction(function () use (
            $exchangeRequest,
            $sender,
            $receiverId,
            $content,
            $files
        ) {
            $message = Message::create([
                'request_id' => $exchangeRequest->id,
                'sender_id' => $sender->id,
                'content' => $content !== '' ? $content : null,
            ]);

            foreach ($files as $file) {
                // حفظ الملف في التخزين الخاص
                $path = $file->store(
                    'messages/' . $exchangeRequest->id,
                    'local'
                );

                Attachment::create([
                    'message_id' => $message->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            Notification::create([
                'user_id' => $receiverId,
                'title' => 'رسالة جديدة',
                'message' => $sender->name . ' أرسل لك رسالة جديدة.',
                'type' => 'message',
                'request_id' => $exchangeRequest->id,
                'is_read' => false,
            ]);

            return $message;
        });

        $message->load([
            'sender:id,name',
            'attachments'
        ]);

        $this->addAttachmentUrls($message);

        return response()->json([
            'message' => 'تم إرسال الرسالة بنجاح.',
            'data' => $message,
        ], 201);
    }

    // تحميل المرفق بعد التحقق من الصلاحيات
    public function download(Attachment $attachment)
    {
        $attachment->load('message.exchangeRequest');

        $message = $attachment->message;

        if (!$message || !$message->exchangeRequest) {
            abort(404, 'الملف غير موجود.');
        }

        $this->checkAccess($message->exchangeRequest);

        $disk = Storage::disk('local');

        if (!$disk->exists($attachment->file_path)) {
            abort(404, 'الملف غير موجود في التخزين الخاص.');
        }

        return $disk->download(
            $attachment->file_path,
            $attachment->file_name
        );
    }
}
