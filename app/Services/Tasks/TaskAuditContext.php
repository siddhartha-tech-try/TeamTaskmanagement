<?php

namespace App\Services\Tasks;

use App\Models\User;
use Closure;

class TaskAuditContext
{
    private ?int $actorId = null;

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function runAs(User $actor, Closure $callback): mixed
    {
        $previousActorId = $this->actorId;
        $this->actorId = $actor->id;

        try {
            return $callback();
        } finally {
            $this->actorId = $previousActorId;
        }
    }

    public function actorId(): ?int
    {
        return $this->actorId ?? auth()->id();
    }
}
