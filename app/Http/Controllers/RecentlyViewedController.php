<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecentlyViewedResource;
use App\Models\Media;
use App\Models\RecentlyViewedMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RecentlyViewedController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $items = RecentlyViewedMedia::query()
            ->where('user_id', $request->user('api')->id)
            ->with('media')
            ->orderByDesc('visited_at')
            ->orderByDesc('id')
            ->get();

        return RecentlyViewedResource::collection($items);
    }

    public function store(Request $request, Media $media): RecentlyViewedResource
    {
        $userId = $request->user('api')->id;
        $visitedAt = now()->format('Y-m-d H:i:s.u');

        RecentlyViewedMedia::query()->upsert(
            [[
                'user_id' => $userId,
                'media_id' => $media->id,
                'visited_at' => $visitedAt,
            ]],
            ['user_id', 'media_id'],
            ['visited_at'],
        );

        $item = RecentlyViewedMedia::query()
            ->where('user_id', $userId)
            ->where('media_id', $media->id)
            ->firstOrFail();

        $item->setRelation('media', $media);

        return new RecentlyViewedResource($item);
    }

    public function destroy(Request $request, Media $media): Response
    {
        $deleted = RecentlyViewedMedia::query()
            ->where('user_id', $request->user('api')->id)
            ->where('media_id', $media->id)
            ->delete();

        if ($deleted === 0) {
            abort(Response::HTTP_NOT_FOUND, 'Media tidak ada di riwayat kunjungan Anda.');
        }

        return response()->noContent();
    }
}
