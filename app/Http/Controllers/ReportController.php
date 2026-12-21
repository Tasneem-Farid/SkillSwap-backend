<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Skill;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // إضافة بلاغ جديد
    public function store(Request $request)
    {
        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'reason' => 'required|string|max:1000',
        ]);

        $report = Report::create([
            'skill_id' => $validated['skill_id'],
            'reporter_id' => $request->user()->id,
            'reason' => $validated['reason'],
        ]);

        return response()->json([
            'message' => 'تم إرسال البلاغ بنجاح.',
            'report' => $report->load(['skill', 'reporter']),
        ], 201);
    }

    // عرض جميع البلاغات للمدير
    public function index()
    {
        $reports = Report::with(['skill', 'reporter'])
            ->latest('id')
            ->get();

        return response()->json([
            'message' => 'تم جلب البلاغات بنجاح.',
            'reports' => $reports,
        ]);
    }

    // حذف بلاغ
    public function destroy(Report $report)
    {
        $report->delete();

        return response()->json([
            'message' => 'تم حذف البلاغ بنجاح.',
        ]);
    }
}
