<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePoolRequest;
use App\Models\Miner;
use App\Services\MinerService;
use Illuminate\Http\RedirectResponse;

class MinerPoolController extends Controller
{
    /**
     * Ownership is checked in UpdatePoolRequest::authorize(), validation in
     * its rules(), rate limiting on the route. By the time we get here the
     * input is trusted.
     */
    public function update(UpdatePoolRequest $request, Miner $miner, MinerService $miners): RedirectResponse
    {
        $miners->changePool(
            $miner,
            $request->user(),
            $request->validated('pool_url'),
            $request->validated('worker_name'),
            $request,
        );

        return redirect()->route('miners.show', $miner)->with('status', 'Pool settings saved.');
    }
}
