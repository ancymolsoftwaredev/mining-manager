{{-- Shared by the dashboard and the miners page. Expects $miners and optional $offset. --}}
<div class="table-wrap">
    <table class="table">
        <thead>
        <tr>
            <th>#</th>
            <th>Miner</th>
            <th>IP address</th>
            <th>Pool</th>
            <th>Worker</th>
            <th>Protocol</th>
            <th>Last change</th>
            <th class="actions">Actions</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($miners as $miner)
            @php $ssl = str_starts_with($miner->pool_url, 'stratum+ssl://'); @endphp
            <tr>
                <td class="num">{{ ($offset ?? 0) + $loop->iteration }}</td>
                <td>
                    <a href="{{ route('miners.show', $miner) }}" class="miner-cell">
                        <span class="ico"><x-icon name="cpu" size="18" /></span>
                        <span><strong>{{ $miner->name }}</strong><small>Added {{ $miner->created_at->format('M j, Y') }}</small></span>
                    </a>
                </td>
                <td><code>{{ $miner->ip_address }}</code></td>
                <td>
                    <span class="pool">
                        <code title="{{ $miner->pool_url }}">{{ $miner->pool_url }}</code>
                        <button type="button" class="act" data-copy="{{ $miner->pool_url }}" title="Copy pool URL" aria-label="Copy pool URL"><x-icon name="copy" size="15" /></button>
                    </span>
                </td>
                <td>{{ $miner->worker_name }}</td>
                <td>
                    @if ($ssl)
                        <span class="badge badge-ssl"><x-icon name="lock" /> SSL</span>
                    @else
                        <span class="badge badge-tcp"><x-icon name="unlock" /> TCP</span>
                    @endif
                </td>
                <td class="muted small when" title="{{ $miner->updated_at->format('M j, Y H:i') }}">{{ $miner->updated_at->diffForHumans(short: true) }}</td>
                <td class="actions">
                    <a href="{{ route('miners.show', $miner) }}#pool" class="act" title="Change pool" aria-label="Change pool for {{ $miner->name }}"><x-icon name="edit" size="16" /></a>
                    <a href="{{ route('audit-logs.index', ['miner' => $miner->id]) }}" class="act" title="History" aria-label="History for {{ $miner->name }}"><x-icon name="history" size="16" /></a>
                    <form method="POST" action="{{ route('miners.destroy', $miner) }}" style="display:inline"
                          data-confirm="Delete {{ $miner->name }}?" data-confirm-text="The miner is removed. Its audit history is kept.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="act danger" title="Delete" aria-label="Delete {{ $miner->name }}"><x-icon name="trash" size="16" /></button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
