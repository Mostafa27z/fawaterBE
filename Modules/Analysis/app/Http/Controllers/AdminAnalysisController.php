<?php

namespace Modules\Analysis\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\Invoices\Models\Invoice;
use App\Models\User;

class AdminAnalysisController extends Controller
{
    /**
     * 📈 Global system stats (seen by admin only)
     */
    public function overview()
    {
        return response()->json([
            'total_corporates'  => User::whereHas('roles', fn($q) => $q->where('name', 'corporate'))->count(),
            'total_revenue'     => Invoice::sum('total'),
            'total_invoices'    => Invoice::count(),
            'total_users'       => User::count(),
        ]);
    }

    /**
     * 💼 Corporate performance stats
     */
    public function corporateStats()
    {
        $data = User::whereHas('roles', fn($q) => $q->where('name', 'corporate'))
            ->withCount('corporateMembers')
            ->get();

        return response()->json($data);
    }

    /**
     * 💰 Global monthly revenue
     */
    public function revenue()
    {
        $monthly = Invoice::selectRaw("MONTH(created_at) as month, SUM(total) as total")
            ->groupBy('month')
            ->get();

        return response()->json($monthly);
    }

    /**
     * 🏆 Top-performing corporates
     */
    public function topCorporates()
{
    // 1️⃣ Get all corporate users (users with role = corporate)
    $corporates = User::whereHas('roles', fn($q) => $q->where('name', 'corporate'))->get();

    // 2️⃣ For each corporate → get revenue by summing invoices of corporate & its members
    $result = $corporates->map(function ($corp) {
        // Corporate user ID
        $corporateId = $corp->id;

        // All users working under this corporate (like sales agents/employees)
        $memberUsers = User::where('corporate_id', $corporateId)->pluck('id');

        // Invoices created by:
        // - corporate itself
        // - OR corporate members
        $totalRevenue = Invoice::where(function ($q) use ($corporateId, $memberUsers) {
            $q->where('user_id', $corporateId)
              ->orWhereIn('user_id', $memberUsers);
        })->sum('total');

        return [
            'corporate_id' => $corporateId,
            'corporate_name' => $corp->name,
            'total' => $totalRevenue,
        ];
    });

    // 3️⃣ Sort by revenue (highest first) & return only top 5
    $top = $result->sortByDesc('total')->take(5)->values();

    return response()->json($top);
}

}
