<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class GroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'privacy' => $this->privacy,
            'cover_image_url' => $this->cover_image
                ? Storage::disk('uploads')->url($this->cover_image)
                : null,
            'members_count' => $this->members_count,
            'created_at' => $this->created_at?->toIso8601String(),
            'creator' => UserResource::make($this->whenLoaded('creator')),
            'is_member' => $this->when(isset($this->is_member), (bool) ($this->is_member ?? false)),
            'my_role' => $this->when(isset($this->my_role), $this->my_role ?? null),
        ];
    }
}
