<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BaaExecution;
use App\Models\User;

/**
 * Authorization rules for clinic BAA execution and retrieval.
 *
 * Owner & Admin can view BAA status, download executed agreements, and retry failed PDFs.
 * Only a verified Clinic Owner can execute a legally binding BAA.
 */
class BaaExecutionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isOwner() && $user->hasVerifiedEmail();
    }

    public function download(User $user, BaaExecution $execution): bool
    {
        return $user->isAdmin() && $user->tenant_id === $execution->tenant_id;
    }

    public function retryDocument(User $user, BaaExecution $execution): bool
    {
        return $user->isAdmin() && $user->tenant_id === $execution->tenant_id;
    }
}
