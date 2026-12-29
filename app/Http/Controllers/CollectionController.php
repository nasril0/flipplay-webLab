<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CollectionController extends Controller
{
    public function users(): AnonymousResourceCollection
    {
        return UserResource::collection(User::with('media')->latest()->get());
    }

    public function index(User $user): AnonymousResourceCollection
    {
        return MediaResource::collection($user->media()->latest('media.created_at')->get());
    }

    public function store(Request $request, User $user, Media $media): JsonResponse
    {
        if ($user->media()->where('media.id', $media->id)->exists()) {
            return response()->json([
                'message' => "Media '{$media->title}' sudah ada di koleksi {$user->name}.",
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->media()->attach($media);

        return (new MediaResource($media->load('users')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(User $user, Media $media): Response
    {
        if (! $user->media()->where('media.id', $media->id)->exists()) {
            abort(Response::HTTP_NOT_FOUND, "Media '{$media->title}' tidak ada di koleksi {$user->name}.");
        }

        $user->media()->detach($media);

        return response()->noContent();
    }
}
