<x-becky-layout>

    <div style="margin-bottom:20px">
        <a href="{{ route('admin.dashboard') }}" style="color:#555;font-size:13px;text-decoration:none">← Back to dashboard</a>
        <h2 style="color:#fff;font-size:22px;font-weight:800;margin-top:8px">
            Gym <span style="color:#FF6B00">Expenses</span>
        </h2>
        <p style="color:#777;font-size:13px;margin-top:4px">Record what the gym spends and see your profit each month</p>
    </div>

    @if($errors->any())
        <div class="bfh-alert-error">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- Month navigator --}}
    <div class="bfh-card" style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px">
        <a href="{{ route('admin.expenses', ['month' => $prev]) }}"
           style="color:#FF6B00;font-size:24px;text-decoration:none;padding:0 12px;line-height:1">‹</a>
        <form method="GET" action="{{ route('admin.expenses') }}" style="flex:1;max-width:220px">
            <input type="month" name="month" value="{{ $month }}" max="{{ now()->format('Y-m') }}"
                   class="bfh-input" style="text-align:center;padding:10px" onchange="this.form.submit()">
        </form>
        @if($next)
            <a href="{{ route('admin.expenses', ['month' => $next]) }}"
               style="color:#FF6B00;font-size:24px;text-decoration:none;padding:0 12px;line-height:1">›</a>
        @else
            <span style="color:#333;font-size:24px;padding:0 12px;line-height:1">›</span>
        @endif
    </div>

    {{-- Summary --}}
    <div class="bfh-stat-grid">
        <div class="bfh-stat">
            <div class="bfh-stat-label">Revenue</div>
            <div class="bfh-stat-value" style="font-size:17px;color:#4caf50">UGX {{ number_format($revenue) }}</div>
            <div class="bfh-stat-sub">Collected in {{ $monthLabel }}</div>
        </div>
        <div class="bfh-stat">
            <div class="bfh-stat-label">Expenses</div>
            <div class="bfh-stat-value" style="font-size:17px;color:#ff4444">UGX {{ number_format($totalExpenses) }}</div>
            <div class="bfh-stat-sub">{{ $entryCount }} {{ \Illuminate\Support\Str::plural('entry', $entryCount) }}</div>
        </div>
    </div>

    <div class="bfh-card {{ $net >= 0 ? '' : 'grey-border' }}" style="text-align:center;margin-bottom:20px">
        <div class="bfh-stat-label" style="color:#777;font-size:11px;text-transform:uppercase;letter-spacing:1px">
            {{ $net >= 0 ? 'Net profit' : 'Net loss' }} — {{ $monthLabel }}
        </div>
        <div style="font-size:28px;font-weight:800;margin-top:6px;color:{{ $net >= 0 ? '#4caf50' : '#ff4444' }}">
            {{ $net < 0 ? '−' : '' }}UGX {{ number_format(abs($net)) }}
        </div>
        <div class="bfh-stat-sub">Revenue minus expenses</div>
    </div>

    {{-- Add expense --}}
    <details class="bfh-card orange-border" style="margin-bottom:20px" {{ $errors->any() && old('_form') === 'create' ? 'open' : '' }}>
        <summary style="cursor:pointer;list-style:none;display:flex;align-items:center;gap:12px">
            <div class="bfh-icon-box">＋</div>
            <div style="flex:1">
                <p style="color:#fff;font-size:15px;font-weight:600">Add an expense</p>
                <p style="color:#555;font-size:12px;margin-top:2px">Rent, power, equipment, repairs…</p>
            </div>
            <span style="color:#444;font-size:20px">›</span>
        </summary>

        <form method="POST" action="{{ route('admin.expenses.store') }}" style="margin-top:18px">
            @csrf
            <input type="hidden" name="_form" value="create">

            <div class="bfh-form-group">
                <label class="bfh-form-label">Date</label>
                <input type="date" name="date" value="{{ old('date', today()->toDateString()) }}"
                       max="{{ today()->toDateString() }}" class="bfh-input" required>
            </div>

            <div class="bfh-form-group">
                <label class="bfh-form-label">Category</label>
                <select name="category" class="bfh-select" required>
                    @foreach(\App\Models\Expense::CATEGORIES as $key => $cat)
                        <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>{{ $cat['icon'] }} {{ $cat['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bfh-form-group">
                <label class="bfh-form-label">Amount (UGX)</label>
                <input type="number" name="amount" value="{{ old('amount') }}" min="1" step="1" inputmode="numeric"
                       placeholder="e.g. 150000" class="bfh-input js-amount" required>
                <div class="bfh-stat-sub js-amount-preview" style="margin-top:6px"></div>
            </div>

            <div class="bfh-form-group">
                <label class="bfh-form-label">Description <span style="text-transform:none;letter-spacing:0;color:#555">(what was it for?)</span></label>
                <input type="text" name="description" value="{{ old('description') }}" maxlength="150"
                       placeholder="e.g. November rent, new dumbbells…" class="bfh-input">
            </div>

            <div class="bfh-form-group">
                <label class="bfh-form-label">Paid with</label>
                <select name="payment_method" class="bfh-select" required>
                    @foreach(\App\Models\Expense::PAYMENT_METHODS as $key => $label)
                        <option value="{{ $key }}" {{ old('payment_method') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="bfh-btn">Save expense</button>
        </form>
    </details>

    @if($allowanceTotal > 0)
        <p style="color:#666;font-size:12px;margin:-6px 0 18px;text-align:center">
            Includes UGX {{ number_format($allowanceTotal) }} of trainer allowance payments, added automatically.
            Don't also record them as an expense.
        </p>
    @endif

    {{-- Category breakdown --}}
    @if($byCategory->isNotEmpty())
        <div class="bfh-section-title">Where the money went</div>
        <div class="bfh-card" style="margin-bottom:20px">
            @foreach($byCategory as $key => $sum)
                @php
                     if (str_starts_with($key, 'allowance:')) {
                        $tid = (int) substr($key, 10);
                        $cat = ['label' => 'Allowance · ' . ($trainerNames[$tid] ?? 'Trainer'), 'icon' => '💰'];
                    } else {
                        $cat = \App\Models\Expense::categoryMeta($key);
                    }
                    $pct = $totalExpenses > 0 ? round($sum / $totalExpenses * 100) : 0;
                @endphp
                <div style="{{ $loop->last ? '' : 'margin-bottom:14px' }}">
                    <div class="bfh-row">
                        <span style="color:#fff;font-size:13px">{{ $cat['icon'] }} {{ $cat['label'] }}</span>
                        <span style="color:#ccc;font-size:13px;font-weight:600">UGX {{ number_format($sum) }}
                            <span style="color:#555;font-weight:400;font-size:11px">· {{ $pct }}% of spending</span>
                        </span>
                    </div>
                    <div class="bfh-progress-bar" style="margin-top:6px"><div class="bfh-progress-fill" style="width:{{ $pct }}%"></div></div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Entries --}}
    <div class="bfh-section-title">{{ $monthLabel }} entries</div>

    @if($grouped->isEmpty())
        <div class="bfh-card" style="text-align:center;padding:28px">
            <p style="font-size:32px;margin-bottom:10px">🧾</p>
            <p style="color:#555;font-size:13px">No expenses recorded for this month.</p>
        </div>
    @else
        @foreach($grouped as $day => $entries)
            <div class="bfh-section-title" style="margin-top:16px">
                {{ \Carbon\Carbon::parse($day)->format('D, d M') }} — UGX {{ number_format($entries->sum('amount')) }}
            </div>

            @foreach($entries as $item)
              @if($item['kind'] === 'allowance')
                @php $entry = $item['entry']; @endphp
                <a href="{{ route('admin.allowances.show', $entry->trainer_id) }}" style="text-decoration:none;display:block">
                    <div class="bfh-card" style="margin-bottom:10px;display:flex;align-items:center;gap:12px">
                        <div class="bfh-icon-box" style="font-size:18px">💰</div>
                        <div style="flex:1;min-width:0">
                            <p style="color:#fff;font-size:14px;font-weight:600">{{ $entry->trainer->name ?? 'Trainer' }}</p>
                            <p style="color:#888;font-size:12px;margin-top:2px">Allowance{{ $entry->reason ? ' · ' . $entry->reason : '' }}</p>
                            <p style="color:#555;font-size:11px;margin-top:2px">From the allowance ledger · edit it there</p>
                        </div>
                        <p style="color:#ff4444;font-size:15px;font-weight:700;white-space:nowrap">UGX {{ number_format($entry->amount) }}</p>
                    </div>
                </a>
              @else
                @php $expense = $item['expense']; @endphp
                <div class="bfh-card" style="margin-bottom:10px">
                    <div style="display:flex;align-items:center;gap:12px">
                        <div class="bfh-icon-box" style="font-size:18px">{{ $expense->category_icon }}</div>
                        <div style="flex:1;min-width:0">
                            <p style="color:#fff;font-size:14px;font-weight:600">{{ $expense->category_label }}</p>
                            @if($expense->description)
                                <p style="color:#888;font-size:12px;margin-top:2px">{{ $expense->description }}</p>
                            @endif
                            <p style="color:#555;font-size:11px;margin-top:2px">
                                {{ $expense->payment_method_label }}@if($expense->recorder) · by {{ $expense->recorder->name }}@endif
                            </p>
                        </div>
                        <p style="color:#ff4444;font-size:15px;font-weight:700;white-space:nowrap">UGX {{ number_format($expense->amount) }}</p>
                    </div>

                    <details style="margin-top:12px;padding-top:12px;border-top:0.5px solid #222">
                        <summary style="cursor:pointer;color:#FF6B00;font-size:12px;font-weight:600;list-style:none">Edit / delete</summary>

                        <form method="POST" action="{{ route('admin.expenses.update', $expense->id) }}" style="margin-top:14px">
                            @csrf
                            @method('PUT')
                            <div class="bfh-form-group">
                                <label class="bfh-form-label">Date</label>
                                <input type="date" name="date" value="{{ $expense->date->toDateString() }}" max="{{ today()->toDateString() }}" class="bfh-input" required>
                            </div>
                            <div class="bfh-form-group">
                                <label class="bfh-form-label">Category</label>
                                <select name="category" class="bfh-select" required>
                                    @foreach(\App\Models\Expense::CATEGORIES as $key => $cat)
                                        <option value="{{ $key }}" {{ $expense->category === $key ? 'selected' : '' }}>{{ $cat['icon'] }} {{ $cat['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="bfh-form-group">
                                <label class="bfh-form-label">Amount (UGX)</label>
                                <input type="number" name="amount" value="{{ (int) $expense->amount }}" min="1" step="1" inputmode="numeric" class="bfh-input js-amount" required>
                                <div class="bfh-stat-sub js-amount-preview" style="margin-top:6px"></div>
                            </div>
                            <div class="bfh-form-group">
                                <label class="bfh-form-label">Description</label>
                                <input type="text" name="description" value="{{ $expense->description }}" maxlength="150" class="bfh-input">
                            </div>
                            <div class="bfh-form-group">
                                <label class="bfh-form-label">Paid with</label>
                                <select name="payment_method" class="bfh-select" required>
                                    @foreach(\App\Models\Expense::PAYMENT_METHODS as $key => $label)
                                        <option value="{{ $key }}" {{ $expense->payment_method === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="bfh-btn sm">Save changes</button>
                        </form>

                        <form method="POST" action="{{ route('admin.expenses.destroy', $expense->id) }}"
                              onsubmit="return confirm('Delete this expense? This cannot be undone.')" style="margin-top:10px">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bfh-btn sm danger">Delete expense</button>
                        </form>
                    </details>
                </div>
              @endif
            @endforeach
        @endforeach
    @endif

    <script>
        // Live "UGX 150,000" preview under every amount field
        document.querySelectorAll('.js-amount').forEach(function (input) {
            var preview = input.parentElement.querySelector('.js-amount-preview');
            function render() {
                var v = parseInt(input.value, 10);
                preview.textContent = v > 0 ? 'UGX ' + v.toLocaleString('en-US') : '';
            }
            input.addEventListener('input', render);
            render();
        });
    </script>

</x-becky-layout>
