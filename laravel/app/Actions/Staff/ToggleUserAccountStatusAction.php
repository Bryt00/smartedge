<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Models\AuditLog;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class ToggleUserAccountStatusAction
{
    /**
     * Toggle a user account status between active and inactive with governance guardrails
     * preventing administrative self-lockout.
     */
    public function execute(User $targetUser, User $actor): User
    {
        if ($targetUser->id === $actor->id) {
            throw new DomainException('Administrative safeguard: You cannot suspend or deactivate your own active session account.');
        }

        return DB::transaction(function () use ($targetUser, $actor): User {
            $oldStatus = $targetUser->status;
            $newStatus = $oldStatus === 'active' ? 'inactive' : 'active';

            $targetUser->update([
                'status' => $newStatus,
            ]);

            // Immediately purge active web sessions upon administrative suspension
            if ($newStatus === 'inactive') {
                DB::table('sessions')->where('user_id', $targetUser->id)->delete();
            }

            AuditLog::record(
                'user_status_toggled',
                'user',
                (string) $targetUser->id,
                [
                    'target_email' => $targetUser->email,
                    'target_name' => $targetUser->full_name,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'toggled_by' => $actor->email,
                ],
                $actor->id
            );

            return $targetUser->fresh();
        });
    }
}

