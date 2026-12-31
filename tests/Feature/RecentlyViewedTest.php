<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\RecentlyViewedMedia;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class RecentlyViewedTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }

    private function asUser(User $user): static
    {
        auth('api')->unsetToken();
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->tokenFor($user));
    }

    public function test_semua_endpoint_riwayat_wajib_token(): void
    {
        $media = Media::factory()->create();

        $this->getJson('/api/recently-viewed')->assertUnauthorized();
        $this->postJson("/api/recently-viewed/{$media->id}")->assertUnauthorized();
        $this->deleteJson("/api/recently-viewed/{$media->id}")->assertUnauthorized();

        $this->assertDatabaseCount('recently_viewed_media', 0);
    }

    public function test_kunjungan_memakai_pengguna_dari_token_dan_waktu_dari_server(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $media = Media::factory()->create();
        $visitedAt = Carbon::parse('2026-12-31 10:15:30.123456', 'UTC');
        $this->travelTo($visitedAt);

        $response = $this->asUser($user)
            ->postJson("/api/recently-viewed/{$media->id}", [
                'user_id' => $otherUser->id,
                'visited_at' => '2000-01-01 00:00:00',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.media.id', $media->id)
            ->assertJsonPath('data.visited_at', '2026-12-31T10:15:30.123456Z')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'visited_at',
                    'media' => ['id', 'title', 'type'],
                ],
            ]);

        $this->assertDatabaseHas('recently_viewed_media', [
            'user_id' => $user->id,
            'media_id' => $media->id,
            'visited_at' => '2026-12-31 10:15:30.123456',
        ]);
        $this->assertDatabaseMissing('recently_viewed_media', [
            'user_id' => $otherUser->id,
        ]);
    }

    public function test_semua_jenis_media_dapat_dicatat_sebagai_kunjungan(): void
    {
        $user = User::factory()->create();
        $types = ['anime', 'manga', 'drama', 'light_novel'];

        foreach ($types as $index => $type) {
            $media = Media::factory()->create(['type' => $type]);
            $this->travelTo(Carbon::parse('2026-12-31 11:00:00', 'UTC')->addSeconds($index));

            $this->asUser($user)
                ->postJson("/api/recently-viewed/{$media->id}")
                ->assertOk()
                ->assertJsonPath('data.media.type', $type);
        }

        $this->assertDatabaseCount('recently_viewed_media', 4);

        $response = $this->asUser($user)->getJson('/api/recently-viewed');

        $response->assertOk()->assertJsonCount(4, 'data');
        $this->assertEqualsCanonicalizing(
            $types,
            array_column(array_column($response->json('data'), 'media'), 'type'),
        );
    }

    public function test_kunjungan_ulang_tidak_duplikat_dan_memindahkan_media_ke_urutan_teratas(): void
    {
        $user = User::factory()->create();
        $first = Media::factory()->create();
        $second = Media::factory()->create();

        $this->travelTo(Carbon::parse('2026-12-31 12:00:00.100000', 'UTC'));
        $this->asUser($user)->postJson("/api/recently-viewed/{$first->id}")->assertOk();

        $this->travelTo(Carbon::parse('2026-12-31 12:00:00.200000', 'UTC'));
        $this->asUser($user)->postJson("/api/recently-viewed/{$second->id}")->assertOk();

        $this->travelTo(Carbon::parse('2026-12-31 12:00:00.300000', 'UTC'));
        $this->asUser($user)
            ->postJson("/api/recently-viewed/{$first->id}")
            ->assertOk()
            ->assertJsonPath('data.visited_at', '2026-12-31T12:00:00.300000Z');

        $response = $this->asUser($user)->getJson('/api/recently-viewed');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.media.id', $first->id)
            ->assertJsonPath('data.0.visited_at', '2026-12-31T12:00:00.300000Z')
            ->assertJsonPath('data.1.media.id', $second->id)
            ->assertJsonPath('data.1.visited_at', '2026-12-31T12:00:00.200000Z');

        $this->assertDatabaseCount('recently_viewed_media', 2);
        $this->assertSame(
            1,
            RecentlyViewedMedia::where('user_id', $user->id)->where('media_id', $first->id)->count(),
        );
    }

    public function test_daftar_riwayat_hanya_menampilkan_milik_pengguna_login_terbaru_ke_terlama(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $first = Media::factory()->create();
        $second = Media::factory()->create();
        $third = Media::factory()->create();

        $this->travelTo(Carbon::parse('2026-12-31 13:00:00', 'UTC'));
        $this->asUser($user)->postJson("/api/recently-viewed/{$first->id}")->assertOk();
        $this->travelTo(Carbon::parse('2026-12-31 13:01:00', 'UTC'));
        $this->asUser($user)->postJson("/api/recently-viewed/{$second->id}")->assertOk();

        $this->travelTo(Carbon::parse('2026-12-31 13:02:00', 'UTC'));
        $this->asUser($otherUser)->postJson("/api/recently-viewed/{$second->id}")->assertOk();
        $this->travelTo(Carbon::parse('2026-12-31 13:03:00', 'UTC'));
        $this->asUser($otherUser)->postJson("/api/recently-viewed/{$third->id}")->assertOk();

        $this->asUser($user)
            ->getJson('/api/recently-viewed')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.media.id', $second->id)
            ->assertJsonPath('data.1.media.id', $first->id);

        $this->asUser($otherUser)
            ->getJson('/api/recently-viewed')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.media.id', $third->id)
            ->assertJsonPath('data.1.media.id', $second->id)
            ->assertJsonMissing(['media' => ['id' => $first->id]]);
    }

    public function test_pengguna_dapat_menghapus_riwayat_sendiri(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create();

        $this->asUser($user)->postJson("/api/recently-viewed/{$media->id}")->assertOk();

        $this->asUser($user)
            ->deleteJson("/api/recently-viewed/{$media->id}")
            ->assertNoContent();

        $this->asUser($user)
            ->getJson('/api/recently-viewed')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->asUser($user)
            ->deleteJson("/api/recently-viewed/{$media->id}")
            ->assertNotFound();

        $this->assertDatabaseCount('recently_viewed_media', 0);
    }

    public function test_pengguna_tidak_dapat_menghapus_atau_melihat_riwayat_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $sharedMedia = Media::factory()->create();
        $otherMedia = Media::factory()->create();

        $this->travelTo(Carbon::parse('2026-12-31 14:00:00', 'UTC'));
        $this->asUser($user)->postJson("/api/recently-viewed/{$sharedMedia->id}")->assertOk();
        $this->asUser($otherUser)->postJson("/api/recently-viewed/{$sharedMedia->id}")->assertOk();

        $this->travelTo(Carbon::parse('2026-12-31 14:01:00', 'UTC'));
        $this->asUser($otherUser)->postJson("/api/recently-viewed/{$otherMedia->id}")->assertOk();

        $this->asUser($user)
            ->deleteJson("/api/recently-viewed/{$otherMedia->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('recently_viewed_media', [
            'user_id' => $otherUser->id,
            'media_id' => $otherMedia->id,
        ]);

        $this->asUser($user)
            ->deleteJson("/api/recently-viewed/{$sharedMedia->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('recently_viewed_media', [
            'user_id' => $user->id,
            'media_id' => $sharedMedia->id,
        ]);
        $this->assertDatabaseHas('recently_viewed_media', [
            'user_id' => $otherUser->id,
            'media_id' => $sharedMedia->id,
        ]);

        $this->asUser($otherUser)
            ->getJson('/api/recently-viewed')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.media.id', $otherMedia->id)
            ->assertJsonPath('data.1.media.id', $sharedMedia->id);
    }

    public function test_mencatat_media_yang_tidak_ada_menghasilkan_404(): void
    {
        $user = User::factory()->create();

        $this->asUser($user)
            ->postJson('/api/recently-viewed/999999')
            ->assertNotFound();

        $this->assertDatabaseCount('recently_viewed_media', 0);
    }

    public function test_role_creator_juga_dapat_menggunakan_riwayat(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->create();

        $this->asUser($creator)->postJson("/api/recently-viewed/{$media->id}")->assertOk();
        $this->asUser($creator)
            ->getJson('/api/recently-viewed')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->asUser($creator)
            ->deleteJson("/api/recently-viewed/{$media->id}")
            ->assertNoContent();
    }

    public function test_riwayat_ikut_terhapus_saat_media_atau_pengguna_dihapus(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create();

        $this->asUser($user)->postJson("/api/recently-viewed/{$media->id}")->assertOk();
        $media->delete();
        $this->assertDatabaseCount('recently_viewed_media', 0);

        $otherMedia = Media::factory()->create();
        $this->asUser($user)->postJson("/api/recently-viewed/{$otherMedia->id}")->assertOk();
        $user->delete();
        $this->assertDatabaseCount('recently_viewed_media', 0);
    }
}
