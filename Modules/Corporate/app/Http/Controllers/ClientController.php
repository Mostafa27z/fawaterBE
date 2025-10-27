<?php

namespace Modules\Corporate\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Corporate\Models\Client;

class ClientController extends Controller
{
    public function index(Request $request)
{
    $user = $request->user();
    $search = $request->get('search');
    $perPage = $request->get('per_page', 15);

    // Base query with relationships
    $query = Client::with(['corporate', 'addedBy']);

    // 🔹 Role-based filtering
    if ($user->hasAnyRole(['admin', 'super_admin'])) {
        // Admins see all clients
        // No restriction
    } 
    elseif ($user->hasRole('corporate')) {
        // Corporate sees only their own clients
        $query->where('corporate_id', $user->id);
    } 
    elseif ($user->hasRole('moderator')) {
        // Moderator can view clients belonging to their corporate
        // Assuming moderator is linked to a corporate via a relation or a corporate_id field
        if (isset($user->corporate_id)) {
            $query->where('corporate_id', $user->corporate_id);
        } else {
            // If moderator not linked, fallback to clients they added
            $query->where('added_by', $user->id);
        }
    } 
    else {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    // 🔍 Search
    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('phone', 'like', "%{$search}%");
        });
    }

    // 🧾 Pagination with latest clients first
    $clients = $query->latest()->paginate($perPage);

    return response()->json($clients);
}


    public function store(Request $request)
{
    $request->validate([
        'name'        => 'required|string|max:255',
        'email'       => 'nullable|email',
        'phone'       => 'nullable|string|max:20',
        'address'     => 'nullable|string|max:255',
        'corporate_id'=> 'nullable|exists:users,id',
    ]);

    $user = $request->user();

    // Determine corporate_id intelligently
    if ($user->hasRole('corporate')) {
        $corporateId = $user->id;
    } elseif ($user->corporate_id) {
        // Moderator or user linked to a corporate
        $corporateId = $user->corporate_id;
    } else {
        $corporateId = $request->corporate_id;
    }

    if (!$corporateId) {
        return response()->json(['message' => 'Corporate ID is required'], 422);
    }

    $client = Client::create([
        'name'         => $request->name,
        'email'        => $request->email,
        'phone'        => $request->phone,
        'address'      => $request->address,
        'corporate_id' => $corporateId,
        'added_by'     => $user->id,
    ]);

    return response()->json($client, 201);
}


    public function show(Client $client)
    {
        $client->load(['corporate', 'addedBy']);
        return response()->json($client);
    }

    public function update(Request $request, Client $client)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'active' => 'boolean',
        ]);

        $client->update($request->only('name', 'email', 'phone', 'address', 'active'));

        return response()->json($client);
    }

    public function destroy(Client $client)
    {
        $client->delete();
        return response()->json(['message' => 'Client deleted']);
    }
}
