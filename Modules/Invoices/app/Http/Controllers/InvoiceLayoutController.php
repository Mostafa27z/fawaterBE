<?php

namespace Modules\Invoices\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Invoices\Models\InvoiceLayout;
use Modules\Invoices\Models\Invoice;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
class InvoiceLayoutController extends Controller
{
    /**
     * Display a listing of all invoice layouts.
     */
    public function index()
    {
        $layouts = InvoiceLayout::all();
        return response()->json($layouts);
    }

    /**
     * Store a newly created layout.
     */
    public function store(Request $request)
{
    $styleData = $request->input('style');
    if (is_string($styleData)) {
        $styleData = json_decode($styleData, true);
    }

    $request->merge(['style' => $styleData]);

    $data = $request->validate([
        'name' => 'required|string|max:255',
        'template' => 'nullable|string',
        'style' => 'nullable|array',
        'style.*.section' => 'required|string',
        'style.*.properties' => 'required|array',
        'preview_image' => 'nullable|image|max:2048',
        'is_default' => 'nullable|boolean',
    ]);

    if ($request->hasFile('preview_image')) {
        $uploaded = Cloudinary::uploadApi()->upload(
            $request->file('preview_image')->getRealPath(),
            ['folder' => 'invoice_layouts']
        );
        $data['preview_image'] = $uploaded['secure_url'];
    }

    if (!empty($data['is_default']) && $data['is_default']) {
        InvoiceLayout::where('is_default', true)->update(['is_default' => false]);
    }

    $layout = InvoiceLayout::create($data);

    return response()->json($layout, 201);
}
    /**
     * Show a single layout.
     */
    public function show($id)
    {
        $layout = InvoiceLayout::findOrFail($id);
        return response()->json($layout);
    }

   

public function update(Request $request, $id)
{
    $layout = InvoiceLayout::findOrFail($id);

    // Parse JSON if string
    $styleData = $request->input('style');
    if (is_string($styleData)) {
        $styleData = json_decode($styleData, true);
    }
    $request->merge(['style' => $styleData]);

    $data = $request->validate([
        'name' => 'sometimes|string|max:255',
        'template' => 'nullable|string',
        'style' => 'nullable|array',
        'style.*.section' => 'sometimes|string',
        'style.*.properties' => 'sometimes|array',
        'preview_image' => 'nullable|image|max:2048',
        'is_default' => 'boolean',
    ]);

    // ✅ Upload image to Cloudinary
    if ($request->hasFile('preview_image')) {
        // Delete old image if exists
        if ($layout->preview_image) {
            $publicId = $this->getCloudinaryPublicId($layout->preview_image);
            Cloudinary::uploadApi()->destroy($publicId);
        }

        // ✅ Upload new image - CORRECTED
        $uploaded = Cloudinary::uploadApi()->upload(
            $request->file('preview_image')->getRealPath(),
            ['folder' => 'invoice_layouts']
        );
        $data['preview_image'] = $uploaded['secure_url']; // ✅ Use array access
    }

    // ✅ If default, unset others
    if (!empty($data['is_default']) && $data['is_default']) {
        InvoiceLayout::where('is_default', true)->update(['is_default' => false]);
    }

    $layout->update($data);

    return response()->json($layout);
}

public function destroy($id)
{
    $layout = InvoiceLayout::findOrFail($id);

    // ✅ Delete image from Cloudinary
    if ($layout->preview_image) {
        $publicId = $this->getCloudinaryPublicId($layout->preview_image);
        Cloudinary::uploadApi()->destroy($publicId);
    }

    $layout->delete();

    return response()->json(['message' => 'Deleted successfully']);
}

/**
 * ✅ Helper function to extract Cloudinary public ID from URL
 */
private function getCloudinaryPublicId($url)
{
    // Example URL: https://res.cloudinary.com/demo/image/upload/v123456789/invoice_layouts/abc123.jpg
    $path = parse_url($url, PHP_URL_PATH); 
    $pathParts = explode('/', $path);      
    $fileName = end($pathParts);           
    $publicId = 'invoice_layouts/' . pathinfo($fileName, PATHINFO_FILENAME); 

    return $publicId;
}


    /**
     * Print an invoice using a selected layout.
     */
    public function print($invoiceId, Request $request)
    {
        $invoice = Invoice::with(['user', 'client', 'currency', 'layout'])->findOrFail($invoiceId);

        // You can later render this with Angular, but here we return data
        // that front-end can use to generate the printable template
        return response()->json([
            'invoice' => $invoice,
            'layout' => $invoice->layout ?? InvoiceLayout::where('is_default', true)->first(),
        ]);
    }
}