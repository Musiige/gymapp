<x-becky-layout>

    <div style="margin-bottom:20px">
        <a href="{{ route($prefix . '.dashboard') }}" style="color:#555;font-size:13px;text-decoration:none">← Back to dashboard</a>
        <h2 style="color:#fff;font-size:22px;font-weight:800;margin-top:8px">
            Monthly <span style="color:#FF6B00">Attendance</span>
        </h2>
        <p style="color:#777;font-size:13px;margin-top:4px">Pick any month, then tap a client to see their days</p>
    </div>

    {{-- Month navigator --}}
    <div class="bfh-card" style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px">
        <a href="{{ route($prefix . '.attendance.monthly', ['month' => $d['prev'], 'type' => $d['type']]) }}"
           style="color:#FF6B00;font-size:24px;text-decoration:none;padding:0 12px;line-height:1">‹</a>
        <form method="GET" action="{{ route($prefix . '.attendance.monthly') }}" style="flex:1;max-width:220px">
            <input type="hidden" name="type" value="{{ $d['type'] }}">
            <input type="month" name="month" value="{{ $d['month'] }}" max="{{ now()->format('Y-m') }}"
                   class="bfh-input" style="text-align:center;padding:10px" onchange="this.form.submit()">
        </form>
        @if($d['next'])
            <a href="{{ route($prefix . '.attendance.monthly', ['month' => $d['next'], 'type' => $d['type']]) }}"
               style="color:#FF6B00;font-size:24px;text-decoration:none;padding:0 12px;line-height:1">›</a>
        @else
            <span style="color:#333;font-size:24px;padding:0 12px;line-height:1">›</span>
        @endif
    </div>

    @if($d['inProgress'])
        <p style="color:#777;font-size:12px;margin:-4px 0 14px;text-align:center">{{ $d['monthLabel'] }} is still in progress — totals so far</p>
    @endif

    {{-- Totals --}}
    <div class="bfh-card" style="text-align:center;margin-bottom:14px">
        <div class="bfh-stat-value" style="font-size:36px">{{ $d['totals']['all'] }}</div>
        <div class="bfh-stat-sub">Total check-ins in {{ $d['monthLabel'] }}</div>
    </div>

    <div class="bfh-stat-grid">
        <div class="bfh-stat">
            <div class="bfh-stat-label">Corporate</div>
            <div class="bfh-stat-value">{{ $d['totals']['corporate'] }}</div>
            <div class="bfh-stat-sub">{{ $d['totals']['corporate_active'] }} of {{ $d['totals']['corporate_clients'] }} members came</div>
        </div>
        <div class="bfh-stat">
            <div class="bfh-stat-label">Non-corporate</div>
            <div class="bfh-stat-value">{{ $d['totals']['regular'] }}</div>
            <div class="bfh-stat-sub">{{ $d['totals']['regular_active'] }} of {{ $d['totals']['regular_clients'] }} clients came</div>
        </div>
    </div>

    <div class="bfh-card" style="display:flex;justify-content:space-around;text-align:center">
        @foreach(['morning' => '🌅 Morning', 'midday' => '☀️ Midday', 'evening' => '🌙 Evening'] as $slot => $label)
            <div>
                <div style="color:#FF6B00;font-size:18px;font-weight:700">{{ $d['totals'][$slot] }}</div>
                <div class="bfh-stat-sub">{{ $label }}</div>
            </div>
        @endforeach
    </div>

    {{-- Type tabs --}}
    <div style="display:flex;gap:6px;margin:6px 0 16px;flex-wrap:wrap">
        @foreach(['all' => 'All', 'corporate' => 'Corporate', 'regular' => 'Non-corporate'] as $val => $label)
            <a href="{{ route($prefix . '.attendance.monthly', ['month' => $d['month'], 'type' => $val]) }}"
               style="padding:6px 14px;border-radius:20px;font-size:12px;font-weight:700;text-decoration:none;
               {{ $d['type'] === $val ? 'background:#FF6B00;color:#fff' : 'background:#1e1e1e;color:#666;border:0.5px solid #333' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Per-company totals on the corporate tab --}}
    @if($d['type'] === 'corporate' && $d['companies']->isNotEmpty())
        <div class="bfh-section-title">By company</div>
        @foreach($d['companies'] as $company => $c)
            <div class="bfh-card" style="display:flex;align-items:center;gap:12px;margin-bottom:10px">
                <div class="bfh-icon-box">🏢</div>
                <div style="flex:1">
                    <p style="color:#fff;font-size:14px;font-weight:600">{{ $company }}</p>
                    <p style="color:#555;font-size:12px;margin-top:2px">{{ $c['active'] }} of {{ $c['members'] }} members came</p>
                </div>
                <div style="text-align:right">
                    <p style="color:#FF6B00;font-size:18px;font-weight:700">{{ $c['count'] }}</p>
                    <p style="color:#555;font-size:10px">check-ins</p>
                </div>
            </div>
        @endforeach
    @endif

    {{-- Clients --}}
    <div class="bfh-section-title" style="margin-top:16px">Clients — tap to see their attendance</div>

    @if($d['rows']->isEmpty())
        <div class="bfh-card" style="text-align:center;padding:24px">
            <p style="color:#555;font-size:13px">No clients in this group.</p>
        </div>
    @else
        @foreach($d['rows'] as $row)
            @php $client = $row['client']; @endphp
            <a href="{{ route($prefix . '.clients.attendance', ['id' => $client->id, 'view' => 'month', 'date' => $d['month']]) }}"
               style="text-decoration:none;display:block">
                <div class="bfh-card" style="display:flex;align-items:center;gap:12px;margin-bottom:10px;{{ $row['count'] === 0 ? 'opacity:0.55' : '' }}">
                    <div style="width:38px;height:38px;background:#2a2a2a;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#FF6B00;font-size:12px;font-weight:700;flex-shrink:0">
                        {{ strtoupper(substr($client->name, 0, 2)) }}
                    </div>
                    <div style="flex:1;min-width:0">
                        <p style="color:#fff;font-size:13px;font-weight:500">{{ $client->name }}</p>
                        <p style="color:#555;font-size:11px;margin-top:2px">
                            @if($row['corp']){{ $client->company_name ?: 'Corporate' }}@else{{ $client->phone ?: 'Non-corporate' }}@endif
                            @if($row['last']) · last visit {{ $row['last'] }}@endif
                        </p>
                    </div>
                    <div style="text-align:right">
                        <p style="color:{{ $row['count'] > 0 ? '#FF6B00' : '#555' }};font-size:17px;font-weight:700">{{ $row['count'] }}</p>
                        <p style="color:#555;font-size:10px">{{ $row['count'] === 1 ? 'visit' : 'visits' }}</p>
                    </div>
                    <span style="color:#444;font-size:20px">›</span>
                </div>
            </a>
        @endforeach
    @endif

</x-becky-layout>
