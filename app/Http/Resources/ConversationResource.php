<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'name' => $this->name,
            'last_activity' => $this->last_activity?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'participants' => $this->whenLoaded('participants', fn () => UserResource::collection(
                $this->participants->whereNull('left_at')->map->user->filter()->values()
            )),
            'last_message' => MessageResource::make($this->whenLoaded('lastMessage')),
            'unread_count' => $this->when(isset($this->unread_count), $this->unread_count ?? 0),
        ];
    }
}
