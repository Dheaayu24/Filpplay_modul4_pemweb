<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayModul5Test extends TestCase
{
    use RefreshDatabase;

    public function test_register_hashes_password_assigns_default_user_role_and_returns_jwt(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Rani Putri',
            'email' => 'rani@flipplay.test',
            'password' => 'secret123',
            'role' => 'creator', // must be ignored, default is user
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'access_token',
                'token_type',
                'expires_in',
                'user' => ['id', 'name', 'email', 'role'],
            ])
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('token_type', 'bearer');

        $user = User::where('email', 'rani@flipplay.test')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertNotSame('secret123', $user->password);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_login_me_and_logout_invalidates_token(): void
    {
        User::factory()->create([
            'email' => 'dhea@flipplay.test',
            'password' => 'password',
            'role' => 'user',
        ]);

        // Wrong password -> 401
        $this->postJson('/api/auth/login', [
            'email' => 'dhea@flipplay.test',
            'password' => 'wrong-password',
        ])->assertStatus(401);

        // Valid login -> 200 with JWT token
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'dhea@flipplay.test',
            'password' => 'password',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('user.email', 'dhea@flipplay.test')
            ->assertJsonPath('user.role', 'user');

        $token = $loginResponse->json('access_token');
        $this->assertNotEmpty($token);

        // Access /api/auth/me with valid token -> 200
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'dhea@flipplay.test');

        // Logout -> 200
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertStatus(200)
            ->assertJsonPath('message', 'Logout berhasil, token telah dinonaktifkan');

        // Reuse logged-out token -> 401
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_protected_routes_return_401_without_or_with_invalid_token(): void
    {
        $user = User::factory()->create();

        // Missing token
        $this->getJson('/api/auth/me')->assertStatus(401);
        $this->postJson('/api/auth/logout')->assertStatus(401);
        $this->getJson('/api/users')->assertStatus(401);
        $this->getJson("/api/users/{$user->id}/collection")->assertStatus(401);
        $this->getJson('/api/creator/media')->assertStatus(401);
        $this->postJson('/api/creator/media', [])->assertStatus(401);

        // Invalid token
        $this->withHeader('Authorization', 'Bearer invalid.token.here')
            ->getJson('/api/auth/me')
            ->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer invalid.token.here')
            ->getJson('/api/creator/media')
            ->assertStatus(401);
    }

    public function test_rbac_blocks_regular_user_from_creator_studio(): void
    {
        $regularUser = User::factory()->create(['role' => 'user']);
        $token = auth('api')->login($regularUser);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/creator/media')
            ->assertStatus(403);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/creator/media', [
                'title' => 'Unauthorized Anime',
                'type' => 'anime',
                'genre' => 'Action',
                'year' => 2025,
                'episodes' => 12,
            ])->assertStatus(403);
    }

    public function test_creator_studio_crud_and_thumbnail_upload_replacement_and_deletion(): void
    {
        Storage::fake('public');

        $creator = User::factory()->creator()->create([
            'email' => 'creator@flipplay.test',
        ]);
        $token = auth('api')->login($creator);
        $headers = ['Authorization' => "Bearer {$token}"];

        // 1. Create with JPG thumbnail
        $firstThumb = UploadedFile::fake()->image('poster1.jpg', 400, 600);
        $createResponse = $this->withHeaders($headers)->post('/api/creator/media', [
            'title' => 'Dandadan',
            'type' => 'anime',
            'genre' => 'Action',
            'year' => 2024,
            'episodes' => 12,
            'thumbnail' => $firstThumb,
        ], ['Accept' => 'application/json']);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.title', 'Dandadan')
            ->assertJsonPath('data.creator_id', $creator->id);

        $mediaId = $createResponse->json('data.id');
        $firstPath = $createResponse->json('data.thumbnail');
        $firstUrl = $createResponse->json('data.thumbnail_url');

        $this->assertNotNull($firstPath);
        $this->assertStringContainsString('/storage/' . $firstPath, $firstUrl);
        Storage::disk('public')->assertExists($firstPath);

        // 2. Read in Creator Studio & Public Media
        $this->withHeaders($headers)->getJson("/api/creator/media/{$mediaId}")
            ->assertStatus(200)
            ->assertJsonPath('data.thumbnail', $firstPath);

        $this->getJson("/api/media/{$mediaId}")
            ->assertStatus(200)
            ->assertJsonPath('data.thumbnail_url', $firstUrl);

        // 3. Update with WebP thumbnail -> deletes old thumbnail
        $secondThumb = UploadedFile::fake()->image('poster2.webp', 400, 600);
        $updateResponse = $this->withHeaders($headers)->post("/api/creator/media/{$mediaId}", [
            '_method' => 'PATCH',
            'episodes' => 24,
            'thumbnail' => $secondThumb,
        ], ['Accept' => 'application/json']);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('data.episodes', 24);

        $secondPath = $updateResponse->json('data.thumbnail');
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // 4. Delete media -> deletes current thumbnail
        $this->withHeaders($headers)->deleteJson("/api/creator/media/{$mediaId}")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Konten berhasil dihapus dari Creator Studio');

        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_thumbnail_validation_rejects_invalid_format_and_oversized_file(): void
    {
        Storage::fake('public');

        $creator = User::factory()->creator()->create();
        $token = auth('api')->login($creator);
        $headers = ['Authorization' => "Bearer {$token}"];

        // Invalid extension (pdf/gif)
        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->withHeaders($headers)->post('/api/creator/media', [
            'title' => 'Invalid File Media',
            'type' => 'anime',
            'genre' => 'Action',
            'year' => 2024,
            'episodes' => 12,
            'thumbnail' => $invalidFile,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['thumbnail']);

        // Oversized (> 2048 KB)
        $oversizedImage = UploadedFile::fake()->image('huge.png')->size(2500);
        $this->withHeaders($headers)->post('/api/creator/media', [
            'title' => 'Huge Thumbnail Media',
            'type' => 'anime',
            'genre' => 'Action',
            'year' => 2024,
            'episodes' => 12,
            'thumbnail' => $oversizedImage,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['thumbnail']);
    }
}
