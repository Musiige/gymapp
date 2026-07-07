<x-becky-layout>

    <div style="margin-bottom:24px">
        <h2 style="color:#fff;font-size:22px;font-weight:800">Mark <span style="color:#FF6B00">Attendance</span></h2>
        <p style="color:#777;font-size:13px;margin-top:4px">
            {{ $selectedDate === today()->toDateString() ? now()->format('l, d M Y') : \Carbon\Carbon::parse($selectedDate)->format('l, d M Y') }}
        </p>
    </div>

    <div class="bfh-section-title">Record attendance</div>
    <div class="bfh-card" style="margin-bottom:20px">
        <form method="POST" action="{{ route('trainer.attendance.store') }}" id="attendance-form">
            @csrf
            <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">
            <div class="bfh-form-group" style="position:relative">
                <label class="bfh-form-label">Client</label>
                <input type="text" id="client-search-input"
                    placeholder="Type client name or phone..."
                    class="bfh-input" autocomplete="off">
                <input type="hidden" name="client_id" id="selected-client-id">

                <div id="client-results" class="search-results-box" style="display:none;position:absolute;top:100%;left:0;right:0;border:0.5px solid #333;border-radius:10px;margin-top:4px;max-height:240px;overflow-y:auto;z-index:50">
                    @foreach($clients as $client)
                        <div class="client-option search-result-item" data-id="{{ $client->id }}" data-name="{{ $client->name }} — {{ $client->phone }}"
                            data-search="{{ strtolower($client->name . ' ' . $client->phone) }}"
                            style="padding:10px 14px;cursor:pointer;border-bottom:0.5px solid #2a2a2a">
                            <p class="search-result-name" style="font-size:13px">{{ $client->name }}</p>
                            <p class="search-result-phone" style="font-size:11px;margin-top:2px">{{ $client->phone }}</p>
                        </div>
                    @endforeach
                </div>
                @error('client_id')<p class="bfh-error">{{ $message }}</p>@enderror
            </div>

            <div class="bfh-form-group" style="margin-bottom:0">
                <label class="bfh-form-label">Session</label>
                <select name="session_slot" class="bfh-select">
                    <option value="">Select session</option>
                    <option value="morning">🌅 Morning (5:30am – 8:00am)</option>
                    <option value="midday">☀️ Midday (8:00am – 3:30pm)</option>
                    <option value="evening">🌙 Evening (3:30pm – 9:00pm)</option>
                </select>
                @error('session_slot')<p class="bfh-error">{{ $message }}</p>@enderror
            </div>
            <div class="bfh-divider"></div>
            <button type="submit" class="bfh-btn">Mark Attendance</button>
        </form>
    </div>

    {{-- Date picker --}}
    <div style="margin-bottom:16px">
        <form method="GET" action="{{ route('trainer.attendance') }}">
            <label class="bfh-form-label" style="display:block;margin-bottom:6px">Browse by date</label>
            <div style="position:relative">
                <input type="date" name="date"
                    value="{{ $selectedDate }}"
                    max="{{ today()->toDateString() }}"
                    class="bfh-input" style="padding-right:40px"
                    onchange="this.form.submit()">
                <span style="position:absolute;right:14px;top:50%;transform:translateY(-50%);font-size:16px;pointer-events:none">📅</span>
            </div>
        </form>
    </div>

    {{-- Attendance for selected date --}}
    @php
        $isToday = $selectedDate === today()->toDateString();
        $dateLabel = $isToday
            ? 'Today'
            : \Carbon\Carbon::parse($selectedDate)->format('l, d M Y');
    @endphp

    <div class="bfh-section-title">{{ $dateLabel }}'s attendance ({{ $todayAttendance->count() }})</div>

    @if($todayAttendance->isEmpty())
        <div class="bfh-card" style="text-align:center;padding:24px">
            <p style="color:#555;font-size:13px">No attendance recorded for this day.</p>
        </div>
    @else
        @foreach($todayAttendance as $record)
        <div class="bfh-card" style="margin-bottom:10px">
            <div style="display:flex;align-items:center;gap:14px">
                <div style="width:40px;height:40px;background:#2a2a2a;border:0.5px solid #3a3a3a;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#FF6B00;font-size:13px;font-weight:700;flex-shrink:0">
                    {{ strtoupper(substr($record->client->name, 0, 2)) }}
                </div>
                <div style="flex:1">
                    <p style="color:#fff;font-size:14px;font-weight:500">{{ $record->client->name }}</p>
                    <p style="color:#555;font-size:12px;margin-top:2px">{{ \Carbon\Carbon::parse($record->attended_at)->format('h:i A') }}</p>
                </div>
                <div style="text-align:right">
                    <span class="bfh-badge active" style="text-transform:capitalize">{{ $record->session_slot }}</span>
                    <p style="font-size:10px;margin-top:4px;{{ $record->marked_by === 'client' ? 'color:#4caf50' : 'color:#FF6B00' }}">
                        {{ $record->marked_by === 'client' ? '✓ Self check-in' : '✓ Trainer marked' }}
                    </p>
                </div>
            </div>

            {{-- Edit slot + delete --}}
            <div style="display:flex;gap:8px;margin-top:10px;padding-top:10px;border-top:0.5px solid #222">
                <form method="POST" action="{{ route('trainer.attendance.update', $record->id) }}" style="display:flex;gap:6px;flex:1">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_date" value="{{ $selectedDate }}">
                    <select name="session_slot" class="bfh-select" style="flex:1;padding:8px 10px;font-size:12px">
                        <option value="morning"  {{ $record->session_slot === 'morning'  ? 'selected' : '' }}>🌅 Morning</option>
                        <option value="midday"   {{ $record->session_slot === 'midday'   ? 'selected' : '' }}>☀️ Midday</option>
                        <option value="evening"  {{ $record->session_slot === 'evening'  ? 'selected' : '' }}>🌙 Evening</option>
                    </select>
                    <button type="submit" class="bfh-btn sm" style="width:auto;padding:8px 12px;background:#1a2a3a;border:0.5px solid #4a9eff;color:#4a9eff;white-space:nowrap">
                        Save
                    </button>
                </form>
                <form method="POST" action="{{ route('trainer.attendance.destroy', $record->id) }}"
                    onsubmit="return confirm('Delete {{ $record->client->name }}\'s attendance for this day?')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="redirect_date" value="{{ $selectedDate }}">
                    <button type="submit" class="bfh-btn sm" style="width:auto;padding:8px 14px;background:#3a1a1a;border:0.5px solid #ff4444;color:#ff4444;white-space:nowrap">
                        Delete
                    </button>
                </form>
            </div>
        </div>
        @endforeach
    @endif

    <script>
        const searchInput = document.getElementById('client-search-input');
        const resultsBox = document.getElementById('client-results');
        const hiddenInput = document.getElementById('selected-client-id');
        const options = document.querySelectorAll('.client-option');

        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            hiddenInput.value = '';

            if (query.length === 0) {
                resultsBox.style.display = 'none';
                return;
            }

            let anyVisible = false;
            options.forEach(opt => {
                if (opt.dataset.search.includes(query)) {
                    opt.style.display = 'block';
                    anyVisible = true;
                } else {
                    opt.style.display = 'none';
                }
            });

            resultsBox.style.display = anyVisible ? 'block' : 'none';
        });

        searchInput.addEventListener('focus', function() {
            if (this.value.trim().length > 0) resultsBox.style.display = 'block';
        });

        document.addEventListener('click', function(e) {
            if (!e.target.closest('#client-results') && e.target !== searchInput) {
                resultsBox.style.display = 'none';
            }
        });

        options.forEach(opt => {
            opt.addEventListener('click', function() {
                searchInput.value = this.dataset.name;
                hiddenInput.value = this.dataset.id;
                resultsBox.style.display = 'none';
            });
        });
    </script>
</x-becky-layout>