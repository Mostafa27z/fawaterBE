<?php

namespace Modules\Corporate\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Corporate\Models\Product;

class ProductController extends Controller
{
    /**
     * List products with search & pagination
     */
    public function index(Request $request)
    {
        $query = Product::where('corporate_id', Auth::user()->corporate_id ?? Auth::id());

        // Search by name or price or currency
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('price', 'LIKE', "%{$search}%");
            });
        }

        $products = $query->with('currency')->paginate($request->get('per_page', 10));

        return response()->json($products);
    }

    /**
     * Store a new product
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'price'       => 'required|numeric',
            'currency_id' => 'nullable|exists:currencies,id',
            'image'       => 'nullable|image',
        ]);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('products', 'public')
            : null;

        $product = Product::create([
            'name'         => $request->name,
            'price'        => $request->price,
            'currency_id'  => $request->currency_id,
            'image'        => $imagePath,
            'corporate_id' => Auth::user()->corporate_id ?? Auth::id(),
        ]);

        return response()->json($product, 201);
    }

    /**
     * Update product
     */
    public function update(Request $request, Product $product)
    {
        if ($product->corporate_id != (Auth::user()->corporate_id ?? Auth::id())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name'        => 'sometimes|string|max:255',
            'price'       => 'sometimes|numeric',
            'currency_id' => 'nullable|exists:currencies,id',
            'image'       => 'nullable|image',
        ]);

        if ($request->hasFile('image')) {
            $product->image = $request->file('image')->store('products', 'public');
        }

        $product->update($request->only('name', 'price', 'currency_id'));

        return response()->json($product);
    }

    /**
     * Delete product
     */
    public function destroy(Product $product)
    {
        if ($product->corporate_id != (Auth::user()->corporate_id ?? Auth::id())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $product->delete();

        return response()->json(['message' => 'Deleted successfully'], 200);
    }
    public function show(Product $product)
    {
        if ($product->corporate_id != (Auth::user()->corporate_id ?? Auth::id())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($product);
    }
}
