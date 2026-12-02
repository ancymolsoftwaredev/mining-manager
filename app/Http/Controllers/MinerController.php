<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMinerRequest;
use App\Http\Requests\UpdateMinerRequest;
use App\Models\Miner;
use App\Services\MinerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MinerController extends Controller
{
    private const SORTS = [
        'name' => ['name', 'asc'],
        'recent' => ['updated_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'protocol' => ['nullable', 'in:tcp,ssl'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(self::SORTS))],
        ]);

        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'name'];

        // Always scoped through the relation, never Miner::query().
        $miners = $request->user()->miners()
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('ip_address', 'like', "%{$term}%")
                    ->orWhere('pool_url', 'like', "%{$term}%")
                    ->orWhere('worker_name', 'like', "%{$term}%"));
            })
            ->when($filters['protocol'] ?? null, fn ($q, $p) => $q->where('pool_url', 'like', "stratum+{$p}://%"))
            ->orderBy($column, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('miners.index', [
            'miners' => $miners,
            'filters' => $filters,
            'total' => $request->user()->miners()->count(),
        ]);
    }

    public function create(): View
    {
        return view('miners.create');
    }

    public function store(StoreMinerRequest $request, MinerService $miners): RedirectResponse
    {
        $miner = $miners->create($request->user(), $request->validated(), $request);

        return redirect()->route('miners.show', $miner)->with('status', "{$miner->name} added.");
    }

    public function show(Miner $miner): View
    {
        Gate::authorize('view', $miner);

        $auditLogs = $miner->auditLogs()->with('user:id,name')->limit(50)->get();

        return view('miners.show', compact('miner', 'auditLogs'));
    }

    public function update(UpdateMinerRequest $request, Miner $miner, MinerService $miners): RedirectResponse
    {
        $miners->updateDetails(
            $miner,
            $request->user(),
            $request->validated('name'),
            $request->validated('ip_address'),
            $request,
        );

        return redirect()->route('miners.show', $miner)->with('status', 'Miner details saved.');
    }

    public function destroy(Miner $miner): RedirectResponse
    {
        Gate::authorize('delete', $miner);

        $name = $miner->name;
        // Audit rows stay (miner_id is set to NULL by the foreign key).
        $miner->delete();

        return redirect()->route('miners.index')->with('status', "{$name} was removed.");
    }
}
