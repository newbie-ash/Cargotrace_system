<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AccountSettingsService
{
    public function __construct(private AuditLogService $auditLogService) {}

    public function updateProfile(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $fields = ['name', 'email', 'phone', 'company_name'];
            $before = $user->only($fields);
            $user->fill(collect($data)->only($fields)->all());

            if (! $user->isDirty()) {
                return;
            }

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
            $this->auditLogService->log('account.profile.updated', $user, $before, $user->only($fields));
        });
    }

    public function updatePassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password) {
            $user->password = Hash::make($password);
            $user->save();
            // Never store password hashes or plaintext in the audit trail.
            $this->auditLogService->log('account.password.updated', $user);
        });
    }
}
