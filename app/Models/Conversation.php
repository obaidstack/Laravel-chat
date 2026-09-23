<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = [
        'sender_id',
        'receiver_id',
    ];

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function getReceiver() {
        if($this->sender_id === auth()->id()) {
            return User::firstWhere('id', $this->receiver_id);
        }
        else {
            return User::firstWhere('id', $this->sender_id);
        }
    }

    public function isLastMsgReadByUser(): bool {
        $user = auth()->user();
        $lastMsg = $this->messages()->latest()->first();
        if($lastMsg) {
            return $lastMsg->read_at !== null && $lastMsg->sender_id === $user->id;
        }
        return false;
    }

    public function scopeWhereNotDeleted($query) {
        $userId = auth()->id();
        return $query->where(function ($query) use($userId) {
            
            //messages not deleted
            $query->whereHas('messages', function($query) use($userId) {
                $query->where('sender_id', $userId)
                    ->whereNull('sender_deleted_at');
            })
            ->orWhereHas('messages', function ($query) use($userId) {
                $query->where('receiver_id', $userId)
                    ->whereNull('receiver_deleted_at');
            });
        })
        ->orWhereDoesntHave('messages');
    }
}
