<x-becky-layout>

    @php
        $view = $p['view'];
        $link = fn ($v, $date) => route($prefix . '.clients.attendance', ['id' => $client->id, 'view' => $v, 'date' => $date]);
    @endphp

    <style>
        .cal-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}
        .cal-head{color:#666;font-size:10px;text-align:center;text-transform:uppercase;letter-spacing:1px;padding-bottom:2px}
        .cal-day{display:flex;flex-direction:column;align-items:center;justify-content:center;aspect-ratio:1/1;border-radius:10px;font-size:13px;font-weight:600;text-decoration:none;background:#1e1e1e;border:0.5px solid #2e2e2e;color:#888}
        .cal-day.on{background:#FF6B00;border-color:#FF6B00;color:#fff}
        .cal-day.future{opacity:0.3}
        .cal-day small{font-size:9px;font-weight:700;margin-top:1px}
        body.light .cal-day{background:#fff;border-color:#e0e0e0;color:#666}
        body.light .cal-day.on{background:#FF6B00;border-color:#FF6B00;color:#fff}
        body.light .cal-head{color:#888}
    </style>

    <div style="margin-bottom:20px">
        <a href="{{ route($prefix . '.clients.show', $client->id) }}" style="color:#555;font-size:13px;text-decoration:none">← Back to {{ $client->name }}</a>
        <h2 style="color:#fff;font-size:22px;font-weight:800;margin-top:8px">
            Attendance <span style="color:#FF6B00">History</span>
        </h2>
        <p style="color:#777;font-size:13px;margin-top:4px">
            {{ $client->name }}@if($client->is_corporate) · {{ $client->company_name ?: 'Corporate' }}@endif
            · {{ $p['lifetime'] }} {{ $p['lifetime'] === 1 ? 'session' : 'sessions' }} all-time
        </p>
    </div>

    {{-- Daily / Weekly / Monthly --}}
    <div style="display:flex;gap:6px;margin-bottom:14px">
        @foreach(['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'] as $v => $label)
            <a href="{{ $link($v, $p['anchor']->toDateString()) }}"
               style="flex:1;text-align:center;padding:9px 0;border-radius:20px;font-size:12px;font-weight:700;text-decoration:none;
               {{ $view === $v ? 'background:#FF6B00;color:#fff' : 'background:#1e1e1e;color:#666;border:0.5px solid #333' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Period navigator --}}
    <div class="bfh-card" style="padding:10px 12px;margin-bottom:14px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
            <a href="{{ $link($view, $p['prevDate']) }}" style="color:#FF6B00;font-size:24px;text-decoration:none;padding:0 12px;line-height:1">‹</a>
            <p style="color:#fff;font-size:14px;font-weight:700;text-align:center">{{ $p['label'] }}</p>
            @if($p['nextDate'])
                <a href="{{ $link($view, $p['nextDate']) }}" style="color:#FF6B00;font-size:24px;text-decoration:none;padding:0 12px;line-height:1">›</a>
            @else
                <span style="color:#333;font-size:24px;padding:0 12px;line-height:1">›</span>
            @endif
        </div>
        <form method="GET" action="{{ route($prefix . '.clients.attendance', ['id' => $client->id]) }}" style="margin-top:10px">
            <input type="hidden" name="view" value="{{ $view }}">
            <input type="{{ $view === 'month' ? 'month' : 'date' }}" name="date" value="{{ $p['anchorValue'] }}"
                   max="{{ $view === 'month' ? now()->format('Y-m') : today()->toDateString() }}"
                   class="bfh-input" style="text-align:center;padding:10px" onchange="this.form.submit()">
        </form>
    </div>

    {{-- Period stats --}}
    <div class="bfh-stat-grid">
        <div class="bfh-stat">
            <div class="bfh-stat-label">Check-ins</div>
            <div class="bfh-stat-value">{{ $p['total'] }}</div>
            <div class="bfh-stat-sub">{{ $view === 'day' ? 'on this day' : 'in this ' . $view }}</div>
        </div>
        @if($view === 'day')
            <div class="bfh-stat">
                <div class="bfh-stat-label">Status</div>
                <div class="bfh-stat-value" style="font-size:16px;color:{{ $p['total'] ? '#4caf50' : '#888' }}">{{ $p['total'] ? 'Attended' : 'No visit' }}</div>
            </div>
        @else
            <div class="bfh-stat">
                <div class="bfh-stat-label">Days attended</div>
                <div class="bfh-stat-value">{{ $p['daysAttended'] }}<span style="color:#555;font-size:13px;font-weight:500"> / {{ $p['daysElapsed'] }}</span></div>
                <div class="bfh-stat-sub">days so far</div>
            </div>
        @endif
    </div>

    @if($view !== 'day' && $p['total'] > 0)
        <div class="bfh-card" style="display:flex;justify-content:space-around;text-align:center">
            @foreach(['morning' => '🌅 Morning', 'midday' => '☀️ Midday', 'evening' => '🌙 Evening'] as $slot => $label)
                <div>
                    <div style="color:#FF6B00;font-size:18px;font-weight:700">{{ $p['slots'][$slot] }}</div>
                    <div class="bfh-stat-sub">{{ $label }}</div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- DAILY --}}
    @if($view === 'day')
        @forelse($p['records'] as $record)
            @include('attendance._record', ['record' => $record, 'prefix' => $prefix])
        @empty
            <div class="bfh-card" style="text-align:center;padding:20px">
                <p style="color:#555;font-size:13px">No attendance recorded on this day.</p>
            </div>
        @endforelse

    {{-- WEEKLY --}}
    @elseif($view === 'week')
        <div class="bfh-section-title" style="margin-top:16px">Day by day</div>
        @foreach($p['days'] as $day)
            <a href="{{ $link('day', $day['date']->toDateString()) }}" style="text-decoration:none;display:block">
                <div class="bfh-card" style="display:flex;align-items:center;gap:12px;margin-bottom:8px;padding:12px 14px;{{ $day['future'] ? 'opacity:0.4' : '' }}">
                    <div style="width:44px;text-align:center">
                        <p style="color:#888;font-size:10px;text-transform:uppercase;letter-spacing:1px">{{ $day['date']->format('D') }}</p>
                        <p style="color:#fff;font-size:16px;font-weight:700">{{ $day['date']->format('d') }}</p>
                    </div>
                    <div style="flex:1">
                        @if($day['records']->isNotEmpty())
                            @foreach($day['records'] as $r)
                                <span class="bfh-badge active" style="text-transform:capitalize">{{ $r->session_slot }}</span>
                                <span style="color:#555;font-size:11px;margin-left:6px">{{ \Carbon\Carbon::parse($r->attended_at)->format('h:i A') }}</span>
                            @endforeach
                        @else
                            <span style="color:#555;font-size:12px">{{ $day['future'] ? 'Upcoming' : 'No visit' }}</span>
                        @endif
                    </div>
                    <span style="color:{{ $day['records']->isNotEmpty() ? '#4caf50' : '#444' }};font-size:16px">{{ $day['records']->isNotEmpty() ? '✓' : '–' }}</span>
                </div>
            </a>
        @endforeach

    {{-- MONTHLY --}}
    @else
        <div class="bfh-section-title" style="margin-top:16px">Calendar — tap a day</div>
        <div class="bfh-card" style="margin-bottom:16px">
            <div class="cal-grid">
                @foreach(['M','T','W','T','F','S','S'] as $h)
                    <div class="cal-head">{{ $h }}</div>
                @endforeach

                @for($i = 1; $i < $p['start']->dayOfWeekIso; $i++)
                    <div></div>
                @endfor

                @foreach($p['days'] as $day)
                    @php $on = $day['records']->isNotEmpty(); @endphp
                    <a href="{{ $link('day', $day['date']->toDateString()) }}"
                       class="cal-day {{ $on ? 'on' : '' }} {{ $day['future'] ? 'future' : '' }}">
                        {{ $day['date']->format('j') }}
                        @if($on)<small>✓</small>@endif
                    </a>
                @endforeach
            </div>
        </div>

        <div class="bfh-section-title">Visits this month</div>
        @forelse($p['records']->reverse() as $record)
            @include('attendance._record', ['record' => $record, 'prefix' => $prefix, 'showDate' => true])
        @empty
            <div class="bfh-card" style="text-align:center;padding:20px">
                <p style="color:#555;font-size:13px">No attendance recorded this month.</p>
            </div>
        @endforelse
    @endif

</x-becky-layout>
