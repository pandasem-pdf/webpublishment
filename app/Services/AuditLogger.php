<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $changes
     */
    public function log(
        string $action,
        Model $subject,
        array $changes = [],
        ?string $reason = null,
        ?User $actor = null,
    ): AuditEvent {
        $actor ??= Auth::user();

        return AuditEvent::create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id' => $subject->getKey(),
            'changes' => $changes === [] ? null : $changes,
            'reason' => $reason,
            'ip_address' => request()?->ip(),
        ]);
    }
}
