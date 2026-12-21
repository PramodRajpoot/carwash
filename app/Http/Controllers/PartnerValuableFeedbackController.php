<?php

namespace App\Http\Controllers;

use App\Models\PartnerValuableFeedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PartnerValuableFeedbackController extends Controller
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

        return in_array($key, PartnerValuableFeedback::AVAILABLE_PAGES, true) ? $key : null;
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

    public function index(Request $request)
    {
        $feedbacks = PartnerValuableFeedback::where('is_active', true)->latest()->get();

        if ($request->filled('page')) {
            $page = $this->normalizePageKey($request->query('page'));
            if ($page === null) {
                return response()->json([]);
            }

            $feedbacks = $feedbacks
                ->filter(fn (PartnerValuableFeedback $item) => $item->isVisibleOnPage($page))
                ->values();
        }

        return response()->json($feedbacks);
    }

    public function adminIndex()
    {
        return response()->json(PartnerValuableFeedback::latest()->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'quote' => 'required|string',
            'is_active' => 'boolean',
            'pages' => 'nullable',
            'thumbnail' => 'nullable|image|max:2048',
            'video' => 'nullable|mimes:mp4,webm,ogg,mov|max:51200',
        ]);

        if ($request->has('pages') || $request->boolean('pages_provided')) {
            $pages = $this->sanitizePages($request->input('pages', []));
        } else {
            $pages = PartnerValuableFeedback::AVAILABLE_PAGES;
        }

        $data = [
            'name' => $validated['name'] ?? null,
            'city' => $validated['city'] ?? null,
            'quote' => $validated['quote'],
            'is_active' => $validated['is_active'] ?? true,
            'pages' => $pages,
        ];

        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('public/partner-feedback/thumbnails');
            $data['thumbnail_path'] = Storage::url($path);
        }

        if ($request->hasFile('video')) {
            $path = $request->file('video')->store('public/partner-feedback/videos');
            $data['video_path'] = Storage::url($path);
        }

        $feedback = PartnerValuableFeedback::create($data);
        return response()->json($feedback, 201);
    }

    public function update(Request $request, $id)
    {
        $feedback = PartnerValuableFeedback::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|nullable|string|max:255',
            'city' => 'sometimes|nullable|string|max:255',
            'quote' => 'sometimes|string',
            'is_active' => 'boolean',
            'pages' => 'sometimes|nullable',
            'thumbnail' => 'nullable|image|max:2048',
            'video' => 'nullable|mimes:mp4,webm,ogg,mov|max:51200',
        ]);

        foreach (['name', 'city', 'quote', 'is_active'] as $field) {
            if (array_key_exists($field, $validated)) {
                $feedback->{$field} = $validated[$field];
            }
        }

        if ($request->has('pages') || $request->boolean('pages_provided')) {
            $feedback->pages = $this->sanitizePages($request->input('pages', []));
        }

        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('public/partner-feedback/thumbnails');
            $feedback->thumbnail_path = Storage::url($path);
        }

        if ($request->hasFile('video')) {
            $path = $request->file('video')->store('public/partner-feedback/videos');
            $feedback->video_path = Storage::url($path);
        }

        $feedback->save();
        return response()->json($feedback);
    }

    public function destroy($id)
    {
        $feedback = PartnerValuableFeedback::findOrFail($id);
        $feedback->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }
}
