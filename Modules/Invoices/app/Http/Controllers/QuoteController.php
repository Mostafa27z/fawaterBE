<?php

namespace Modules\Invoices\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Invoices\Models\Quote;
use Modules\Invoices\Models\Invoice;
use Modules\Currencies\Models\Currency;
use Modules\Corporate\Models\Client;

class QuoteController extends Controller
{
    /**
     * List paginated quotes (with currency fallback).
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Quote::with('currency');

        if ($user->hasRole('corporate')) {
            $query->where('user_id', $user->id);
        } elseif ($user->hasRole('moderator')) {
            $query->where('user_id', $user->corporate_id);
        }

        if ($search = $request->get('search')) {
            $query->where('client_name', 'like', "%{$search}%");
        }

        $quotes = $query->latest()->paginate(15);

        // Fetch default currency once
        $defaultCurrency = Currency::where('is_default', true)->first();

        $quotes->getCollection()->transform(function ($quote) use ($defaultCurrency) {
            if (!$quote->currency_id || !$quote->currency) {
                $quote->setRelation('currency', $defaultCurrency);
            }
            return $quote;
        });

        return response()->json($quotes);
    }

    /**
     * Create a quote.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'client_name' => 'required_without:client_id|string|max:255',
            'client_email' => 'nullable|email',
            'client_address' => 'nullable|string',
            'items' => 'required|array|min:1',
            'currency_id' => 'nullable|exists:currencies,id',
            'custom_fields' => 'nullable|array',
            'style' => 'nullable|array',
        ]);

        $user = $request->user();

        // handle client linking/creation (same logic as invoices)
        if (!empty($data['client_id'])) {
            $client = Client::findOrFail($data['client_id']);
            $data['client_name'] = $client->name;
            $data['client_email'] = $client->email;
            $data['client_address'] = $client->address;
        } else {
            $corporateId = $user->hasRole('corporate') ? $user->id : $user->corporate_id;
            $client = Client::create([
                'name' => $data['client_name'],
                'email' => $data['client_email'] ?? null,
                'address' => $data['client_address'] ?? null,
                'corporate_id' => $corporateId,
                'added_by' => $user->id,
                'active' => true,
            ]);
            $data['client_id'] = $client->id;
        }

        // calculations
        $data['user_id'] = $user->id;
        $data['quote_number'] = 'QTE-' . now()->format('YmdHis');
        $data['subtotal'] = collect($data['items'])->sum(fn($i) => $i['qty'] * $i['price']);
        $data['tax'] = $data['subtotal'] * 0.15;
        $data['total'] = $data['subtotal'] + $data['tax'];

        $quote = Quote::create($data);

        return response()->json($quote->load('currency', 'client'), 201);
    }

    /**
     * Show a single quote.
     */
    public function show(Quote $quote)
    {
        $quote->load(['currency', 'client']);

        if (!$quote->currency_id || !$quote->currency) {
            $defaultCurrency = Currency::where('is_default', true)->first();
            $quote->setRelation('currency', $defaultCurrency);
        }

        return response()->json($quote);
    }

    /**
     * Update a quote.
     */
    public function update(Request $request, Quote $quote)
    {
        $data = $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'client_name' => 'sometimes|required_without:client_id|string|max:255',
            'client_email' => 'nullable|email',
            'client_address' => 'nullable|string',
            'items' => 'sometimes|required|array|min:1',
            'currency_id' => 'nullable|exists:currencies,id',
            'custom_fields' => 'nullable|array',
            'style' => 'nullable|array',
        ]);

        if (isset($data['items'])) {
            $data['subtotal'] = collect($data['items'])->sum(fn($i) => $i['qty'] * $i['price']);
            $data['tax'] = $data['subtotal'] * 0.15;
            $data['total'] = $data['subtotal'] + $data['tax'];
        }

        $quote->update($data);

        return response()->json($quote->load('currency', 'client'));
    }

    /**
     * Delete a quote.
     */
    public function destroy(Quote $quote)
    {
        $quote->delete();
        return response()->json(['message' => 'Quote deleted']);
    }

   /**
 * Convert a quote to an invoice.
 * Accepts optional layout_id to attach to the created invoice.
 *
 * Request body example:
 * { "layout_id": 2 }
 */
public function convert(Request $request, Quote $quote)
{
    $data = $request->validate([
        'layout_id' => 'nullable|exists:invoice_layouts,id',
    ]);

    // If the quote already has a converted_invoice_id and that invoice still exists,
    // prevent converting again.
    if ($quote->converted_invoice_id) {
        $existingInvoice = \Modules\Invoices\Models\Invoice::find($quote->converted_invoice_id);
        if ($existingInvoice) {
            return response()->json([
                'message' => 'This quote was already converted to an invoice.',
                'invoice_id' => $quote->converted_invoice_id
            ], 409); // Conflict
        }
        // If $existingInvoice is null => previously linked invoice was deleted.
        // In that case, allow reconversion (we will overwrite converted_invoice_id).
    }

    return DB::transaction(function () use ($quote, $data) {
        // prepare invoice data from quote
        $invoiceData = [
            'user_id' => $quote->user_id,
            'client_id' => $quote->client_id,
            'client_name' => $quote->client_name,
            'client_email' => $quote->client_email,
            'client_address' => $quote->client_address,
            'items' => $quote->items,
            'currency_id' => $quote->currency_id,
            'layout_id' => $data['layout_id'] ?? null,
            'subtotal' => $quote->subtotal,
            'tax' => $quote->tax,
            'total' => $quote->total,
            'invoice_number' => 'INV-' . now()->format('YmdHis'),
            'custom_fields' => $quote->custom_fields,
            'style' => $quote->style,
        ];

        $invoice = \Modules\Invoices\Models\Invoice::create($invoiceData);

        // Record conversion on the quote
        $quote->converted_invoice_id = $invoice->id;
        $quote->converted_at = now();
        $quote->save();

        return response()->json($invoice->load('currency', 'client', 'layout'), 201);
    });
}

}
