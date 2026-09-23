<?php

namespace App\Livewire\Chat;

use App\Events\MessageAcked;
use App\Models\Conversation;
use App\Models\Message;
use Livewire\Component;

class Chat extends Component
{
    public $query;
    public $selectedConversation;

    public function mount()
    {
        $this->selectedConversation = Conversation::findOrFail($this->query);

        $unreadMessages = Message::where('conversation_id', $this->selectedConversation->id)
            ->where('receiver_id', auth()->id())
            ->whereNull('read_at')
            ->get();

        foreach ($unreadMessages as $message) {
            $message->read_at = now();
            $message->save();

            broadcast(new MessageAcked($message));
        }
    }

    public function render()
    {
        return view('livewire.chat.chat');
    }
}
