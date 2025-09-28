<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageController extends Controller
{
    /**
     * Upload product images
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'images' => 'required|array|max:10',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB max
        ]);

        $uploadedImages = [];
        $tenant = $request->attributes->get('tenant');

        foreach ($request->file('images') as $image) {
            $filename = $this->generateFilename($image, $tenant->id);
            $path = $image->storeAs("tenants/{$tenant->id}/products", $filename, 'public');
            
            $uploadedImages[] = [
                'filename' => $filename,
                'path' => $path,
                'url' => Storage::url($path),
                'size' => $image->getSize(),
                'mime_type' => $image->getMimeType(),
            ];
        }

        return response()->json([
            'message' => 'Images uploaded successfully',
            'data' => $uploadedImages
        ], 201);
    }

    /**
     * Delete product image
     */
    public function delete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => 'required|string',
        ]);

        $tenant = $request->attributes->get('tenant');
        $path = $validated['path'];

        // Ensure the path belongs to this tenant
        if (!str_starts_with($path, "tenants/{$tenant->id}/")) {
            return response()->json(['error' => 'Unauthorized to delete this image'], 403);
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        return response()->json(['message' => 'Image deleted successfully']);
    }

    /**
     * Get tenant's uploaded images
     */
    public function index(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $directory = "tenants/{$tenant->id}/products";
        
        $images = collect(Storage::disk('public')->files($directory))
            ->map(function ($path) {
                return [
                    'path' => $path,
                    'url' => Storage::url($path),
                    'filename' => basename($path),
                    'size' => Storage::disk('public')->size($path),
                    'last_modified' => Storage::disk('public')->lastModified($path),
                ];
            })
            ->sortByDesc('last_modified')
            ->values();

        return response()->json(['data' => $images]);
    }

    /**
     * Generate unique filename for uploaded image
     */
    private function generateFilename($image, int $tenantId): string
    {
        $extension = $image->getClientOriginalExtension();
        $timestamp = now()->format('Y-m-d_H-i-s');
        $random = Str::random(8);
        
        return "{$tenantId}_{$timestamp}_{$random}.{$extension}";
    }
}
