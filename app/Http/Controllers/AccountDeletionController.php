<?php

namespace App\Http\Controllers;

use App\Mail\AccountDeletionMail;
use App\Models\AccountDeletionRequest;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AccountDeletionController extends Controller
{
    /**
     * Public submission endpoint (no login required, for Google Play external URL).
     */
    public function submitPublic(Request $request)
    {
        $validated = $request->validate([
            'name'             => 'required|string|min:2|max:255',
            'email'            => 'required|email|max:255',
            'phone'            => 'nullable|string|max:20',
            'reason'           => 'nullable|string|max:2000',
            'confirm_deletion' => 'accepted',
        ], [
            'name.required'             => 'Full name is required.',
            'email.required'            => 'Registered email address is required.',
            'email.email'               => 'Please enter a valid email address.',
            'confirm_deletion.accepted' => 'Please confirm that you want to request account deletion.',
        ]);

        $email = strtolower(trim($validated['email']));
        $phone = isset($validated['phone']) ? trim($validated['phone']) : null;

        $existingPending = AccountDeletionRequest::where('email', $email)
            ->whereIn('status', ['pending', 'in_review'])
            ->latest()
            ->first();

        if ($existingPending) {
            return response()->json([
                'status'          => 'error',
                'already_pending' => true,
                'message'         => 'An account deletion request is already pending for this email address (Reference: ' . $existingPending->reference_code . ').',
                'request'         => $existingPending,
            ], 409);
        }

        $matchedUser = User::where('email', $email)->first();
        if (!$matchedUser && $phone) {
            $matchedUser = User::where('phone', $phone)->first();
        }

        if ($matchedUser && $matchedUser->role === 'super_admin') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Super Admin accounts cannot be deleted via the public deletion form.',
            ], 403);
        }

        $deletionRequest = AccountDeletionRequest::create([
            'reference_code' => $this->generateReferenceCode(),
            'user_id'        => $matchedUser?->id,
            'name'           => trim($validated['name']),
            'email'          => $email,
            'phone'          => $phone ?: $matchedUser?->phone,
            'reason'         => isset($validated['reason']) ? trim($validated['reason']) : null,
            'source'         => 'web_public',
            'status'         => 'pending',
            'ip_address'     => $request->ip(),
        ]);

        $this->notifyRequester($deletionRequest, 'submitted');

        if ($matchedUser) {
            NotificationLog::create([
                'user_id' => $matchedUser->id,
                'type'    => 'account_deletion',
                'title'   => 'Account Deletion Request Received',
                'body'    => 'Your account deletion request (' . $deletionRequest->reference_code . ') has been submitted and is pending verification.',
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Your account deletion request has been submitted. Our team will verify and process it within 7 business days.',
            'request' => $deletionRequest,
        ], 201);
    }

    /**
     * Get the authenticated user's latest account deletion request.
     */
    public function myStatus(Request $request)
    {
        $user = $request->user();
        $latest = AccountDeletionRequest::where('user_id', $user->id)
            ->orWhere('email', strtolower($user->email))
            ->latest()
            ->first();

        return response()->json([
            'status'  => 'success',
            'request' => $latest,
        ]);
    }

    /**
     * Submit an account deletion request from inside the Web Dashboard or Mobile App.
     */
    public function submitAuthenticated(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'super_admin') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Super Admin accounts cannot be deleted via self-service.',
            ], 403);
        }

        $validated = $request->validate([
            'reason'           => 'nullable|string|max:2000',
            'source'           => 'nullable|in:web_profile,mobile_app',
            'confirm_deletion' => 'accepted',
        ], [
            'confirm_deletion.accepted' => 'Please confirm that you understand account deletion is permanent.',
        ]);

        $existingPending = AccountDeletionRequest::where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('email', strtolower($user->email));
            })
            ->whereIn('status', ['pending', 'in_review'])
            ->latest()
            ->first();

        if ($existingPending) {
            return response()->json([
                'status'          => 'error',
                'already_pending' => true,
                'message'         => 'You already have an active account deletion request (Reference: ' . $existingPending->reference_code . ').',
                'request'         => $existingPending,
            ], 409);
        }

        $deletionRequest = AccountDeletionRequest::create([
            'reference_code' => $this->generateReferenceCode(),
            'user_id'        => $user->id,
            'name'           => $user->name,
            'email'          => strtolower($user->email),
            'phone'          => $user->phone,
            'reason'         => isset($validated['reason']) ? trim($validated['reason']) : null,
            'source'         => $validated['source'] ?? 'web_profile',
            'status'         => 'pending',
            'ip_address'     => $request->ip(),
        ]);

        NotificationLog::create([
            'user_id' => $user->id,
            'type'    => 'account_deletion',
            'title'   => 'Account Deletion Request Submitted',
            'body'    => 'Reference ' . $deletionRequest->reference_code . ': Our team will verify and process your deletion request within 7 business days.',
        ]);

        $this->notifyRequester($deletionRequest, 'submitted');

        return response()->json([
            'status'  => 'success',
            'message' => 'Your account deletion request (' . $deletionRequest->reference_code . ') has been submitted for verification.',
            'request' => $deletionRequest,
        ], 201);
    }

    /**
     * Cancel an authenticated user's own pending deletion request.
     */
    public function cancelAuthenticated(Request $request)
    {
        $user = $request->user();

        $pending = AccountDeletionRequest::where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('email', strtolower($user->email));
            })
            ->where('status', 'pending')
            ->latest()
            ->first();

        if (!$pending) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No pending deletion request found to cancel.',
            ], 404);
        }

        $pending->update([
            'status'      => 'cancelled',
            'admin_notes' => 'Cancelled by account holder.',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Your account deletion request has been cancelled.',
            'request' => $pending->fresh(),
        ]);
    }

    /**
     * Admin / Super Admin: List all deletion requests with counts & filters.
     */
    public function index(Request $request)
    {
        if (!$this->isAdmin($request->user())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $query = AccountDeletionRequest::with([
            'user' => function ($q) {
                $q->select('id', 'name', 'email', 'phone', 'role', 'status', 'created_at')
                  ->withCount(['bookings', 'vehicles']);
            },
            'processedBy:id,name',
        ]);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $requests = $query->orderBy('created_at', 'desc')->paginate($perPage);

        $counts = [
            'all'       => AccountDeletionRequest::count(),
            'pending'   => AccountDeletionRequest::where('status', 'pending')->count(),
            'in_review' => AccountDeletionRequest::where('status', 'in_review')->count(),
            'completed' => AccountDeletionRequest::where('status', 'completed')->count(),
            'rejected'  => AccountDeletionRequest::where('status', 'rejected')->count(),
            'cancelled' => AccountDeletionRequest::where('status', 'cancelled')->count(),
        ];

        return response()->json([
            'requests' => $requests,
            'counts'   => $counts,
        ]);
    }

    /**
     * Admin / Super Admin: Update status (in_review / rejected) with notes.
     */
    public function updateStatus(Request $request, $id)
    {
        if (!$this->isAdmin($request->user())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'status'      => 'required|in:in_review,rejected,completed',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $deletionRequest = AccountDeletionRequest::findOrFail($id);

        if ($deletionRequest->status === 'completed') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Completed deletion requests cannot be modified.',
            ], 400);
        }

        $deletionRequest->status = $validated['status'];
        if (array_key_exists('admin_notes', $validated)) {
            $deletionRequest->admin_notes = $validated['admin_notes'];
        }

        if (in_array($validated['status'], ['rejected', 'completed'])) {
            $deletionRequest->processed_by = $request->user()->id;
            $deletionRequest->processed_at = now();
        }

        $deletionRequest->save();

        if ($validated['status'] === 'rejected') {
            $this->notifyRequester($deletionRequest, 'rejected');
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Deletion request updated successfully.',
            'request' => $deletionRequest->fresh(['user', 'processedBy:id,name']),
        ]);
    }

    /**
     * Admin / Super Admin: Approve request and permanently delete user & personal data.
     */
    public function approveAndDelete(Request $request, $id)
    {
        if (!$this->isAdmin($request->user())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $deletionRequest = AccountDeletionRequest::findOrFail($id);

        if ($deletionRequest->status === 'completed') {
            return response()->json([
                'status'  => 'error',
                'message' => 'This deletion request has already been completed.',
            ], 400);
        }

        $targetUser = $deletionRequest->user_id
            ? User::find($deletionRequest->user_id)
            : User::where('email', strtolower($deletionRequest->email))->first();

        if ($targetUser && $targetUser->role === 'super_admin') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Super Admin accounts cannot be deleted.',
            ], 403);
        }

        if ($targetUser && $targetUser->id === $request->user()->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You cannot delete your own active admin session.',
            ], 400);
        }

        DB::transaction(function () use ($deletionRequest, $targetUser, $request, $validated) {
            if ($targetUser) {
                if ($targetUser->avatar && !str_starts_with($targetUser->avatar, 'http')) {
                    $avatarPath = public_path($targetUser->avatar);
                    if (file_exists($avatarPath)) {
                        @unlink($avatarPath);
                    }
                }

                $targetUser->tokens()->delete();
                $targetUser->delete();
            }

            $deletionRequest->update([
                'user_id'      => null,
                'status'       => 'completed',
                'admin_notes'  => !empty($validated['admin_notes'])
                    ? trim($validated['admin_notes'])
                    : ($targetUser
                        ? 'Account and associated personal data verified and permanently deleted.'
                        : 'Verified no active account exists; request marked completed.'),
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);
        });

        $this->notifyRequester($deletionRequest->fresh(), 'completed');

        return response()->json([
            'status'  => 'success',
            'message' => $targetUser
                ? 'User account and associated data have been permanently deleted.'
                : 'No matching active user account was found; deletion request marked as completed.',
            'request' => $deletionRequest->fresh(['processedBy:id,name']),
        ]);
    }

    private function isAdmin(?User $user): bool
    {
        return $user && in_array($user->role, ['admin', 'super_admin'], true);
    }

    private function generateReferenceCode(): string
    {
        do {
            $code = 'DEL-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        } while (AccountDeletionRequest::where('reference_code', $code)->exists());

        return $code;
    }

    private function notifyRequester(AccountDeletionRequest $deletionRequest, string $eventType): void
    {
        try {
            Mail::to($deletionRequest->email)->send(new AccountDeletionMail($deletionRequest, $eventType));
        } catch (\Throwable $e) {
            Log::warning('Account deletion email failed (' . $eventType . ') for ' . $deletionRequest->email . ': ' . $e->getMessage());
        }
    }
}
