<div class="table-wrap">
    <table class="table">
        <thead>
        <tr>
            <th>When</th>
            @if ($showMiner ?? true)<th>Miner</th>@endif
            <th>Field</th>
            <th>Change</th>
            <th>By</th>
            <th>IP address</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($logs as $log)
            <tr>
                <td style="white-space: nowrap">
                    <strong style="color: var(--heading)">{{ $log->created_at->format('M j, H:i:s') }}</strong>
                    <div class="muted tiny">{{ $log->created_at->diffForHumans() }} · UTC</div>
                </td>
                @if ($showMiner ?? true)
                    <td>
                        @if ($log->miner)
                            <a href="{{ route('miners.show', $log->miner_id) }}">{{ $log->miner->name }}</a>
                        @else
                            <span class="muted">Deleted miner</span>
                        @endif
                    </td>
                @endif
                <td><span class="field-tag">{{ $log->label() }}</span></td>
                <td style="min-width: 260px">
                    @if ($log->old_value === null)
                        <span class="badge badge-gold" style="margin-bottom: 4px">Initial value</span><br>
                    @else
                        <code class="diff-old">{{ $log->old_value }}</code><br>
                    @endif
                    <code class="diff-new">→ {{ $log->new_value }}</code>
                </td>
                <td>{{ $log->user?->name ?? 'Deleted user' }}</td>
                <td><code>{{ $log->ip_address }}</code></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
