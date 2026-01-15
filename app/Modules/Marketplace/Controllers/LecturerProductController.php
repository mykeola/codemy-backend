<?php

namespace App\Modules\Marketplace\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Modules\Marketplace\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LecturerProductController extends Controller
{
    /**
     * Create a new Digital Product.
     */
    public function store(Request $request)
    {
        // 1. Validate Input
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            
            // File Validation (PDF, Zip, Epub) - Max 50MB
            'digital_file' => 'required|file|mimes:pdf,zip,epub,rar|max:51200', 
            
            // Thumbnail (Image) - Max 2MB
            'thumbnail' => 'nullable|image|max:2048' 
        ]);

        $lecturerId = Auth::id(); // Get the logged-in lecturer

        // 2. Handle File Uploads
        
        // A. Secure Digital File (Stored in 'private' folder, not accessible via public URL)
        // We use 'local' disk or a specific private bucket for this.
        $filePath = $request->file('digital_file')->store('marketplace_files', 'local');

        // B. Public Thumbnail
        $thumbnailUrl = null;
        if ($request->hasFile('thumbnail')) {
            $thumbPath = $request->file('thumbnail')->store('thumbnails', 'public');
            $thumbnailUrl = asset('storage/' . $thumbPath);
        }

        // 3. Create Product in DB
        $product = Product::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'file_url' => $filePath, // We store the internal path, not a public URL
            'thumbnail_url' => $thumbnailUrl,
            'is_active' => true,
            // Optional: Link to lecturer if you add a lecturer_id column later
            'lecturer_id' => Auth::id()            
        ]);

        return response()->json([
            'message' => 'Product created successfully',
            'data' => $product
        ], 201);
    }

    /**
     * List products uploaded by this lecturer.
     * (Assuming you will add a lecturer_id column to products table later)
     */
    public function myProducts()
    {
        $lecturerId = Auth::id();
        // For now, if products don't have lecturer_id, we return all (or you can filter later)
        // Ideally: Product::where('lecturer_id', Auth::id())->get();
        $products = Product::where('lecturer_id', $lecturerId)->withCount('users')->orderBy('created_at', 'desc')->get();

        return response()->json([
            'data' => $products
        ]);
    }

    /**
     * Update Product
     */
    public function update(Request $request, $id)
    {
        $lecturerId = Auth::id();
        
        // Find product and ensure this lecturer owns it
        $product = Product::where('id', $id)->where('lecturer_id', $lecturerId)->firstOrFail();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean'
        ]);

        // Handle File Updates (Optional)
        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('thumbnails', 'public');
            $product->thumbnail_url = asset('storage/' . $path);
        }

        // We usually don't allow updating the digital file easily to avoid breaking previous purchases, 
        // but you can add that logic here if needed.

        $product->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'is_active' => $request->has('is_active') ? $request->is_active : $product->is_active,
        ]);

        return response()->json(['message' => 'Product updated', 'data' => $product]);
    }
}