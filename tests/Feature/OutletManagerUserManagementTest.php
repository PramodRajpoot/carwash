<?php

namespace Tests\Feature;

use App\Models\Franchisee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OutletManagerUserManagementTest extends TestCase
{
    use DatabaseTransactions;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name'     => 'Super Admin Test',
            'email'    => 'superadmin_' . uniqid() . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);
    }

    public function test_super_admin_can_create_and_update_outlet_manager_with_outlet_fields(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->actingAs($superAdmin, 'sanctum');

        $email = 'outlet_mgr_' . uniqid() . '@carwash.com';

        $createRes = $this->postJson('/api/admin/users', [
            'role'                   => 'outlet_manager',
            'outlet_owner_name'      => 'Rajesh Sharma',
            'outlet_location'        => 'Andheri West, Mumbai',
            'outlet_address'         => 'Shop 4, New Link Road, Andheri West',
            'phone'                  => '9876543210',
            'alternate_phone'        => '9876501234',
            'email'                  => $email,
            'name'                   => 'Amit Verma',
            'outlet_manager_contact' => '9123456789',
            'agreement_date'         => '2026-12-01',
            'launch_date'            => '2026-12-20',
            'outlet_status'          => 'upcoming',
            'password'               => 'secret123',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('user.role', 'outlet_manager')
            ->assertJsonPath('user.outlet_owner_name', 'Rajesh Sharma')
            ->assertJsonPath('user.outlet_location', 'Andheri West, Mumbai')
            ->assertJsonPath('user.outlet_address', 'Shop 4, New Link Road, Andheri West')
            ->assertJsonPath('user.phone', '9876543210')
            ->assertJsonPath('user.alternate_phone', '9876501234')
            ->assertJsonPath('user.name', 'Amit Verma')
            ->assertJsonPath('user.outlet_manager_contact', '9123456789')
            ->assertJsonPath('user.agreement_date', '2026-12-01')
            ->assertJsonPath('user.launch_date', '2026-12-20')
            ->assertJsonPath('user.outlet_status', 'upcoming')
            ->assertJsonPath('user.status', 'inactive');

        $userId = $createRes->json('user.id');
        $franchiseeId = $createRes->json('user.franchisee_id');
        $this->assertNotNull($franchiseeId);

        // Auto-created outlet location should not pollute Franchisees management list
        $franchiseesRes = $this->getJson('/api/admin/franchisees');
        $franchiseesRes->assertOk();
        $franchiseeIds = collect($franchiseesRes->json())->pluck('id')->all();
        $this->assertNotContains($franchiseeId, $franchiseeIds);

        // Update outlet manager to active & change fields
        $updateRes = $this->putJson("/api/admin/users/{$userId}", [
            'role'                   => 'outlet_manager',
            'outlet_owner_name'      => 'Rajesh Sharma',
            'outlet_location'        => 'Bandra West, Mumbai',
            'outlet_address'         => 'Shop 12, Hill Road, Bandra West',
            'phone'                  => '9876543210',
            'alternate_phone'        => null,
            'email'                  => $email,
            'name'                   => 'Amit Verma',
            'outlet_manager_contact' => '9988776655',
            'agreement_date'         => '2026-12-01',
            'launch_date'            => '2026-12-24',
            'outlet_status'          => 'active',
        ]);

        $updateRes->assertOk()
            ->assertJsonPath('user.outlet_location', 'Bandra West, Mumbai')
            ->assertJsonPath('user.outlet_status', 'active')
            ->assertJsonPath('user.status', 'active');

        $this->assertDatabaseHas('franchisees', [
            'id'          => $franchiseeId,
            'center_name' => 'Bandra West, Mumbai',
            'address'     => 'Shop 12, Hill Road, Bandra West',
            'status'      => 'active',
        ]);
    }

    public function test_outlet_manager_creation_validates_required_outlet_fields(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->actingAs($superAdmin, 'sanctum');

        $res = $this->postJson('/api/admin/users', [
            'role'     => 'outlet_manager',
            'name'     => 'Missing Fields Manager',
            'email'    => 'missing_' . uniqid() . '@carwash.com',
            'password' => 'secret123',
        ]);

        $res->assertStatus(422)
            ->assertJsonValidationErrors([
                'outlet_owner_name',
                'outlet_location',
                'outlet_address',
                'phone',
                'agreement_date',
                'launch_date',
                'outlet_status',
            ]);
    }

    public function test_public_centers_and_outlet_centers_endpoints_separate_doorstep_and_outlet_locations(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->actingAs($superAdmin, 'sanctum');

        $franchiseeUser = User::create([
            'name'     => 'Franchise Owner ' . uniqid(),
            'email'    => 'fran_pub_' . uniqid() . '@carwash.com',
            'password' => Hash::make('password'),
            'role'     => 'franchisee',
            'status'   => 'active',
        ]);
        $doorstepCenter = Franchisee::create([
            'user_id'            => $franchiseeUser->id,
            'center_name'        => 'Doorstep Hub Delhi ' . uniqid(),
            'address'            => 'Connaught Place',
            'city'               => 'Delhi',
            'royalty_percentage' => 10,
            'status'             => 'active',
        ]);

        $activeOutletRes = $this->postJson('/api/admin/users', [
            'role'              => 'outlet_manager',
            'outlet_owner_name' => 'Owner Active',
            'outlet_location'   => 'Andheri West Outlet',
            'outlet_address'    => 'Link Road, Mumbai',
            'phone'             => '9876543211',
            'email'             => 'active_outlet_' . uniqid() . '@carwash.com',
            'name'              => 'Active Manager',
            'agreement_date'    => '2026-12-01',
            'launch_date'       => '2026-12-20',
            'outlet_status'     => 'active',
            'password'          => 'secret123',
        ]);
        $activeOutletRes->assertCreated();
        $activeOutletUserId = $activeOutletRes->json('user.id');
        $activeOutletFranchiseeId = $activeOutletRes->json('user.franchisee_id');

        $upcomingOutletRes = $this->postJson('/api/admin/users', [
            'role'              => 'outlet_manager',
            'outlet_owner_name' => 'Owner Upcoming',
            'outlet_location'   => 'Upcoming Outlet Hidden',
            'outlet_address'    => 'Some Road',
            'phone'             => '9876543212',
            'email'             => 'upcoming_outlet_' . uniqid() . '@carwash.com',
            'name'              => 'Upcoming Manager',
            'agreement_date'    => '2026-12-01',
            'launch_date'       => '2026-12-30',
            'outlet_status'     => 'upcoming',
            'password'          => 'secret123',
        ]);
        $upcomingOutletRes->assertCreated();
        $upcomingOutletUserId = $upcomingOutletRes->json('user.id');

        $centersRes = $this->getJson('/api/centers');
        $centersRes->assertOk();
        $centerIds = collect($centersRes->json())->pluck('id')->all();
        $this->assertContains($doorstepCenter->id, $centerIds);
        $this->assertNotContains($activeOutletFranchiseeId, $centerIds);

        $outletsRes = $this->getJson('/api/outlet-centers');
        $outletsRes->assertOk();
        $outletIds = collect($outletsRes->json())->pluck('id')->all();
        $this->assertContains($activeOutletUserId, $outletIds);
        $this->assertNotContains($upcomingOutletUserId, $outletIds);
    }
}
