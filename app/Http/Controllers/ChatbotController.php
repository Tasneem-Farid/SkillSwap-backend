<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class ChatbotController extends Controller
{
    // الحد الأقصى: 20 طلبًا خلال 24 ساعة
    private int $dailyLimit = 20;

    private int $decaySeconds = 86400;

    /**
     * كلمات وعبارات متقاربة في المعنى.
     */
    private array $synonyms = [
        ['تصميم', 'مصمم', 'تصميمات', 'جرافيك', 'جرافيكي', 'رسومات', 'رسم', 'شعار', 'لوجو', 'logo', 'graphic', 'design', 'figma', 'photoshop', 'illustrator'],
        ['برمجة', 'مبرمج', 'برمج', 'كود', 'اكواد', 'تطوير', 'مطور', 'مواقع', 'ويب', 'website', 'web', 'programming', 'coding', 'vue', 'laravel', 'php', 'javascript'],
        ['انجليزي', 'الانجليزية', 'إنجليزي', 'إنجليزية', 'english', 'لغة انجليزية', 'محادثة انجليزي'],
        ['الماني', 'ألماني', 'اللغة الالمانية', 'اللغة الألمانية', 'german'],
        ['ترجمة', 'مترجم', 'ترجم', 'translation', 'translator'],
        ['تسويق', 'مسوق', 'تسويقي', 'اعلان', 'اعلانات', 'إعلانات', 'ترويج', 'marketing', 'ads'],
        ['محتوى', 'كتابة', 'كاتب', 'كتابة محتوى', 'مقالات', 'تدوين', 'copywriting', 'content writing'],
        ['تصوير', 'مصور', 'صور', 'فوتوغرافيا', 'photography', 'photographer'],
        ['مونتاج', 'فيديو', 'فيديوهات', 'تحرير فيديو', 'video editing', 'editing'],
        ['اكسل', 'excel', 'جداول', 'spreadsheet'],
        ['اوفيس', 'office', 'وورد', 'word', 'باوربوينت', 'powerpoint'],
        ['قواعد بيانات', 'database', 'sql', 'mysql', 'بيانات'],
        ['ذكاء اصطناعي', 'ai', 'artificial intelligence', 'تعلم الآلة', 'machine learning'],
        ['متاجر الكترونية', 'متجر الكتروني', 'تجارة الكترونية', 'ecommerce', 'بيع اونلاين', 'دروبشيبينغ', 'dropshipping'],
    ];

    public function search(Request $request)
    {
        // التحقق من صحة الرسالة
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:500'],
        ]);

        // إنشاء مفتاح خاص بكل مستخدم
        $userId = $request->user()?->id ?? $request->ip();
        $key = 'chatbot-search:' . $userId;

        // التحقق من تجاوز الحد اليومي
        if (RateLimiter::tooManyAttempts($key, $this->dailyLimit)) {
            $seconds = RateLimiter::availableIn($key);

            $hours = floor($seconds / 3600);
            $minutes = floor(($seconds % 3600) / 60);

            return response()->json([
                'message' => 'لقد وصلت إلى الحد اليومي لاستخدام المساعد الذكي.',
                'reply' => "استخدمت جميع طلباتك اليومية (20 طلبًا). يمكنك المحاولة مجددًا بعد {$hours} ساعة و{$minutes} دقيقة.",
                'limit' => $this->dailyLimit,
                'remaining' => 0,
                'retry_after' => $seconds,
            ], 429);
        }

        // احتساب الطلب الحالي
        RateLimiter::hit($key, $this->decaySeconds);

        $message = $this->normalize($validated['message']);

        // استخراج الكلمات المهمة من رسالة المستخدم
        $words = collect(preg_split('/\s+/u', $message))
            ->filter(fn ($word) => mb_strlen($word) >= 2)
            ->unique()
            ->values()
            ->all();

        // توسيع الكلمات باستخدام المرادفات
        $searchTerms = $words;

        foreach ($this->synonyms as $group) {
            $matched = false;

            foreach ($group as $term) {
                if (str_contains($message, $this->normalize($term))) {
                    $matched = true;
                    break;
                }
            }

            if ($matched) {
                $searchTerms = array_merge($searchTerms, $group);
            }
        }

        $searchTerms = collect($searchTerms)
            ->map(fn ($term) => $this->normalize($term))
            ->filter(fn ($term) => mb_strlen($term) >= 2)
            ->unique()
            ->values()
            ->all();

        // جلب المهارات النشطة من قاعدة البيانات فقط
        $skills = Skill::with('user:id,name,image')
            ->where('is_active', true)
            ->latest()
            ->get();

        // حساب درجة التطابق لكل مهارة
        $matchedSkills = $skills->map(function ($skill) use ($searchTerms, $message) {
            $title = $this->normalize($skill->title ?? '');
            $description = $this->normalize($skill->description ?? '');
            $category = $this->normalize($skill->category ?? '');

            $score = 0;

            foreach ($searchTerms as $term) {
                if ($term === '') {
                    continue;
                }

                if (str_contains($title, $term)) {
                    $score += 5;
                }

                if (str_contains($category, $term)) {
                    $score += 4;
                }

                if (str_contains($description, $term)) {
                    $score += 2;
                }
            }

            // تعزيز التطابق عندما تكون العبارة كاملة موجودة في العنوان
            if ($title !== '' && str_contains($message, $title)) {
                $score += 8;
            }

            return [
                'skill' => $skill,
                'score' => $score,
            ];
        })
        ->filter(fn ($item) => $item['score'] > 0)
        ->sortByDesc('score')
        ->values();

        $results = $matchedSkills
            ->pluck('skill')
            ->values();

        // عدد الطلبات المتبقية
        $remaining = RateLimiter::remaining($key, $this->dailyLimit);

        if ($results->isEmpty()) {
            return response()->json([
                'reply' => 'ما لقيت مهارات مطابقة لطلبك حاليًا. جرّب تكتب اسم المهارة بطريقة مختلفة، أو ابحث بكلمات أكثر تحديدًا.',
                'skills' => [],
                'total' => 0,
                'limit' => $this->dailyLimit,
                'remaining' => $remaining,
            ]);
        }

        return response()->json([
            'reply' => 'فهمت طلبك! لقيت المهارات التالية في منصة SkillSwap، مرتبة حسب مدى ارتباطها بطلبك:',
            'skills' => $results,
            'total' => $results->count(),
            'limit' => $this->dailyLimit,
            'remaining' => $remaining,
        ]);
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);

        // توحيد أشكال الحروف العربية
        $text = str_replace(
            ['أ', 'إ', 'آ', 'ٱ', 'ى', 'ة', 'ؤ', 'ئ'],
            ['ا', 'ا', 'ا', 'ا', 'ي', 'ه', 'و', 'ي'],
            $text
        );

        // إزالة التشكيل والتطويل
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);

        // إزالة الرموز والإبقاء على الحروف والأرقام والمسافات
        $text = preg_replace('/[^\p{Arabic}\p{L}\p{N}\s]/u', ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
