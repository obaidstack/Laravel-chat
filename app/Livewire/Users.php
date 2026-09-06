<?php

namespace App\Livewire;

use App\Models\Conversation;
use Livewire\Component;
use App\Models\User;

class Users extends Component
{

    public function sendMessage($userId)
    {
        $authenticatedUserId = auth()->id();
        // if conversation exists between the two users or not
        $existingConversation = Conversation::where(function ($query) use ($authenticatedUserId, $userId) {
            $query->where([
                'sender_id' => $authenticatedUserId,
                'receiver_id' => $userId
            ]);
        })->orWhere(function ($query) use ($authenticatedUserId, $userId) {
            $query->where([
                'sender_id' => $userId,
                'receiver_id' => $authenticatedUserId
            ]);
        })->first();

        if ($existingConversation) {
            // redirect to the existing conversation
            return $this->redirectRoute('chat', ['query' => $existingConversation->id]);
        }

        // create a new conversation
        $newConversation = Conversation::create([
            'sender_id' => $authenticatedUserId,
            'receiver_id' => $userId
        ]);
        return $this->redirectRoute('chat', ['query' => $newConversation->id]);
    }
    public function render()
    {
        return view('livewire.users', [
            'users' => User::where('id', '!=', auth()->id())->get()
        ]);
    }
}
