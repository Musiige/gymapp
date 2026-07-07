<x-becky-layout>

    <div style="margin-bottom:24px">
        <a href="{{ route('trainer.clients.show', $client->id) }}" style="color:#555;font-size:13px;text-decoration:none">← Back to {{ $client->name }}</a>
        <h2 style="color:#fff;font-size:22px;font-weight:800;margin-top:8px">
            Attendance <span style="color:#FF6B00">History</span>
        </h2>
    </div>

    <div class="bfh-card" style="margin-bottom:20px;text-align:center">
        <div class="bfh-stat-value" style="font-size:36px">{{ $grouped->flatten()->count() }}</div>
        <div class="bfh-stat-sub">Total sessions</div>
    </div>

    @if($grouped->isEmpty())
        <div class="bfh-card" style="text-align:center;padding:20px">
            <p style="color:#555;font-size:13px">No attendance recorded yet.</p>
        </div>
    @else
        @foreach($grouped as $date => $records)
            <div class="bfh-section-title" style="margin-top:16px">{{ $date }} — {{ $records->count() }} session(s)</div>
           @foreach($records as $record)
                <div class="bfh-card" style="margin-bottom:8px">
                    <div style="display:flex;align-items:center;gap:12px">
                        <div style="width:36px;height:36px;background:#2a2a2a;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0">
                            {{ $record->session_slot === 'morning' ? '🌅' : ($record->session_slot === 'midday' ? '☀️' : '🌙') }}
                        </div>
                        <div style="flex:1">
                            <p style="color:#fff;font-size:13px;font-weight:500;text-transform:capitalize">{{ $record->session_slot }} session</p>
                            <p style="color:#555;font-size:11px;margin-top:2px">{{ \Carbon\Carbon::parse($record->attended_at)->format('h:i A') }}</p>
                            @if($record->marked_by === 'client')
                                <p style="color:#4caf50;font-size:11px;margin-top:2px">✓ Self check-in</p>
                            @else
                                <p style="color:#FF6B00;font-size:11px;margin-top:2px">✓ Trainer marked</p>
                            @endif
                        </div>
                    </div>
                    {{-- Edit slot + delete --}}
                    <div style="display:flex;gap:8px;margin-top:10px;padding-top:10px;border-top:0.5px solid #222">
                        <form method="POST" action="{{ route('trainer.attendance.update', $record->id) }}" style="display:flex;gap:6px;flex:1">
                            @csrf
                            @method('PUT')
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
                            onsubmit="return confirm('Delete this attendance record?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bfh-btn sm" style="width:auto;padding:8px 14px;background:#3a1a1a;border:0.5px solid #ff4444;color:#ff4444;white-space:nowrap">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        @endforeach
    @endif

</x-becky-layout>