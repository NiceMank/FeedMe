<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'message' => $this->message,
            'message_type' => $this->message_type,
            'file_url' => $this->file_path
                ? Storage::disk('uploads')->url($this->file_path)
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'sender' => UserResource::make($this->whenLoaded('sender')),
        ];
    }
}
