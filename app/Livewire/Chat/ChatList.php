<?php

namespace App\Livewire\Chat;

use App\Models\Conversation;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatList extends Component
{
    public $selectedConversation;
    public $query;
    #[On('refresh')]
    public function refresh() {}
    public function render()
    {
        $user = auth()->user();
        return view('livewire.chat.chat-list', 
        [
            'conversations' => $user->conversations()
                ->withCount([
                    'messages as unread_messages_count' => fn ($query) => $query
                        ->where('receiver_id', $user->id)
                        ->whereNull('read_at'),
                ])
                ->latest('updated_at')
                ->get(),
            'userId' => $user->id,
        ]);
    }

    public function deleteByUser($id)
    {
        $userId = auth()->id();

        try {
            $conversation = Conversation::findOrFail(decrypt($id));
        } catch (\Throwable) {
            return;
        }

        $conversation->messages()->each(function (\App\Models\Message $message) use ($userId) {
            if ($message->sender_id === $userId) {
                $message->update(['sender_deleted_at' => now()]);
            } elseif ($message->receiver_id === $userId) {
                $message->update(['receiver_deleted_at' => now()]);
            }
        });

        $checkConversationDeleted = $conversation->messages()
            ->where(function ($query) use ($userId) {
                $query->where('sender_id', $userId)->orWhere('receiver_id', $userId);
            })
            ->where(function ($query) use ($userId) {
                $query->whereNull('sender_deleted_at')->orWhereNull('receiver_deleted_at');
            })
            ->doesntExist();

        if ($checkConversationDeleted) {
            $conversation->forceDelete();
        }

        $this->redirect(route('chat.index'), navigate: true);
    }
}
