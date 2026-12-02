@extends('layouts.app')

@section('title', 'My miners')

@section('content')
    <div class="page-head rise">
        <div>
            <h1>My miners</h1>
            <p>{{ $total }} {{ \Illuminate\Support\Str::plural('machine', $total) }} registered. Only you can see or change them.</p>
        </div>
        <a href="{{ route('miners.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add miner</a>
    </div>

    <div class="card flush rise rise-1">
        <form class="filters" method="GET" action="{{ route('miners.index') }}">
            <div class="input-wrap search-inline">
                <x-icon name="search" />
                <input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Filter by name, IP, pool or worker" aria-label="Filter miners">
            </div>
            <select class="input" name="protocol" data-autosubmit aria-label="Protocol">
                <option value="">All protocols</option>
                <option value="ssl" @selected(($filters['protocol'] ?? '') === 'ssl')>SSL only</option>
                <option value="tcp" @selected(($filters['protocol'] ?? '') === 'tcp')>TCP only</option>
            </select>
            <select class="input" name="sort" data-autosubmit aria-label="Sort">
                <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>Sort: Name A–Z</option>
                <option value="recent" @selected(($filters['sort'] ?? '') === 'recent')>Sort: Recently changed</option>
                <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Sort: Oldest first</option>
            </select>
            <button type="submit" class="btn btn-dark" style="height: 40px"><x-icon name="filter" size="16" /> Apply</button>
            @if (array_filter($filters))
                <a href="{{ route('miners.index') }}" class="btn btn-ghost" style="height: 40px">Clear</a>
            @endif
        </form>

        @if ($miners->isEmpty())
            <div class="empty">
                <div class="dz-icon"><x-icon name="{{ $total ? 'search' : 'server' }}" size="28" /></div>
                @if ($total)
                    <h3>No matches</h3>
                    <p>Nothing matches “{{ $filters['q'] ?? '' }}”. Try a different name, IP or pool.</p>
                    <a href="{{ route('miners.index') }}" class="btn btn-outline">Clear filters</a>
                @else
                    <h3>No miners yet</h3>
                    <p>Add your first machine with its IP, pool and worker name.</p>
                    <a href="{{ route('miners.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add your first miner</a>
                @endif
            </div>
        @else
            @include('miners._table', ['offset' => $miners->firstItem() - 1])

            <div class="pager">
                <span>Showing {{ $miners->firstItem() }}–{{ $miners->lastItem() }} of {{ $miners->total() }}</span>
                <div class="row">
                    @if ($miners->onFirstPage())
                        <span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.45">Previous</span>
                    @else
                        <a class="btn btn-outline btn-sm" href="{{ $miners->previousPageUrl() }}">Previous</a>
                    @endif
                    @if ($miners->hasMorePages())
                        <a class="btn btn-outline btn-sm" href="{{ $miners->nextPageUrl() }}">Next</a>
                    @else
                        <span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.45">Next</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endsection
