<?php

namespace Modules\Invoices\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Invoices\Models\Invoice;
use Modules\Currencies\Models\Currency;
use Modules\Corporate\Models\Client;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Invoice::with('currency');

        if ($user->hasRole('corporate')) {
            // Get all user IDs that belong to this corporate (including corporate itself)
            $userIds = \App\Models\User::where('corporate_id', $user->id)
                ->orWhere('id', $user->id)
                ->pluck('id');

            $query->whereIn('user_id', $userIds);

        } elseif ($user->hasRole('moderator')) {
            // Show only invoices of the corporate this moderator belongs to
            $query->where('user_id', $user->corporate_id);
        }

        if ($search = $request->get('search')) {
            $query->where('client_name', 'like', "%{$search}%");
        }

        $invoices = $query->latest()->paginate(15);

        // Fetch default currency once (not per invoice)
        $defaultCurrency = \Modules\Currencies\Models\Currency::where('is_default', true)->first();

        // Replace missing currencies with default
        $invoices->getCollection()->transform(function ($invoice) use ($defaultCurrency) {
            if (!$invoice->currency_id || !$invoice->currency) {
                $invoice->setRelation('currency', $defaultCurrency);
            }
            return $invoice;
        });

        return response()->json($invoices);
    }



    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'client_name' => 'required_without:client_id|string|max:255',
            'client_email' => 'nullable|email',
            'client_address' => 'nullable|string',
            'items' => 'required|array',
            'currency_id' => 'nullable|exists:currencies,id',
            'layout_id' => 'nullable|exists:invoice_layouts,id',
            'custom_fields' => 'nullable|array',
            'style' => 'nullable|array',
        ]);


        $user = $request->user();

        // 🧩 Handle Client Linking / Creation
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

        // 🧾 Invoice calculations
        $data['user_id'] = $user->id;
        $data['invoice_number'] = 'INV-' . now()->format('YmdHis');
        $data['subtotal'] = collect($data['items'])->sum(fn($i) => $i['qty'] * $i['price']);
        $data['tax'] = $data['subtotal'] * 0.15;
        $data['total'] = $data['subtotal'] + $data['tax'];

        // ✅ Create invoice
        $invoice = Invoice::create($data);

        // 🔁 Return with client_id visible
        return response()->json([
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'client_id' => $invoice->client_id,
            'client_name' => $invoice->client_name,
            'client_email' => $invoice->client_email,
            'client_address' => $invoice->client_address,
            'subtotal' => $invoice->subtotal,
            'tax' => $invoice->tax,
            'total' => $invoice->total,
            'currency' => $invoice->currency,
            'layout' => $invoice->layout,
            'items' => $invoice->items,
            'created_at' => $invoice->created_at,
        ], 201);
    }

   

    public function update(Request $request, Invoice $invoice)
    {
        $invoice->update($request->all());
        return response()->json($invoice->load('currency', 'client', 'layout'));
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->delete();
        return response()->json(['message' => 'Invoice deleted']);
    }

  public function show(Invoice $invoice)
{
    // Load invoice relationships
    $invoice->load(['client', 'layout', 'currency']);

    // If invoice currency is missing, fallback to default currency
    if (!$invoice->currency_id || !$invoice->currency) {
        $defaultCurrency = \Modules\Currencies\Models\Currency::where('is_default', true)->first();
        $invoice->setRelation('currency', $defaultCurrency);
    }

    return response()->json($invoice);
}

    public function generatePdf(Invoice $invoice)
{
    $template = $invoice->layout?->template ?? ($invoice->style['template'] ?? 'default');
    $pdf = PDF::loadView("invoices::templates.$template", compact('invoice'));

    return $pdf->download("invoice_{$invoice->invoice_number}.pdf");
}
 public function preview(Request $request, string $template)
    {
        // Try to load first invoice, or create a fallback
        $invoice = Invoice::first() ?? new Invoice([
            'client_name' => 'John Doe',
            'invoice_number' => 'INV-2025100801',
            'amount' => 250.00,
            'issue_date' => now(),
            'due_date' => now()->addDays(7),
        ]);

        // Ensure dates are Carbon instances even if strings
        if (is_string($invoice->issue_date)) {
            $invoice->issue_date = \Carbon\Carbon::parse($invoice->issue_date);
        }
        if (is_string($invoice->due_date)) {
            $invoice->due_date = \Carbon\Carbon::parse($invoice->due_date);
        }

        $view = "invoices::templates.{$template}";

        if (!view()->exists($view)) {
            return response()->json(['error' => 'Template not found'], 404);
        }

        return view($view, compact('invoice'));
    }

    
}
