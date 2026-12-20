<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class BannerController extends Controller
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

        return in_array($key, Banner::AVAILABLE_PAGES, true) ? $key : null;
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

    // Public endpoint
    public function index(Request $request)
    {
        $banners = Banner::where('is_active', true)->orderBy('order')->get();

        if ($request->filled('page')) {
            $page = $this->normalizePageKey($request->query('page'));
            if ($page === null) {
                return response()->json([]);
            }

            $banners = $banners
                ->filter(fn (Banner $banner) => $banner->isVisibleOnPage($page))
                ->values();
        }

        return response()->json($banners);
    }

    // SuperAdmin endpoint
    public function adminIndex()
    {
        return response()->json(Banner::orderBy('order')->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'image'   => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'pages'   => 'nullable',
        ]);

        if ($request->has('pages') || $request->boolean('pages_provided')) {
            $pages = $this->sanitizePages($request->input('pages', []));
        } else {
            $pages = Banner::AVAILABLE_PAGES;
        }

        $file = $request->file('image');
        $filename = time() . '_banner.' . $file->getClientOriginalExtension();
        $destinationPath = public_path('images/banners');

        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0775, true, true);
        }
        if (File::exists($destinationPath) && !is_writable($destinationPath)) {
            @chmod($destinationPath, 0777);
        }

        if (!is_writable($destinationPath)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Server permission error: The directory "public/images/banners" is not writable by the web server process.'
            ], 500);
        }

        $file->move($destinationPath, $filename);

        $banner = Banner::create([
            'image_path' => '/images/banners/' . $filename,
            'order'      => (Banner::max('order') ?? 0) + 1,
            'is_active'  => true,
            'pages'      => $pages,
        ]);

        return response()->json(['status' => 'success', 'banner' => $banner]);
    }

    public function update(Request $request, $id)
    {
        $banner = Banner::findOrFail($id);
        $request->validate([
            'order'     => 'sometimes|integer',
            'is_active' => 'sometimes|boolean',
            'pages'     => 'sometimes|array',
            'pages.*'   => 'string|in:home,outlet,become_partner',
        ]);

        $data = $request->only('order', 'is_active');
        if ($request->has('pages')) {
            $data['pages'] = $this->sanitizePages($request->input('pages', []));
        }

        $banner->update($data);
        return response()->json(['status' => 'success', 'banner' => $banner->fresh()]);
    }

    public function destroy($id)
    {
        $banner = Banner::findOrFail($id);
        $path = public_path($banner->image_path);
        if (File::exists($path)) {
            File::delete($path);
        }
        $banner->delete();
        return response()->json(['status' => 'success']);
    }
}
