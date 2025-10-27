<?php

namespace Modules\Analysis\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Modules\Invoices\Models\Invoice;
use Modules\Corporate\Models\Product;
use App\Models\User;

class CorporateAnalysisController extends Controller
{
    /**
     * 📊 General dashboard overview for a corporate user.
     */
    public function overview()
    {
        $corporateId = Auth::user()->corporate_id ?? Auth::id();

        // Some installations keep corporate ownership on `invoices.corporate_id`.
        // Regardless, include invoices created by users that belong to the corporate
        // (users.corporate_id = $corporateId) so moderators/agents are included.
        $invoiceQuery = Invoice::query();
        $memberUsersSub = User::where('corporate_id', $corporateId)->select('id');

        if (Schema::hasColumn('invoices', 'corporate_id')) {
            $invoiceQuery->where(function ($q) use ($corporateId, $memberUsersSub) {
                $q->where('corporate_id', $corporateId)
                  ->orWhere('user_id', $corporateId)
                  ->orWhereIn('user_id', $memberUsersSub);
            });
        } else {
            // No corporate_id on invoices: include invoices created by the corporate user
            // and invoices by users that belong to the corporate
            $invoiceQuery->where(function ($q) use ($corporateId, $memberUsersSub) {
                $q->where('user_id', $corporateId)
                  ->orWhereIn('user_id', $memberUsersSub);
            });
        }

        return response()->json([
            'revenue_total'     => $invoiceQuery->sum('total'),
            'total_products'    => Product::where('corporate_id', $corporateId)->count(),
            'total_clients'     => User::where('corporate_id', $corporateId)->count(),
            'invoices_count'    => $invoiceQuery->count(),
        ]);
    }

    /**
     * 💰 Monthly revenue (for charts)
     */
    public function revenue()
    {
        $corporateId = Auth::user()->corporate_id ?? Auth::id();

        $invoiceQuery = Invoice::query();
        $memberUsersSub = User::where('corporate_id', $corporateId)->select('id');

        if (Schema::hasColumn('invoices', 'corporate_id')) {
            $invoiceQuery->where(function ($q) use ($corporateId, $memberUsersSub) {
                $q->where('corporate_id', $corporateId)
                  ->orWhere('user_id', $corporateId)
                  ->orWhereIn('user_id', $memberUsersSub);
            });
        } else {
            $invoiceQuery->where(function ($q) use ($corporateId, $memberUsersSub) {
                $q->where('user_id', $corporateId)
                  ->orWhereIn('user_id', $memberUsersSub);
            });
        }

        // SQLite doesn't support MONTH() by default. Use DB-agnostic grouping
        $driver = config('database.default');

        if ($driver === 'sqlite') {
            $invoices = $invoiceQuery->get(['created_at', 'total']);
            $grouped = $invoices->groupBy(function ($inv) {
                return $inv->created_at->format('Y-m');
            })->map(function ($items, $period) {
                return [
                    'period' => $period,
                    'total' => $items->sum('total'),
                ];
            })->values();

            return response()->json($grouped);
        }

        $monthly = $invoiceQuery
            ->selectRaw("MONTH(created_at) as month, SUM(total) as total")
            ->groupBy('month')
            ->get();

        return response()->json($monthly);
    }

    /**
     * 🛒 Top selling products
     */
    public function topProducts()
    {
        $corporateId = Auth::user()->corporate_id ?? Auth::id();

        // Collect invoices that belong to this corporate (same logic as overview/revenue)
        $invoiceQuery = Invoice::query();
        $memberUsersSub = \App\Models\User::where('corporate_id', $corporateId)->select('id');

        if (Schema::hasColumn('invoices', 'corporate_id')) {
            $invoiceQuery->where(function ($q) use ($corporateId, $memberUsersSub) {
                $q->where('corporate_id', $corporateId)
                  ->orWhere('user_id', $corporateId)
                  ->orWhereIn('user_id', $memberUsersSub);
            });
        } else {
            $invoiceQuery->where(function ($q) use ($corporateId, $memberUsersSub) {
                $q->where('user_id', $corporateId)
                  ->orWhereIn('user_id', $memberUsersSub);
            });
        }

        $invoices = $invoiceQuery->get(['items']);

        // Flatten items and normalize names
        $allItems = $invoices->flatMap(function ($inv) {
            $items = $inv->items ?? [];
            if (!is_array($items)) return [];

            return collect($items)->map(function ($it) {
                $name = isset($it['name']) ? trim($it['name']) : (isset($it->name) ? trim($it->name) : null);
                $qty = isset($it['qty']) ? (int)$it['qty'] : (isset($it['quantity']) ? (int)$it['quantity'] : 0);
                $price = isset($it['price']) ? (float)$it['price'] : (isset($it['unit_price']) ? (float)$it['unit_price'] : 0.0);

                return ['name' => $name, 'qty' => $qty, 'price' => $price];
            })->filter(fn($i) => !empty($i['name']));
        });

        // Group by normalized name and compute totals
        $grouped = $allItems->groupBy(function ($it) {
            return mb_strtolower($it['name']);
        })->map(function ($group, $lowerName) {
            $first = $group->first();
            $quantity = $group->sum(fn($i) => $i['qty']);
            $revenue = $group->sum(fn($i) => $i['qty'] * $i['price']);

            return [
                'name' => $first['name'],
                'quantity' => $quantity,
                'revenue' => round($revenue, 2),
            ];
        })->values();

        // Order by quantity then revenue and take top 5
        $top = $grouped->sortByDesc(fn($r) => [$r['quantity'], $r['revenue']])->values()->take(5);

        return response()->json($top);
    }

    /**
     * 👥 Client stats
     */
    public function clientStats()
    {
        $corporateId = Auth::user()->corporate_id ?? Auth::id();

        return response()->json([
            'total_clients' => User::where('corporate_id', $corporateId)->count(),
            'new_this_month' => User::where('corporate_id', $corporateId)
                ->whereMonth('created_at', now()->month)
                ->count(),
        ]);
    }
}
