<?php

namespace App\Http\Controllers;

use App\Models\PartnerFeedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PartnerFeedbackController extends Controller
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
        return in_array($key, PartnerFeedback::AVAILABLE_PAGES, true) ? $key : null;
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
        $feedbacks = PartnerFeedback::where('is_active', true)->latest()->get();

        if ($request->filled('page')) {
            $page = $this->normalizePageKey($request->query('page'));
            if ($page === null) {
                return response()->json([]);
            }

            $feedbacks = $feedbacks
                ->filter(fn (PartnerFeedback $item) => $item->isVisibleOnPage($page))
                ->values();
        }

        return response()->json($feedbacks);
    }

    // Admin endpoints
    public function adminIndex()
    {
        $feedbacks = PartnerFeedback::latest()->get();
        return response()->json($feedbacks);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'city' => 'required|string|max:255',
            'quote' => 'required|string',
            'is_active' => 'boolean',
            'pages' => 'nullable',
            'thumbnail' => 'nullable|image|max:2048',
            'video' => 'nullable|mimes:mp4,webm,ogg,mov|max:51200' // max 50MB
        ]);

        if ($request->has('pages') || $request->boolean('pages_provided')) {
            $pages = $this->sanitizePages($request->input('pages', []));
        } else {
            $pages = PartnerFeedback::AVAILABLE_PAGES;
        }

        $feedbackData = [
            'city' => $validated['city'],
            'quote' => $validated['quote'],
            'is_active' => $validated['is_active'] ?? true,
            'pages' => $pages,
        ];

        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('public/feedback/thumbnails');
            $feedbackData['thumbnail_path'] = Storage::url($path);
        }

        if ($request->hasFile('video')) {
            $path = $request->file('video')->store('public/feedback/videos');
            $feedbackData['video_path'] = Storage::url($path);
        }

        $feedback = PartnerFeedback::create($feedbackData);
        return response()->json($feedback, 201);
    }

    public function update(Request $request, $id)
    {
        $feedback = PartnerFeedback::findOrFail($id);

        $validated = $request->validate([
            'city' => 'sometimes|string|max:255',
            'quote' => 'sometimes|string',
            'is_active' => 'boolean',
            'pages' => 'sometimes|nullable',
            'thumbnail' => 'nullable|image|max:2048',
            'video' => 'nullable|mimes:mp4,webm,ogg,mov|max:51200'
        ]);

        if (isset($validated['city'])) $feedback->city = $validated['city'];
        if (isset($validated['quote'])) $feedback->quote = $validated['quote'];
        if (isset($validated['is_active'])) $feedback->is_active = $validated['is_active'];
        if ($request->has('pages') || $request->boolean('pages_provided')) {
            $feedback->pages = $this->sanitizePages($request->input('pages', []));
        }

        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('public/feedback/thumbnails');
            $feedback->thumbnail_path = Storage::url($path);
        }

        if ($request->hasFile('video')) {
            $path = $request->file('video')->store('public/feedback/videos');
            $feedback->video_path = Storage::url($path);
        }

        $feedback->save();
        return response()->json($feedback);
    }

    public function destroy($id)
    {
        $feedback = PartnerFeedback::findOrFail($id);
        $feedback->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }
}
