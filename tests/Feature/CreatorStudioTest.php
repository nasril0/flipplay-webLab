<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class CreatorStudioTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'title' => 'Jujutsu Kaisen',
            'type' => 'anime',
            'genre' => 'Action, Supernatural',
            'year' => 2020,
            'rating' => 8.9,
            'episodes' => 47,
            'studio' => 'MAPPA',
            'status' => 'ongoing',
        ], $override);
    }

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }

    public function test_creator_studio_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/creator/media')->assertUnauthorized();
        $this->postJson('/api/creator/media', $this->payload())->assertUnauthorized();
    }

    public function test_creator_studio_dengan_role_user_ditolak(): void
    {
        $user = User::factory()->create();
        $token = $this->tokenFor($user);

        $this->withToken($token)
            ->getJson('/api/creator/media')
            ->assertForbidden()
            ->assertJsonPath('your_role', 'user');

        $this->withToken($token)
            ->postJson('/api/creator/media', $this->payload())
            ->assertForbidden();
    }

    public function test_creator_dapat_melihat_daftar_creator_studio(): void
    {
        Media::factory()->count(3)->create();
        $creator = User::factory()->creator()->create();

        $this->withToken($this->tokenFor($creator))
            ->getJson('/api/creator/media')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_creator_dapat_menyimpan_media_dengan_thumbnail(): void
    {
        Storage::fake('public');
        $creator = User::factory()->creator()->create();

        $response = $this->withToken($this->tokenFor($creator))
            ->post('/api/creator/media', $this->payload([
                'thumbnail' => UploadedFile::fake()->image('cover.jpg', 600, 400)->size(500),
            ]), ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Jujutsu Kaisen');

        $this->assertNotNull($response->json('data.thumbnail_url'));

        $media = Media::where('title', 'Jujutsu Kaisen')->firstOrFail();

        $this->assertNotNull($media->thumbnail);
        Storage::disk('public')->assertExists($media->thumbnail);
    }

    public function test_upload_gagal_bila_tipe_file_tidak_valid(): void
    {
        Storage::fake('public');
        $creator = User::factory()->creator()->create();

        $this->withToken($this->tokenFor($creator))
            ->post('/api/creator/media', $this->payload([
                'thumbnail' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('thumbnail');
    }

    public function test_upload_gagal_bila_ukuran_melebihi_2mb(): void
    {
        Storage::fake('public');
        $creator = User::factory()->creator()->create();

        $this->withToken($this->tokenFor($creator))
            ->post('/api/creator/media', $this->payload([
                'thumbnail' => UploadedFile::fake()->image('besar.jpg', 600, 400)->size(3000),
            ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('thumbnail');
    }

    public function test_creator_dapat_memperbarui_media_dan_mengganti_thumbnail(): void
    {
        Storage::fake('public');
        $creator = User::factory()->creator()->create();

        $thumbnailLama = UploadedFile::fake()->image('lama.jpg', 600, 400)->store('thumbnails', 'public');
        $media = Media::factory()->create(['thumbnail' => $thumbnailLama]);

        $response = $this->withToken($this->tokenFor($creator))
            ->post("/api/creator/media/{$media->id}", [
                '_method' => 'PUT',
                'rating' => 9.1,
                'thumbnail' => UploadedFile::fake()->image('baru.jpg', 600, 400),
            ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('data.rating', 9.1);

        $media->refresh();

        Storage::disk('public')->assertMissing($thumbnailLama);
        Storage::disk('public')->assertExists($media->thumbnail);
    }

    public function test_creator_dapat_menghapus_media_beserta_thumbnail(): void
    {
        Storage::fake('public');
        $creator = User::factory()->creator()->create();

        $thumbnail = UploadedFile::fake()->image('hapus.jpg', 600, 400)->store('thumbnails', 'public');
        $media = Media::factory()->create(['thumbnail' => $thumbnail]);

        $this->withToken($this->tokenFor($creator))
            ->deleteJson("/api/creator/media/{$media->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($thumbnail);
    }

    public function test_endpoint_lama_modul_4_tetap_ada_dan_kini_dibatasi_role(): void
    {
        $this->getJson('/api/media')->assertOk();

        $user = User::factory()->create();
        $this->withToken($this->tokenFor($user))
            ->postJson('/api/media', $this->payload(['title' => 'Ditolak']))
            ->assertForbidden();
    }

    public function test_creator_tetap_dapat_menulis_lewat_endpoint_lama_modul_4(): void
    {
        $creator = User::factory()->creator()->create();

        $this->withToken($this->tokenFor($creator))
            ->postJson('/api/media', $this->payload(['title' => 'Disetujui']))
            ->assertCreated();
    }
}
