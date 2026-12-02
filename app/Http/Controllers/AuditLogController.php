<?php

namespace App\Http\Controllers;

use App\Models\MinerAuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    private const FIELDS = ['pool_url', 'worker_name', 'name', 'ip_address'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'miner' => ['nullable', 'integer'],
            'field' => ['nullable', 'in:'.implode(',', self::FIELDS)],
        ]);

        $logs = MinerAuditLog::visibleTo($user)
            ->with(['miner:id,name', 'user:id,name'])
            // Only filter by miners the user owns; another ID just yields nothing.
            ->when($filters['miner'] ?? null, fn ($q, $id) => $q->where('miner_id', $id))
            ->when($filters['field'] ?? null, fn ($q, $field) => $q->where('field', $field))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'miners' => $user->miners()->orderBy('name')->get(['id', 'name']),
            'fields' => self::FIELDS,
            'filters' => $filters,
        ]);
    }
}
