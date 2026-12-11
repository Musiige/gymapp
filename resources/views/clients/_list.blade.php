{{-- Shared client list for admin and trainer. Expects $regularClients, $corporateClients, $prefix ('admin'|'trainer'). --}}
@php
    $searchEmail = $prefix === 'admin';
    $rows = [];
    $counts = ['all' => 0, 'active' => 0, 'pending' => 0, 'expiring' => 0, 'inactive' => 0];

    foreach ($regularClients as $client) {
        $sub = $client->subscriptions->whereIn('status', ['active', 'pending'])->sortByDesc('created_at')->first();
        $state = $sub ? $sub->status : ($client->subscriptions->count() > 0 ? 'lapsed' : 'none');

        $daysLeft = null;
        if ($sub && $sub->status === 'active') {
            $daysLeft = (int) today()->diffInDays(\Carbon\Carbon::parse($sub->end_date)->startOfDay(), false);
        }
        $expiring = $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 7;

        $counts['all']++;
        if ($state === 'active') { $counts['active']++; }
        if ($state === 'pending') { $counts['pending']++; }
        if ($expiring) { $counts['expiring']++; }
        if ($state === 'lapsed' || $state === 'none') { $counts['inactive']++; }

        $rows[] = compact('client', 'sub', 'state', 'daysLeft', 'expiring');
    }
@endphp

<style>
    .company-block summary { list-style: none; }
    .company-block summary::-webkit-details-marker { display: none; }
    .company-block[open] .company-chevron { transform: rotate(90deg); }
    .company-chevron { transition: transform 0.15s; display: inline-block; }
</style>

<div style="position:relative;margin-bottom:14px">
    <input type="text" id="client-filter-input"
        placeholder="{{ $searchEmail ? 'Search by name, phone or email...' : 'Search by name or phone...' }}"
        class="bfh-input" style="padding-left:40px" autocomplete="off">
    <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#555;font-size:16px">🔍</span>
</div>

{{-- Status filters (regular clients) --}}
<div id="client-chips" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:18px">
    @foreach(['all' => 'All', 'active' => 'Active', 'pending' => 'Pending', 'expiring' => 'Expiring', 'inactive' => 'Inactive'] as $key => $label)
        <button type="button" class="client-chip" data-filter="{{ $key }}"
            style="padding:6px 14px;border-radius:20px;font-size:12px;font-weight:700;cursor:pointer;border:0.5px solid #333;background:#1e1e1e;color:#666">
            {{ $label }} <span style="opacity:0.7">{{ $counts[$key] }}</span>
        </button>
    @endforeach
</div>

{{-- Corporate clients: one collapsed row per company --}}
@if($corporateClients->isNotEmpty())
    <div id="corporate-section">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <div class="bfh-section-title" style="margin-bottom:0">Corporate clients</div>
            @if($prefix === 'admin')
                <a href="{{ route('admin.reports.corporate') }}" style="color:#FF6B00;font-size:11px;text-decoration:none;font-weight:600">View report →</a>
            @endif
        </div>
        @foreach($corporateClients as $company => $companyClients)
            <details class="company-block bfh-card orange-border" style="margin-bottom:10px;padding:0">
                <summary style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;padding:14px 16px">
                    <p style="color:#FF6B00;font-size:14px;font-weight:700">{{ $company ?: 'Corporate' }}</p>
                    <span style="display:flex;align-items:center;gap:10px">
                        <span class="bfh-badge active">{{ $companyClients->count() }} member(s)</span>
                        <span class="company-chevron" style="color:#444;font-size:18px">›</span>
                    </span>
                </summary>
                <div style="padding:0 16px 8px">
                    @foreach($companyClients as $client)
                        <a href="{{ route($prefix . '.clients.show', $client->id) }}" class="corp-row"
                            data-search="{{ strtolower($client->name . ' ' . $client->phone . ($searchEmail ? ' ' . $client->email : '')) }}"
                            style="text-decoration:none;display:block">
                            <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-top:0.5px solid #222">
                                <div style="width:32px;height:32px;background:#2a2a2a;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#FF6B00;font-size:11px;font-weight:700;flex-shrink:0">
                                    {{ strtoupper(substr($client->name, 0, 2)) }}
                                </div>
                                <div style="flex:1;min-width:0">
                                    <p style="color:#fff;font-size:13px;font-weight:500">{{ $client->name }}</p>
                                    <p style="color:#555;font-size:11px">{{ $client->phone }}</p>
                                </div>
                                <span style="color:#444;font-size:16px">›</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </details>
        @endforeach
    </div>
@endif

{{-- Regular clients: one compact row each --}}
<div id="regular-section">
    <div class="bfh-section-title">Regular clients</div>
    @if(empty($rows))
        <div class="bfh-card" style="text-align:center;padding:32px">
            <p style="font-size:32px;margin-bottom:12px">👥</p>
            <p style="color:#555;font-size:14px">No regular clients found.</p>
        </div>
    @else
        @foreach($rows as $r)
            @php $client = $r['client']; @endphp
            <a href="{{ route($prefix . '.clients.show', $client->id) }}" class="regular-row"
                data-status="{{ $r['state'] }}" data-expiring="{{ $r['expiring'] ? 1 : 0 }}"
                data-search="{{ strtolower($client->name . ' ' . $client->phone . ($searchEmail ? ' ' . $client->email : '')) }}"
                style="text-decoration:none;display:block">
                <div class="bfh-card {{ $r['sub'] ? 'orange-border' : '' }}" style="display:flex;align-items:center;gap:12px;padding:12px 14px;margin-bottom:8px">
                    <div style="width:38px;height:38px;background:#2a2a2a;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#FF6B00;font-size:13px;font-weight:700;flex-shrink:0">
                        {{ strtoupper(substr($client->name, 0, 2)) }}
                    </div>
                    <div style="flex:1;min-width:0">
                        <p style="color:#fff;font-size:14px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $client->name }}</p>
                        <p style="color:#555;font-size:11px;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                            {{ $client->phone }}@if($r['sub']) · {{ $r['sub']->membership->name }}@endif
                            @if($r['expiring'])<span style="color:#FF6B00"> · {{ $r['daysLeft'] === 0 ? 'ends today' : $r['daysLeft'] . 'd left' }}</span>@endif
                        </p>
                    </div>
                    @if($r['state'] === 'active' || $r['state'] === 'pending')
                        <span class="bfh-badge {{ $r['state'] }}" style="flex-shrink:0">{{ $r['state'] }}</span>
                    @elseif($r['state'] === 'lapsed')
                        <span class="bfh-badge expired" style="flex-shrink:0">Inactive</span>
                    @else
                        <span class="bfh-badge expired" style="flex-shrink:0">No package</span>
                    @endif
                </div>
            </a>
        @endforeach
    @endif

    <button type="button" id="show-more"
        style="display:none;width:100%;padding:12px;border-radius:12px;border:0.5px solid #333;background:#1e1e1e;color:#aaa;font-size:13px;font-weight:600;cursor:pointer;margin-top:4px"></button>
</div>

<div id="no-results" style="display:none;text-align:center;padding:32px">
    <p style="color:#555;font-size:14px">No clients match your search.</p>
</div>

<script>
    (function () {
        var PAGE = 20;
        var input = document.getElementById('client-filter-input');
        var chips = document.querySelectorAll('.client-chip');
        var regular = Array.prototype.slice.call(document.querySelectorAll('.regular-row'));
        var blocks = document.querySelectorAll('.company-block');
        var corpSection = document.getElementById('corporate-section');
        var moreBtn = document.getElementById('show-more');
        var noResults = document.getElementById('no-results');
        var filter = 'all';
        var limit = PAGE;
        var lastQuery = '';

        function passesFilter(row) {
            if (filter === 'all') { return true; }
            if (filter === 'expiring') { return row.dataset.expiring === '1'; }
            if (filter === 'inactive') { return row.dataset.status === 'lapsed' || row.dataset.status === 'none'; }
            return row.dataset.status === filter;
        }

        function paintChips() {
            chips.forEach(function (chip) {
                var on = chip.dataset.filter === filter;
                chip.style.background = on ? '#FF6B00' : '#1e1e1e';
                chip.style.color = on ? '#fff' : '#666';
                chip.style.borderColor = on ? '#FF6B00' : '#333';
            });
        }

        function apply() {
            var q = input.value.toLowerCase().trim();
            var matched = 0;
            var shown = 0;

            regular.forEach(function (row) {
                var ok = passesFilter(row) && row.dataset.search.indexOf(q) !== -1;
                var visible = false;
                if (ok) {
                    matched++;
                    if (shown < limit) { visible = true; shown++; }
                }
                row.style.display = visible ? 'block' : 'none';
            });

            var remaining = matched - shown;
            if (remaining > 0) {
                moreBtn.style.display = 'block';
                moreBtn.textContent = 'Show ' + Math.min(PAGE, remaining) + ' more (' + remaining + ' left)';
            } else {
                moreBtn.style.display = 'none';
            }

            // Corporate groups only apply to the "All" view
            var corpMatched = 0;
            blocks.forEach(function (block) {
                var hits = 0;
                block.querySelectorAll('.corp-row').forEach(function (m) {
                    var ok = m.dataset.search.indexOf(q) !== -1;
                    m.style.display = ok ? 'block' : 'none';
                    if (ok) { hits++; }
                });
                var showBlock = filter === 'all' && hits > 0;
                block.style.display = showBlock ? 'block' : 'none';
                if (q !== lastQuery) { block.open = q !== '' && showBlock; }
                if (showBlock) { corpMatched += hits; }
            });
            if (corpSection) { corpSection.style.display = corpMatched > 0 ? 'block' : 'none'; }

            lastQuery = q;
            noResults.style.display = (matched === 0 && corpMatched === 0) ? 'block' : 'none';
        }

        input.addEventListener('input', function () { limit = PAGE; apply(); });
        chips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                filter = chip.dataset.filter;
                limit = PAGE;
                paintChips();
                apply();
            });
        });
        moreBtn.addEventListener('click', function () { limit += PAGE; apply(); });

        paintChips();
        apply();
    })();
</script>
