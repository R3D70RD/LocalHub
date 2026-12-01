<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->membreDe($user->id_utilisateur) !== null;
    }

    public function send(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    public function deleteMessage(User $user, Conversation $conversation, Message $message): bool
    {
        return $this->view($user, $conversation)
            && (int) $message->id_conversation === (int) $conversation->id_conversation
            && (int) $message->id_expediteur === (int) $user->id_utilisateur
            && ! $message->trashed();
    }
}
