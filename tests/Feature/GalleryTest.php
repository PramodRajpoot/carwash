<?php

namespace Tests\Feature;

use App\Models\GalleryImage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use DatabaseTransactions;

    protected array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $relativePath) {
            $full = public_path($relativePath);
            if ($relativePath && File::exists($full)) {
                File::delete($full);
            }
        }
        parent::tearDown();
    }

    public function test_super_admin_can_upload_gallery_images_with_optional_caption_location_and_page_visibility(): void
    {
        GalleryImage::query()->update(['is_active' => false]);

        $superAdmin = User::create([
            'name' => 'Gallery Super Admin',
            'email' => 'gallery-sa-' . uniqid() . '@carwash.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        // Requires pages selection on upload
        $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/super-admin/gallery', [
                'image' => UploadedFile::fake()->image('bay.jpg', 800, 600),
                'pages' => [],
            ])
            ->assertStatus(422);

        // Upload without optional caption & location for outlet page
        $res1 = $this->actingAs($superAdmin, 'sanctum')
            ->post('/api/super-admin/gallery', [
                'image' => UploadedFile::fake()->image('outlet-only.jpg', 800, 600),
                'pages' => ['outlet'],
            ])
            ->assertCreated();

        $img1 = $res1->json('gallery_image');
        $this->createdFiles[] = $img1['image_path'];
        $this->assertNull($img1['caption']);
        $this->assertNull($img1['location']);
        $this->assertEquals(['outlet'], $img1['pages']);

        // Upload with caption & location for home page only
        $res2 = $this->actingAs($superAdmin, 'sanctum')
            ->post('/api/super-admin/gallery', [
                'image' => UploadedFile::fake()->image('home-only.jpg', 800, 600),
                'caption' => 'Foam Wash Bay',
                'location' => 'Shahdara, Delhi',
                'pages' => ['home'],
            ])
            ->assertCreated();

        $img2 = $res2->json('gallery_image');
        $this->createdFiles[] = $img2['image_path'];
        $this->assertEquals('Foam Wash Bay', $img2['caption']);
        $this->assertEquals('Shahdara, Delhi', $img2['location']);
        $this->assertEquals(['home'], $img2['pages']);

        // Public outlet gallery returns only img1
        $outletIds = collect($this->getJson('/api/gallery?page=outlet')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEquals([$img1['id']], $outletIds);

        // SuperAdmin updates img2 to also show on outlet and clears caption
        $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/super-admin/gallery/{$img2['id']}", [
                'caption' => '',
                'location' => 'Noida Sector 18',
                'pages' => ['home', 'outlet'],
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('gallery_image.caption', null)
            ->assertJsonPath('gallery_image.location', 'Noida Sector 18')
            ->assertJsonPath('gallery_image.pages', ['home', 'outlet']);

        $outletIdsAfter = collect($this->getJson('/api/gallery?page=outlet')->assertOk()->json())
            ->pluck('id')
            ->all();
        $this->assertEquals([$img1['id'], $img2['id']], $outletIdsAfter);

        // Delete img1 via SuperAdmin endpoint
        $this->actingAs($superAdmin, 'sanctum')
            ->deleteJson("/api/super-admin/gallery/{$img1['id']}")
            ->assertOk();
        $this->assertFalse(File::exists(public_path($img1['image_path'])));
    }
}
