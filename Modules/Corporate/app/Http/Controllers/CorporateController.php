<?php
namespace Modules\Corporate\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Modules\Auth\Models\Role;

class CorporateController extends Controller
{
    // Ensure the user is a corporate and can manage moderators
    public function __construct()
    {
        
    }

    /**
     * Get the moderators of the corporate user
     */
    public function index(Request $request)
{
    $corporateUser = $request->user();

    // Check if the logged-in user is a valid corporate user
    if (!$corporateUser->hasRole('corporate') || !$corporateUser->corporateIsValid()) {
        return response()->json(['message' => 'Access denied. Corporate role required.'], 403);
    }

    // Define search query (optional)
    $search = $request->input('search', '');

    // Fetch moderators linked to the corporate ID, with optional search and pagination
    $moderators = $corporateUser->corporateMembers()
        ->whereHas('roles', function ($query) {
            $query->where('name', 'moderator');
        })
        ->when($search, function ($query, $search) {
            return $query->where(function ($subQuery) use ($search) {
                $subQuery->where('name', 'like', '%'.$search.'%')
                         ->orWhere('email', 'like', '%'.$search.'%');
            });
        })
        ->paginate(10); // You can change the number of items per page as needed

    return response()->json(['moderators' => $moderators]);
}


    /**
     * Create a new moderator under the corporate user
     */
    public function store(Request $request)
    {
        $corporateUser = $request->user();

        // Check if the logged-in user is a valid corporate user
        if (!$corporateUser->hasRole('corporate') || !$corporateUser->corporateIsValid()) {
            return response()->json(['message' => 'Access denied. Corporate role required.'], 403);
        }

        // Validate the incoming request
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        // Create the moderator user
        $moderator = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'corporate_id' => $corporateUser->id, // Link the moderator to the corporate user
        ]);

        // Assign the 'moderator' role
        $moderator->assignRole('moderator');

        return response()->json([
            'message' => 'Moderator created successfully.',
            'moderator' => $moderator
        ], 201);
    }

    /**
     * Update a moderator's details
     */
    public function update(Request $request, $moderatorId)
    {
        $corporateUser = $request->user();

        // Check if the logged-in user is a valid corporate user
        if (!$corporateUser->hasRole('corporate') || !$corporateUser->corporateIsValid()) {
            return response()->json(['message' => 'Access denied. Corporate role required.'], 403);
        }

        // Find the moderator user
        $moderator = User::findOrFail($moderatorId);

        // Ensure the moderator belongs to the corporate user
        if ($moderator->corporate_id !== $corporateUser->id) {
            return response()->json(['message' => 'You do not have permission to modify this moderator.'], 403);
        }

        // Validate and update the moderator's data
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $moderator->id,
            'password' => 'nullable|string|min:6',
        ]);

        // Update the moderator's information
        $moderator->update(array_filter($validated));

        return response()->json([
            'message' => 'Moderator updated successfully.',
            'moderator' => $moderator
        ]);
    }

    /**
     * Delete a moderator
     */
    public function destroy(Request $request, $moderatorId)
    {
        $corporateUser = $request->user();

        // Check if the logged-in user is a valid corporate user
        if (!$corporateUser->hasRole('corporate') || !$corporateUser->corporateIsValid()) {
            return response()->json(['message' => 'Access denied. Corporate role required.'], 403);
        }

        // Find the moderator user
        $moderator = User::findOrFail($moderatorId);

        // Ensure the moderator belongs to the corporate user
        if ($moderator->corporate_id !== $corporateUser->id) {
            return response()->json(['message' => 'You do not have permission to delete this moderator.'], 403);
        }

        // Delete the moderator
        $moderator->delete();

        return response()->json(['message' => 'Moderator deleted successfully.']);
    }
}
