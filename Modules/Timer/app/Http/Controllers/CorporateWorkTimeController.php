<?php

namespace Modules\Timer\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Timer\Models\WorkSession;
use App\Models\User;
use Carbon\Carbon;
use Auth;

class CorporateWorkTimeController extends Controller
{
    public function index(Request $request)
{
    $corporate = Auth::user();

    if (!$corporate->hasRole('corporate')) {
        return response()->json(['message' => 'Not authorized'], 403);
    }

    // ✅ استلام قيمة البحث (اسم أو إيميل)
    $search = $request->input('search');

    // ✅ جلب المشرفين مع إمكانية البحث
    $moderators = User::whereHas('roles', function($q) {
            $q->where('name', 'moderator');
        })
        ->where('corporate_id', $corporate->id)
        ->when($search, function($query) use ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        })
        ->get();

    // ✅ تجهيز البيانات
    $data = [];
    foreach ($moderators as $mod) {
        $data[] = [
            'moderator_name' => $mod->name,
            'email'          => $mod->email,
            'today'          => $this->getDuration($mod->id, 'today'),
            'week'           => $this->getDuration($mod->id, 'week'),
            'month'          => $this->getDuration($mod->id, 'month'),
        ];
    }

    return response()->json($data);
}


    private function getDuration($user_id, $type)
    {
        $query = WorkSession::where('user_id', $user_id)->where('status', 'ended');

        if ($type == 'today') {
            $query->whereDate('start_time', Carbon::today());
        } elseif ($type == 'week') {
            $query->whereBetween('start_time', [
                Carbon::now()->startOfWeek(), 
                Carbon::now()->endOfWeek()
            ]);
        } elseif ($type == 'month') {
            $query->whereMonth('start_time', Carbon::now()->month)
                  ->whereYear('start_time', Carbon::now()->year);
        }

        $seconds = $query->sum('duration');
        return gmdate('H:i:s', $seconds);
    }
}
