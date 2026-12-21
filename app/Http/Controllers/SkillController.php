<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use App\Models\ExchangeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SkillController extends Controller
{
    // عرض جميع المهارات
    public function index()
    {
        $skills = Skill::with('user:id,name')
            ->latest()
            ->get();

        return response()->json([
            'skills' => $skills,
        ]);
    }

    // إضافة مهارة جديدة
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'string', 'max:255'],
            'level' => ['required', 'string', 'max:255'],
            'image_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $skill = Skill::create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        return response()->json([
            'message' => 'تمت إضافة المهارة بنجاح',
            'skill' => $skill->load('user:id,name'),
        ], 201);
    }

    // عرض مهارة محددة
    public function show(Skill $skill)
    {
        return response()->json([
            'skill' => $skill->load('user:id,name'),
        ]);
    }

    // تعديل مهارة
    public function update(Request $request, Skill $skill)
    {
        if (
            (int) $skill->user_id !== (int) Auth::id() &&
            Auth::user()->role !== 'admin'
        ) {
            return response()->json([
                'message' => 'غير مسموح لك بتعديل هذه المهارة.',
            ], 403);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'category' => ['sometimes', 'required', 'string', 'max:255'],
            'level' => ['sometimes', 'required', 'string', 'max:255'],
            'image_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
        ]);

        $skill->update($validated);

        return response()->json([
            'message' => 'تم تعديل المهارة بنجاح.',
            'skill' => $skill->load('user:id,name'),
        ]);
    }

    // حذف مهارة
    public function destroy(Skill $skill)
    {
        // التحقق من ملكية المهارة
        if (
            (int) $skill->user_id !== (int) Auth::id() &&
            Auth::user()->role !== 'admin'
        ) {
            return response()->json([
                'message' => 'غير مسموح لك بحذف هذه المهارة.',
            ], 403);
        }

        // التأكد من عدم ارتباط المهارة بطلبات تبادل
        $hasExchangeRequests = ExchangeRequest::where(
            'requested_skill_id',
            $skill->id
        )
            ->orWhere('offered_skill_id', $skill->id)
            ->exists();

        if ($hasExchangeRequests) {
            return response()->json([
                'message' => 'لا يمكن حذف هذه المهارة لأنها مرتبطة بطلبات تبادل سابقة.',
            ], 409);
        }

        $skill->delete();

        return response()->json([
            'message' => 'تم حذف المهارة بنجاح.',
        ]);
    }
}
