<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    /**
     * Envoyer un message (texte et/ou fichier) + notifications aux participants.
     */
    public function store(StoreMessageRequest $request, Conversation $conversation)
    {
        $this->authorize('send', $conversation);

        $user = $request->user();

        $message = DB::transaction(function () use ($request, $conversation, $user) {
            $message = new Message(['message' => $request->validated('message')]);

            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $message->file_path = $file->store("messages/{$conversation->id}", 'uploads');
                $message->message_type = str_starts_with((string) $file->getMimeType(), 'image/') ? 'image' : 'file';
            }

            $message->conversation_id = $conversation->id;
            $message->sender_id = $user->id;
            $message->save();

            $conversation->update([
                'last_message_id' => $message->id,
                'last_activity' => $message->created_at,
            ]);

            $conversation->participants()
                ->whereNull('left_at')
                ->where('user_id', '!=', $user->id)
                ->with('user')
                ->get()
                ->each(fn ($participant) => NotificationService::send(
                    $participant->user,
                    NotificationService::TYPE_MESSAGE,
                    'Nouveau message',
                    "@{$user->username} vous a envoyé un message.",
                    $conversation->id,
                    $user,
                ));

            return $message;
        });

        // Temps réel après commit : les participants abonnés au canal reçoivent
        // le message instantanément (remplace le polling côté client).
        DB::afterCommit(fn () => broadcast(new MessageSent($message)));

        return MessageResource::make($message->load('sender'))->response()->setStatusCode(201);
    }

    /**
     * Supprimer son propre message (soft delete) + réparation de last_message.
     */
    public function destroy(Message $message)
    {
        $this->authorize('delete', $message);

        $conversation = $message->conversation;

        $message->delete();

        if ($conversation->last_message_id === $message->id) {
            $previous = $conversation->messages()
                ->whereKeyNot($message->id)
                ->latest()
                ->first();

            $conversation->update([
                'last_message_id' => $previous?->id,
                'last_activity' => $previous?->created_at ?? $conversation->created_at,
            ]);
        }

        return response()->noContent();
    }
}
