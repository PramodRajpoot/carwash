<?php

namespace Tests\Feature;

use App\Mail\AccountDeletionMail;
use App\Models\AccountDeletionRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use DatabaseTransactions;

    private function createUser(string $role = 'customer'): User
    {
        $suffix = uniqid();
        return User::create([
            'name'     => ucfirst($role) . ' ' . $suffix,
            'email'    => $role . '_' . $suffix . '@example.com',
            'phone'    => '9' . str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT),
            'password' => Hash::make('password123'),
            'role'     => $role,
            'status'   => 'active',
        ]);
    }

    public function test_public_delete_account_webpage_returns_200(): void
    {
        $response = $this->get('/delete-account');
        $response->assertStatus(200);
    }

    public function test_public_user_can_submit_account_deletion_request_and_prevents_duplicates(): void
    {
        Mail::fake();

        $customer = $this->createUser('customer');

        $response = $this->postJson('/api/account-deletion-request', [
            'name'             => $customer->name,
            'email'            => $customer->email,
            'phone'            => $customer->phone,
            'reason'           => 'No longer using the service',
            'confirm_deletion' => true,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('request.email', strtolower($customer->email))
            ->assertJsonPath('request.source', 'web_public')
            ->assertJsonPath('request.status', 'pending')
            ->assertJsonPath('request.user_id', $customer->id);

        Mail::assertSent(AccountDeletionMail::class, function ($mail) use ($customer) {
            return $mail->hasTo(strtolower($customer->email)) && $mail->eventType === 'submitted';
        });

        // Duplicate pending submission should return 409
        $dup = $this->postJson('/api/account-deletion-request', [
            'name'             => $customer->name,
            'email'            => $customer->email,
            'confirm_deletion' => true,
        ]);

        $dup->assertStatus(409)
            ->assertJsonPath('already_pending', true);
    }

    public function test_authenticated_customer_can_submit_check_and_cancel_deletion_request(): void
    {
        Mail::fake();

        $customer = $this->createUser('customer');

        $submit = $this->actingAs($customer, 'sanctum')->postJson('/api/auth/deletion-request', [
            'reason'           => 'Switching devices',
            'source'           => 'mobile_app',
            'confirm_deletion' => true,
        ]);

        $submit->assertStatus(201)
            ->assertJsonPath('request.source', 'mobile_app')
            ->assertJsonPath('request.status', 'pending');

        $status = $this->actingAs($customer, 'sanctum')->getJson('/api/auth/deletion-request');
        $status->assertStatus(200)
            ->assertJsonPath('request.reference_code', $submit->json('request.reference_code'));

        $cancel = $this->actingAs($customer, 'sanctum')->deleteJson('/api/auth/deletion-request');
        $cancel->assertStatus(200)
            ->assertJsonPath('request.status', 'cancelled');
    }

    public function test_admin_can_list_and_approve_deletion_which_deletes_user_and_data(): void
    {
        Mail::fake();

        $admin = $this->createUser('admin');
        $customer = $this->createUser('customer');

        $vehicle = Vehicle::create([
            'customer_id'  => $customer->id,
            'vehicle_type' => 'sedan',
            'make_model'   => 'Honda City',
            'plate_number' => 'DL01AB1234',
        ]);

        $customer->createToken('mobile-token');

        $submit = $this->actingAs($customer, 'sanctum')->postJson('/api/auth/deletion-request', [
            'reason'           => 'Please delete my account',
            'source'           => 'mobile_app',
            'confirm_deletion' => true,
        ]);

        $requestId = $submit->json('request.id');

        // Customer cannot access admin endpoint
        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/admin/deletion-requests')
            ->assertStatus(403);

        // Admin can list requests
        $list = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/deletion-requests?status=pending');
        $list->assertStatus(200);
        $this->assertTrue(collect($list->json('requests.data'))->contains('id', $requestId));

        // Admin approves and deletes account
        $approve = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/deletion-requests/{$requestId}/approve-delete", [
                'admin_notes' => 'Verified and deleted as requested.',
            ]);

        $approve->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('request.status', 'completed');

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $this->assertDatabaseMissing('vehicles', ['id' => $vehicle->id]);
        $this->assertDatabaseHas('account_deletion_requests', [
            'id'           => $requestId,
            'status'       => 'completed',
            'processed_by' => $admin->id,
        ]);

        Mail::assertSent(AccountDeletionMail::class, function ($mail) use ($customer) {
            return $mail->hasTo(strtolower($customer->email)) && $mail->eventType === 'completed';
        });
    }

    public function test_super_admin_can_reject_deletion_request(): void
    {
        Mail::fake();

        $superAdmin = $this->createUser('super_admin');
        $customer = $this->createUser('customer');

        $req = AccountDeletionRequest::create([
            'reference_code' => 'DEL-TEST-' . strtoupper(uniqid()),
            'user_id'        => $customer->id,
            'name'           => $customer->name,
            'email'          => strtolower($customer->email),
            'source'         => 'web_profile',
            'status'         => 'pending',
        ]);

        $reject = $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/super-admin/deletion-requests/{$req->id}", [
                'status'      => 'rejected',
                'admin_notes' => 'Pending active booking dispute.',
            ]);

        $reject->assertStatus(200)
            ->assertJsonPath('request.status', 'rejected')
            ->assertJsonPath('request.admin_notes', 'Pending active booking dispute.');

        $this->assertDatabaseHas('users', ['id' => $customer->id]);
    }
}
