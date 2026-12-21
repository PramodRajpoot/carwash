<?php

namespace App\Http\Controllers;

use App\Models\GalleryImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class GalleryController extends Controller
{
    /**
     * Normalize incoming page query parameter to a canonical page key.
     */
    protected function normalizePageKey(?string $page): ?string
    {
        if ($page === null) {
            return null;
        }

        $key = strtolower(trim($page));
        if (in_array($key, ['become-partner', 'partner'], true)) {
            $key = 'become_partner';
        }

        return in_array($key, GalleryImage::AVAILABLE_PAGES, true) ? $key : null;
    }

    /**
     * Sanitize a pages array or JSON string to valid unique page keys.
     */
    protected function sanitizePages($rawPages): array
    {
        if (is_string($rawPages)) {
            $decoded = json_decode($rawPages, true);
            $rawPages = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($rawPages)) {
            return [];
        }

        $normalized = [];
        foreach ($rawPages as $entry) {
            if (!is_string($entry)) {
                continue;
            }
            $key = $this->normalizePageKey($entry);
            if ($key !== null && !in_array($key, $normalized, true)) {
                $normalized[] = $key;
            }
        }

        return $normalized;
    }

    /**
     * Public endpoint: active gallery images (optionally filtered by ?page=outlet).
     */
    public function index(Request $request)
    {
        $images = GalleryImage::where('is_active', true)
            ->orderBy('order')
            ->orderByDesc('id')
            ->get();

        if ($request->filled('page')) {
            $page = $this->normalizePageKey($request->query('page'));
            if ($page === null) {
                return response()->json([]);
            }

            $images = $images
                ->filter(fn (GalleryImage $item) => $item->isVisibleOnPage($page))
                ->values();
        }

        return response()->json($images);
    }

    /**
     * SuperAdmin endpoint: list all gallery images.
     */
    public function adminIndex()
    {
        return response()->json(
            GalleryImage::orderBy('order')->orderByDesc('id')->get()
        );
    }

    /**
     * SuperAdmin endpoint: upload a new gallery image.
     */
    public function store(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'caption' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'pages' => 'required',
        ]);

        $pages = $this->sanitizePages($request->input('pages', []));
        if (empty($pages)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please select at least one page where you want to show this image.',
            ], 422);
        }

        $file = $request->file('image');
        $filename = time() . '_' . uniqid() . '_gallery.' . $file->getClientOriginalExtension();
        $destinationPath = public_path('images/gallery');

        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0775, true, true);
        }
        if (File::exists($destinationPath) && !is_writable($destinationPath)) {
            @chmod($destinationPath, 0777);
        }

        if (!is_writable($destinationPath)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Server permission error: The directory "public/images/gallery" is not writable by the web server process.',
            ], 500);
        }

        $file->move($destinationPath, $filename);

        $caption = trim((string) $request->input('caption', ''));
        $location = trim((string) $request->input('location', ''));

        $galleryImage = GalleryImage::create([
            'image_path' => '/images/gallery/' . $filename,
            'caption' => $caption !== '' ? $caption : null,
            'location' => $location !== '' ? $location : null,
            'pages' => $pages,
            'order' => (GalleryImage::max('order') ?? 0) + 1,
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'gallery_image' => $galleryImage,
        ], 201);
    }

    /**
     * SuperAdmin endpoint: update gallery image metadata / visibility / image.
     */
    public function update(Request $request, $id)
    {
        $galleryImage = GalleryImage::findOrFail($id);

        $request->validate([
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'caption' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'order' => 'sometimes|integer',
            'is_active' => 'sometimes|boolean',
            'pages' => 'sometimes|array',
            'pages.*' => 'string|in:home,outlet,become_partner',
        ]);

        $data = $request->only('order', 'is_active');

        if ($request->exists('caption')) {
            $caption = trim((string) $request->input('caption', ''));
            $data['caption'] = $caption !== '' ? $caption : null;
        }

        if ($request->exists('location')) {
            $location = trim((string) $request->input('location', ''));
            $data['location'] = $location !== '' ? $location : null;
        }

        if ($request->has('pages')) {
            $data['pages'] = $this->sanitizePages($request->input('pages', []));
        }

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '_gallery.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('images/gallery');

            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0775, true, true);
            }
            if (File::exists($destinationPath) && !is_writable($destinationPath)) {
                @chmod($destinationPath, 0777);
            }
            if (!is_writable($destinationPath)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Server permission error: The directory "public/images/gallery" is not writable by the web server process.',
                ], 500);
            }

            $oldPath = public_path($galleryImage->image_path);
            $file->move($destinationPath, $filename);
            if ($galleryImage->image_path && File::exists($oldPath)) {
                File::delete($oldPath);
            }
            $data['image_path'] = '/images/gallery/' . $filename;
        }

        $galleryImage->update($data);

        return response()->json([
            'status' => 'success',
            'gallery_image' => $galleryImage->fresh(),
        ]);
    }

    /**
     * SuperAdmin endpoint: delete a gallery image.
     */
    public function destroy($id)
    {
        $galleryImage = GalleryImage::findOrFail($id);
        $path = public_path($galleryImage->image_path);
        if ($galleryImage->image_path && File::exists($path)) {
            File::delete($path);
        }
        $galleryImage->delete();

        return response()->json(['status' => 'success']);
    }
}
