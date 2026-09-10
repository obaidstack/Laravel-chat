<?php

namespace App\Livewire\Chat;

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
}
