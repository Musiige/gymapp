{{-- One attendance record. Expects $record, $prefix. $showDate optional. --}}
<div class="bfh-card" style="margin-bottom:8px">
    <div style="display:flex;align-items:center;gap:12px">
        <div style="width:36px;height:36px;background:#2a2a2a;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0">
            {{ $record->session_slot === 'morning' ? '🌅' : ($record->session_slot === 'midday' ? '☀️' : '🌙') }}
        </div>
        <div style="flex:1">
            <p style="color:#fff;font-size:13px;font-weight:500;text-transform:capitalize">
                @if(!empty($showDate)){{ \Carbon\Carbon::parse($record->attended_at)->format('D, d M') }} · @endif{{ $record->session_slot }} session
            </p>
            <p style="color:#555;font-size:11px;margin-top:2px">{{ \Carbon\Carbon::parse($record->attended_at)->format('h:i A') }}</p>
            @if($record->marked_by === 'client')
                <p style="color:#4caf50;font-size:11px;margin-top:2px">✓ Self check-in</p>
            @else
                <p style="color:#FF6B00;font-size:11px;margin-top:2px">✓ Marked by {{ $record->trainer->name ?? 'Trainer' }}</p>
            @endif
        </div>
    </div>

    {{-- Trainers can correct the slot or delete a record (same controls as before) --}}
    @if($prefix === 'trainer')
        <div style="display:flex;gap:8px;margin-top:10px;padding-top:10px;border-top:0.5px solid #222">
            <form method="POST" action="{{ route('trainer.attendance.update', $record->id) }}" style="display:flex;gap:6px;flex:1">
                @csrf
                @method('PUT')
                <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
                <select name="session_slot" class="bfh-select" style="flex:1;padding:8px 10px;font-size:12px">
                    <option value="morning" {{ $record->session_slot === 'morning' ? 'selected' : '' }}>🌅 Morning</option>
                    <option value="midday"  {{ $record->session_slot === 'midday'  ? 'selected' : '' }}>☀️ Midday</option>
                    <option value="evening" {{ $record->session_slot === 'evening' ? 'selected' : '' }}>🌙 Evening</option>
                </select>
                <button type="submit" class="bfh-btn sm" style="width:auto;padding:8px 12px;background:#1a2a3a;border:0.5px solid #4a9eff;color:#4a9eff;white-space:nowrap">Save</button>
            </form>
            <form method="POST" action="{{ route('trainer.attendance.destroy', $record->id) }}"
                  onsubmit="return confirm('Delete this attendance record?')">
                @csrf
                @method('DELETE')
                <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
                <button type="submit" class="bfh-btn sm" style="width:auto;padding:8px 14px;background:#3a1a1a;border:0.5px solid #ff4444;color:#ff4444;white-space:nowrap">Delete</button>
            </form>
        </div>
    @endif
</div>
