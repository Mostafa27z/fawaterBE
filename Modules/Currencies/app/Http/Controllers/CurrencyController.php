<?php

namespace Modules\Currencies\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Currencies\Models\Currency;

class CurrencyController extends Controller
{
    public function index(Request $request)
{
    $query = Currency::query();

    // --- Search by name or code ---
    if ($search = $request->input('search')) {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('code', 'like', "%{$search}%");
        });
    }

    // --- Filter by status ---
    if (!is_null($is_active = $request->input('is_active'))) {
        $query->where('is_active', filter_var($is_active, FILTER_VALIDATE_BOOLEAN));
    }

    if (!is_null($is_default = $request->input('is_default'))) {
        $query->where('is_default', filter_var($is_default, FILTER_VALIDATE_BOOLEAN));
    }

    // --- Filter by symbol position ---
    if ($symbol_position = $request->input('symbol_position')) {
        $query->where('symbol_position', $symbol_position);
    }

    // --- Pagination ---
    $perPage = $request->input('per_page', 10); // default 10 per page
    $currencies = $query->orderBy('name')->paginate($perPage);

    return response()->json($currencies);
}
public function getDefault()
{
    $defaultCurrency = Currency::where('is_default', true)->first();

    if (!$defaultCurrency) {
        return response()->json(['message' => 'No default currency found'], 404);
    }

    return response()->json($defaultCurrency);
}


    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'code' => 'required|string|size:3|unique:currencies,code',
            'symbol' => 'nullable|string|max:10',
            'symbol_position' => 'in:before,after',
            'exchange_rate' => 'numeric|min:0',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'decimal_places' => 'integer|min:0|max:8',
        ]);

        $currency = Currency::create($validated);
        return response()->json($currency, 201);
    }

    public function show(Currency $currency)
    {
        return response()->json($currency);
    }

    public function update(Request $request, Currency $currency)
{
    $validated = $request->validate([
        'name' => 'sometimes|required|string',
        'code' => 'sometimes|required|string|size:3|unique:currencies,code,' . $currency->id,
        'symbol' => 'nullable|string|max:10',
        'symbol_position' => 'in:before,after',
        'exchange_rate' => 'numeric|min:0',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'decimal_places' => 'integer|min:0|max:8',
    ]);

    // --- Ensure only one default currency ---
    if (isset($validated['is_default']) && $validated['is_default']) {
        Currency::where('id', '!=', $currency->id)
            ->where('is_default', true)
            ->update(['is_default' => false]);
    }

    $currency->update($validated);

    return response()->json($currency);
}


    public function destroy(Currency $currency)
    {
        $currency->delete();
        return response()->json(['message' => 'Currency deleted successfully']);
    }
}

