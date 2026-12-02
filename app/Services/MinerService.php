<?php

namespace App\Services;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MinerService
{
    public function create(User $user, array $data, Request $request): Miner
    {
        return DB::transaction(function () use ($user, $data, $request) {
            $miner = $user->miners()->create($data);

            // The initial pool counts as a change too (old value = null).
            $this->recordChanges($miner, $user, [
                'pool_url' => [null, $miner->pool_url],
                'worker_name' => [null, $miner->worker_name],
            ], $request);

            return $miner;
        });
    }

    public function changePool(Miner $miner, User $user, string $poolUrl, string $workerName, Request $request): Miner
    {
        return $this->updateAudited($miner, $user, [
            'pool_url' => $poolUrl,
            'worker_name' => $workerName,
        ], $request);
    }

    public function updateDetails(Miner $miner, User $user, string $name, string $ipAddress, Request $request): Miner
    {
        return $this->updateAudited($miner, $user, [
            'name' => $name,
            'ip_address' => $ipAddress,
        ], $request);
    }

    /**
     * Update the given fields and write one audit row per field that actually
     * changed. Both happen in the same transaction so we never end up with a
     * changed pool and no log entry (or the other way round).
     *
     * @param  array<string, string>  $new
     */
    private function updateAudited(Miner $miner, User $user, array $new, Request $request): Miner
    {
        return DB::transaction(function () use ($miner, $user, $new, $request) {
            // Re-read with a row lock so two concurrent edits can't both
            // record the same "old value".
            $miner = Miner::query()->lockForUpdate()->findOrFail($miner->id);

            $changes = [];
            foreach ($new as $field => $value) {
                if ($miner->{$field} !== $value) {
                    $changes[$field] = [$miner->{$field}, $value];
                }
            }

            if ($changes === []) {
                return $miner;
            }

            $miner->update($new);
            $this->recordChanges($miner, $user, $changes, $request);

            return $miner;
        });
    }

    /**
     * @param  array<string, array{0: ?string, 1: ?string}>  $changes
     */
    private function recordChanges(Miner $miner, User $user, array $changes, Request $request): void
    {
        foreach ($changes as $field => [$old, $new]) {
            $miner->auditLogs()->create([
                'user_id' => $user->id,
                'field' => $field,
                'old_value' => $old,
                'new_value' => $new,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 252),
            ]);
        }
    }
}
