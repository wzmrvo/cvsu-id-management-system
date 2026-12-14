<?php

namespace App\Policies;

use App\Enums\ApprovalStatus;
use App\Enums\MessageThreadKind;
use App\Enums\MessageThreadStatus;
use App\Models\MessageRecipient;
use App\Models\MessageThread;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MessageThreadPolicy
{
    public function view(User $user, MessageThread $thread): Response
    {
        if (! $this->isActiveApproved($user)) {
            return Response::denyAsNotFound();
        }

        if ($user->isStudent()) {
            $isCreator = (int) $thread->created_by === (int) $user->id;
            $isRecipient = MessageRecipient::query()
                ->where('user_id', $user->id)
                ->whereHas('message', fn ($q) => $q->where('thread_id', $thread->id))
                ->exists();

            return ($isCreator || $isRecipient)
                ? Response::allow()
                : Response::denyAsNotFound();
        }

        if ($user->isRegistrar()) {
            if ($thread->kind === MessageThreadKind::Announcement) {
                return Response::allow();
            }

            $isCreator = (int) $thread->created_by === (int) $user->id;
            $creatorIsStudent = $thread->creator?->isStudent() ?? false;
            $isRecipient = MessageRecipient::query()
                ->where('user_id', $user->id)
                ->whereHas('message', fn ($q) => $q->where('thread_id', $thread->id))
                ->exists();

            return ($isCreator || $creatorIsStudent || $isRecipient)
                ? Response::allow()
                : Response::denyAsNotFound();
        }

        if ($user->isAdmin()) {
            $isCreator = (int) $thread->created_by === (int) $user->id;
            $isRecipient = MessageRecipient::query()
                ->where('user_id', $user->id)
                ->whereHas('message', fn ($q) => $q->where('thread_id', $thread->id))
                ->exists();

            return ($isCreator || $isRecipient || $thread->kind === MessageThreadKind::Announcement)
                ? Response::allow()
                : Response::denyAsNotFound();
        }

        return Response::denyAsNotFound();
    }

    public function reply(User $user, MessageThread $thread): Response
    {
        if ($thread->kind === MessageThreadKind::Announcement) {
            return Response::deny('Announcements do not accept replies.');
        }

        if ($thread->status === MessageThreadStatus::Closed && $user->isStudent()) {
            return Response::deny('This thread is closed.');
        }

        return $this->view($user, $thread);
    }

    public function manage(User $user, MessageThread $thread): bool
    {
        return $this->isActiveApproved($user) && ($user->isRegistrar() || $user->isAdmin());
    }

    private function isActiveApproved(User $user): bool
    {
        return $user->is_active && $user->approval_status === ApprovalStatus::Approved;
    }
}
