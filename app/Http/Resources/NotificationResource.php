<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'related_id' => $this->related_id,
            'is_read' => $this->is_read,
            'created_at' => $this->created_at?->toIso8601String(),
            'related_user' => UserResource::make($this->whenLoaded('relatedUser')),
        ];
    }
}
