<?php

namespace Modules\Timer\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Timer\Models\WorkSession;
use Illuminate\Routing\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class WorkSessionController extends Controller
{
    // ✅ بدء المؤقت
    public function start()
    {
        $user = Auth::user();

        $existing = WorkSession::where('user_id', $user->id)
            ->where('status', 'started')
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Timer is already running'], 400);
        }

        WorkSession::create([
            'user_id' => $user->id,
            'corporate_id' => $user->corporate_id,
            'status' => 'started',
            'start_time'   => now(), 
        ]);

        return response()->json(['message' => 'Timer started successfully'], 200);
    }

    // ✅ إيقاف المؤقت
    public function stop()
    {
        $user = Auth::user();

        $session = WorkSession::where('user_id', $user->id)
            ->where('status', 'started')
            ->first();

        if (!$session) {
            return response()->json(['message' => 'No active timer'], 400);
        }

        $startTime = Carbon::parse($session->created_at);
        $endTime = Carbon::now();

        $session->duration = $startTime->diffInSeconds($endTime);
        $session->status = 'ended';
        $session->end_time = $endTime;
        $session->start_time = $session->created_at;
        $session->save();

        return response()->json([
            'message'   => 'Timer stopped',
            'duration'  => gmdate('H:i:s', $session->duration),
            'start_at'  => $startTime->format('Y-m-d H:i:s'),
            'end_at'    => $endTime->format('Y-m-d H:i:s'),
        ], 200);
    }

    // ✅ 1) جلب مدة عمل المستخدم (اليوم / الأسبوع / الشهر)
    public function getUserWorkTime()
    {
        $user = Auth::user();

        $today = WorkSession::where('user_id', $user->id)
            ->where('status', 'ended')
            ->whereDate('created_at', Carbon::today())
            ->sum('duration');

        $week = WorkSession::where('user_id', $user->id)
            ->where('status', 'ended')
            ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->sum('duration');

        $month = WorkSession::where('user_id', $user->id)
            ->where('status', 'ended')
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('duration');

        return response()->json([
            'today'  => gmdate('H:i:s', $today),
            'week'   => gmdate('H:i:s', $week),
            'month'  => gmdate('H:i:s', $month),
        ], 200);
    }

    // ✅ 2) معرفة هل يوجد جلسة حالية أو آخر جلسة قريبة (غير منتهية من أكثر من يوم)
    public function hasActiveOrRecentSession()
{
    $user = Auth::user();

    // ✅ جلسة شغالة حالياً
    $active = WorkSession::where('user_id', $user->id)
        ->where('status', 'started')
        ->first();

    // ✅ آخر جلسة منتهية خلال آخر 12 ساعة
    $recent = WorkSession::where('user_id', $user->id)
        ->where('status', 'ended')
        ->where('updated_at', '>=', Carbon::now()->subHours(12))
        ->latest() // الأحدث أولًا
        ->first();

    return response()->json([
        'is_active'   => (bool) $active,
        'recent_session' => !$active && (bool) $recent, // فقط لو مافيش واحدة شغالة حالياً
        'last_session_end' => $recent ? $recent->updated_at->format('Y-m-d H:i:s') : null,
        
        // ✅ هذه هي الإضافة المهمة:
        'active_started_at' => $active ? $active->created_at->format('Y-m-d H:i:s') : null,
    ], 200);
}

}
