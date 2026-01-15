<?php

namespace App\Modules\Marketplace\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Product;
use App\Modules\Admin\Models\Admin; 
use App\Modules\Lecturer\Models\Lecturer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * List all products (Admin sees all, Public sees active only)
     */
    public function index()
    {
        $user = Auth::guard('sanctum')->user();
        $isAdmin = $user instanceof Admin;

        $query = Product::with('lecturer')->latest();

        // If not admin, only show active/published products
        if (!$isAdmin) {
            $query->where('is_active', true);
        }

        return response()->json(['data' => $query->get()]);
    }

    /**
     * Create Product Shell (Admin Only)
     */
    public function store(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        
        // Only Admin can use this specific endpoint to create shells
        if (!($user instanceof Admin)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'lecturer_id' => 'required|exists:lecturers,id', // Admin must pick seller
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
        ]);

        $product = Product::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . uniqid(),
            'lecturer_id' => $validated['lecturer_id'],
            'is_premium' => $request->boolean('is_premium'),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => false, // Default to draft
            'price' => 0, // Placeholder
            // file_url is nullable now, so we don't need to set it
        ]);

        return response()->json(['message' => 'Product shell created', 'product' => $product], 201);
    }

    /**
     * ✅ UPDATE PRODUCT (Added)
     * Handles editing details, price, flags, and thumbnail.
     */
    public function update(Request $request, $id)
    {
        // 1. Find Product
        $product = Product::findOrFail($id);
        $user = Auth::guard('sanctum')->user();

        // 2. Permission Check (Admin OR Owner)
        $isAdmin = $user instanceof Admin;
        $isOwner = $product->lecturer_id === $user->id;

        if (!$isAdmin && !$isOwner) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // 3. Validation
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric',
            'is_active' => 'boolean',     // Use 'is_active' to match your DB column
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
            'lecturer_id' => 'sometimes|exists:lecturers,id', // Admin reassign
            'thumbnail' => 'nullable|image|max:2048', 
        ]);

        // 4. Handle Thumbnail Upload
        if ($request->hasFile('thumbnail')) {
            // Optional: Delete old image if exists
            // if($product->thumbnail_url) Storage::delete(...) 
            
            $path = $request->file('thumbnail')->store('marketplace/thumbnails', 'public');
            $validated['thumbnail_url'] = asset('storage/' . $path);
        }
        
        // Remove file object from array before saving to DB
        unset($validated['thumbnail']);

        // 5. Update Database
        $product->update($validated);

        return response()->json([
            'message' => 'Product updated successfully', 
            'product' => $product
        ]);
    }

    /**
     * Delete Product (Soft Delete)
     */
    public function destroy(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $user = Auth::guard('sanctum')->user();

        $isAdmin = $user instanceof Admin;
        $isOwner = $product->lecturer_id === $user->id;

        if (!$isAdmin && !$isOwner) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($request->filled('reason')) {
            $product->update(['deletion_reason' => $request->input('reason')]);
        }

        $product->delete();

        return response()->json(['message' => 'Product deleted successfully']);
    }

    // ... Keep show() method as is ...
    public function show($id)
    {
        $product = Product::where('is_active', true)->findOrFail($id);
        return response()->json(['data' => $product]);
    }

    public function validateCart(Request $request)
{
    $ids = $request->input('ids', []);

    // 1. Find products that actually exist and are active
    $validProducts = Product::whereIn('id', $ids)
        ->where('is_active', true)
        ->select('id', 'title', 'price', 'thumbnail_url', 'lecturer_id') // Fetch fresh data
        ->get();

    return response()->json(['data' => $validProducts]);
}

}