<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'genre' => $this->genre,
            'year' => $this->year,
            'rating' => $this->rating,
            'episodes' => $this->episodes,
            'studio' => $this->studio,
            'chapters' => $this->chapters,
            'volumes' => $this->volumes,
            'author' => $this->author,
            'network' => $this->network,
            'country' => $this->country,
            'status' => $this->status,

            'thumbnail_url' => $this->thumbnail
                ? Storage::disk('public')->url($this->thumbnail)
                : null,

            'users' => UserResource::collection($this->whenLoaded('users')),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
