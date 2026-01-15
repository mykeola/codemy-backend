<?php

namespace App\Modules\Marketplace\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Modules\Marketplace\Models\Product;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL; // <--- IMPORTANT IMPORT

class LibraryController extends Controller
{
    public function myLibrary(Request $request)
    {
        $user = $request->user();
    
        // Fetch products from the pivot table
        $products = Product::whereHas('users', function($q) use ($user) {
            $q->where('user_id', $user->id);
        })->get();

        return response()->json(['data' => $products]);
    }
    
    /**
     * 1. GENERATE THE LINK
     * The frontend calls this first (protected by Sanctum).
     */
    public function getDownloadLink(Request $request, $id)
    {
        $user = $request->user();

        // A. Verify Purchase (Security Check)
        $hasAccess = DB::table('product_user')
            ->where('user_id', $user->id)
            ->where('product_id', $id)
            ->exists();

        if (!$hasAccess) {
            return response()->json(['message' => 'Unauthorized. Purchase required.'], 403);
        }

        $product = Product::findOrFail($id);

        // B. CASE 1: External Link (Seeded Data)
        // If it starts with http, we just send it back as is.
        if (str_starts_with($product->file_url, 'http')) {
            return response()->json([
                'download_link' => $product->file_url,
                'type' => 'external'
            ]);
        }

        // C. CASE 2: Secure Local File (Lecturer Uploads)
        // Generate a Signed URL that expires in 5 minutes.
        // This URL points to the 'serveFile' method below.
        try {
            $url = URL::temporarySignedRoute(
                'marketplace.file.serve', // This MUST match the route name in api.php
                now()->addMinutes(15),     // Link allows downloading for 5 mins
                ['id' => $product->id]    // Pass the ID to the route
            );

            return response()->json([
                'download_link' => $url,
                'type' => 'local_signed'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Could not generate link'], 500);
        }
    }

    /**
     * 2. SERVE THE FILE
     * The browser calls this URL directly.
     * Laravel's 'signed' middleware automatically verifies the signature before this runs.
     */
    public function serveFile(Request $request, $id)
    {
        // Note: We don't need to check "Auth" here because the "Signature"
        // proves that a logged-in user generated this link just seconds ago.
        
        $product = Product::findOrFail($id);

        // Check if file exists in the private 'marketplace_files' folder
        if (!Storage::disk('local')->exists($product->file_url)) {
            abort(404, 'File not found on server.');
        }

        // Force the browser to download the file
        // We append .pdf (or get extension from file) to ensure browser recognizes it
        return Storage::disk('local')->download($product->file_url, $product->title . '.pdf');
    }
}