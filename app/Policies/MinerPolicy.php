<?php

namespace App\Policies;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MinerPolicy
{
    public function view(User $user, Miner $miner): Response
    {
        return $this->ownedBy($user, $miner);
    }

    public function update(User $user, Miner $miner): Response
    {
        return $this->ownedBy($user, $miner);
    }

    public function delete(User $user, Miner $miner): Response
    {
        return $this->ownedBy($user, $miner);
    }

    /**
     * 404 instead of 403 so nobody can probe which miner IDs exist.
     */
    private function ownedBy(User $user, Miner $miner): Response
    {
        return $miner->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
