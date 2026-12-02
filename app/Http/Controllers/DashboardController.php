<?php

namespace App\Http\Controllers;

use App\Models\MinerAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Colours for the pool breakdown donut, in order. */
    private const POOL_COLOURS = ['#B9824B', '#D9B47A', '#6E4B36', '#8FA37E', '#C9B8A3'];

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $range = (int) $request->query('range') === 30 ? 30 : 7;

        $miners = $user->miners()->latest('updated_at')->get();

        $since = now()->startOfDay()->subDays($range - 1);
        $changes = MinerAuditLog::visibleTo($user)
            ->where('created_at', '>=', $since->copy()->subDays($range))
            ->get(['id', 'created_at']);

        $current = $changes->where('created_at', '>=', $since);
        $previousCount = $changes->count() - $current->count();

        $series = $this->dailySeries($current, $since, $range);

        $sslCount = $miners->filter(fn ($m) => str_starts_with($m->pool_url, 'stratum+ssl://'))->count();

        return view('dashboard', [
            'range' => $range,
            'miners' => $miners,
            'recentMiners' => $miners->take(5),
            'addedThisMonth' => $miners->where('created_at', '>=', now()->startOfMonth())->count(),
            'changeCount' => $current->count(),
            'changeDelta' => $current->count() - $previousCount,
            'tcpCount' => $miners->count() - $sslCount,
            'sslShare' => $miners->isEmpty() ? 0 : (int) round($sslCount / $miners->count() * 100),
            'series' => $series,
            'chart' => $this->chartGeometry($series),
            'pools' => $this->poolBreakdown($miners),
            'activity' => MinerAuditLog::visibleTo($user)->with('miner:id,name')->latest('id')->limit(6)->get(),
            'lastChange' => MinerAuditLog::visibleTo($user)->latest('id')->value('created_at'),
            'checks' => $this->securityChecks($user),
        ]);
    }

    /**
     * @return array<int, array{date: Carbon, count: int}>
     */
    private function dailySeries(Collection $changes, Carbon $since, int $days): array
    {
        $byDay = $changes->countBy(fn ($log) => $log->created_at->toDateString());

        return collect(range(0, $days - 1))
            ->map(function (int $offset) use ($since, $byDay) {
                $date = $since->copy()->addDays($offset);

                return ['date' => $date, 'count' => $byDay->get($date->toDateString(), 0)];
            })
            ->all();
    }

    /**
     * Turn the series into SVG coordinates. Done here rather than in Blade
     * so the template stays readable.
     */
    private function chartGeometry(array $series): array
    {
        [$width, $height, $padX, $padTop, $padBottom] = [640, 220, 16, 16, 28];

        $max = max(4, max(array_column($series, 'count')));
        $max = (int) (ceil($max / 4) * 4); // nice round gridlines
        $count = count($series);
        $step = ($width - 2 * $padX) / max(1, $count - 1);
        $usable = $height - $padTop - $padBottom;

        $points = [];
        foreach ($series as $i => $day) {
            $points[] = [
                'x' => round($padX + $i * $step, 1),
                'y' => round($padTop + $usable - ($day['count'] / $max) * $usable, 1),
                'count' => $day['count'],
                'label' => $day['date']->format('D, M j'),
                'tick' => $count <= 7 ? $day['date']->format('D') : ($i % 5 === 0 ? $day['date']->format('M j') : null),
            ];
        }

        // Smooth curve: cubic segments with horizontal tangents, which never
        // overshoot below zero the way Catmull-Rom can.
        $line = 'M'.$points[0]['x'].' '.$points[0]['y'];
        for ($i = 1; $i < $count; $i++) {
            $prev = $points[$i - 1];
            $cur = $points[$i];
            $mid = round(($prev['x'] + $cur['x']) / 2, 1);
            $line .= " C{$mid} {$prev['y']} {$mid} {$cur['y']} {$cur['x']} {$cur['y']}";
        }

        $baseline = $height - $padBottom;
        $area = $line." L{$points[$count - 1]['x']} {$baseline} L{$points[0]['x']} {$baseline} Z";

        $gridlines = [];
        foreach ([0, 0.25, 0.5, 0.75, 1] as $fraction) {
            $gridlines[] = [
                'y' => round($padTop + $usable - $fraction * $usable, 1),
                'value' => (int) ($max * $fraction),
            ];
        }

        return compact('width', 'height', 'points', 'line', 'area', 'gridlines', 'baseline');
    }

    private function poolBreakdown(Collection $miners): array
    {
        if ($miners->isEmpty()) {
            return ['slices' => [], 'gradient' => null];
        }

        $hosts = $miners
            ->countBy(fn ($m) => parse_url($m->pool_url, PHP_URL_HOST) ?: 'unknown')
            ->sortDesc();

        if ($hosts->count() > 5) {
            $hosts = $hosts->take(4)->put('Other pools', $hosts->slice(4)->sum());
        }

        $total = $miners->count();
        $slices = [];
        $stops = [];
        $start = 0.0;

        foreach ($hosts->values() as $i => $n) {
            $share = $n / $total * 100;
            $colour = self::POOL_COLOURS[$i % count(self::POOL_COLOURS)];
            $stops[] = sprintf('%s %.2f%% %.2f%%', $colour, $start, $start + $share);
            $slices[] = [
                'host' => $hosts->keys()[$i],
                'count' => $n,
                'percent' => (int) round($share),
                'colour' => $colour,
            ];
            $start += $share;
        }

        return ['slices' => $slices, 'gradient' => 'conic-gradient('.implode(', ', $stops).')'];
    }

    private function securityChecks($user): array
    {
        return [
            ['label' => 'Two-factor authentication', 'ok' => $user->hasTwoFactorEnabled()],
            ['label' => 'Password hashed (bcrypt)', 'ok' => true],
            ['label' => 'Rate limiting on pool changes', 'ok' => true],
            ['label' => 'Uploads re-encoded & private', 'ok' => true],
            ['label' => 'Every pool change audited', 'ok' => true],
        ];
    }
}
