<?php

namespace App\Policies;

use App\Models\User;

class PollPolicy
{
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}
