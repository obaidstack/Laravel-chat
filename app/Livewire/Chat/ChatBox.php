<?php

namespace App\Livewire\Chat;

use App\Events\MessageSent;
use App\Models\Message;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithFileUploads;

class ChatBox extends Component
{
    use WithFileUploads;

    public $selectedConversation;
    public string $body = '';
    public $att_file;
    public $loadedMessages;
    public bool $hasMoreMessages = false;
    public ?string $olderMessagesCursor = null;

    public function loadMessages()
    {
        $this->olderMessagesCursor = null;
        $messages = Message::where('conversation_id', $this->selectedConversation->id)
            ->orderByDesc('id')
            ->cursorPaginate(10, ['id', 'sender_id', 'body', 'attachment', 'read_at', 'created_at'], 'older_messages', $this->olderMessagesCursor);

        $this->loadedMessages = $messages->getCollection()->reverse()->values();
        $this->setOlderMessagesCursor($messages);
    }

    public function loadOlderMessages()
    {
        if (!$this->hasMoreMessages || $this->loadedMessages->isEmpty()) {
            return;
        }

        $olderMessages = Message::where('conversation_id', $this->selectedConversation->id)
            ->orderByDesc('id')
            ->cursorPaginate(10, ['id', 'sender_id', 'body', 'attachment', 'read_at', 'created_at'], 'older_messages', $this->olderMessagesCursor);

        $this->loadedMessages = $olderMessages->getCollection()
            ->reverse()
            ->values()
            ->concat($this->loadedMessages)
            ->values();

        $this->setOlderMessagesCursor($olderMessages);
    }

    private function setOlderMessagesCursor($messages): void
    {
        $this->hasMoreMessages = $messages->hasMorePages();
        $this->olderMessagesCursor = $messages->nextCursor()?->encode();
    }

    public function mount() {
        $this->loadMessages();
    }
    public function send()
    {
        $this->validate([
            // 'body' => 'required|string|max:1700',
            'body' => 'required_without:att_file|string|max:1700',
            'att_file' => 'required_without:body',
        ]);
        $filename_full = $this->att_file?->getClientOriginalName();
        $nameOnly     = pathinfo($filename_full, PATHINFO_FILENAME);
        $extension    = $this->att_file?->getClientOriginalExtension();
        $saveName = Carbon::now()->unix() . '-' . $nameOnly . '.' . $extension;
        $path = $this->att_file?->storeAs('attachments', $saveName, 'public');
        $createMessage = Message::create([
            'sender_id' => auth()->id(),
            'receiver_id' => $this->selectedConversation->getReceiver()->id,
            'conversation_id' => $this->selectedConversation->id,
            'body' => $this->body,
            'attachment' => $path
        ]);

        $this->reset('body', 'att_file');
        broadcast(new MessageSent($createMessage));

        $this->loadedMessages->push($createMessage);
        $this->dispatch('message-sent');

        $this->selectedConversation->updated_at = now();
        $this->selectedConversation->save();

        $this->dispatch('refresh')->to('chat.chat-list');

    }

    public function receiveMessage(array $message): void
    {
        if ((int) ($message['conversation_id'] ?? 0) !== (int) $this->selectedConversation->id) {
            return;
        }

        if ((int) ($message['sender_id'] ?? 0) === (int) auth()->id()) {
            return;
        }

        $receivedMessage = Message::find($message['id'] ?? null);

        if (! $receivedMessage || $this->loadedMessages->contains('id', $receivedMessage->id)) {
            return;
        }

        $this->loadedMessages->push($receivedMessage);
        $this->dispatch('message-sent');
    }

    public function acknowledgeMessage(array $message): void
    {
        if ((int) ($message['conversation_id'] ?? 0) !== (int) $this->selectedConversation->id) {
            return;
        }

        if ((int) ($message['sender_id'] ?? 0) !== (int) auth()->id()) {
            return;
        }

        $messageId = $message['id'] ?? null;

        if (! $messageId) {
            return;
        }

        $localMessage = $this->loadedMessages->firstWhere('id', $messageId);

        if ($localMessage) {
            $localMessage->read_at = now();
        }

        Message::whereKey($messageId)->update(['read_at' => now()]);
    }

    public function render()
    {
        return view('livewire.chat.chat-box');
    }
}
