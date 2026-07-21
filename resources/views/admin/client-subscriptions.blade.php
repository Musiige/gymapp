<x-becky-layout>

    <div style="margin-bottom:24px">
        <a href="{{ route('admin.clients.show', $client->id) }}" style="color:#555;font-size:13px;text-decoration:none">← Back to {{ $client->name }}</a>
        <h2 style="color:#fff;font-size:22px;font-weight:800;margin-top:8px">
            Subscription <span style="color:#FF6B00">History</span>
        </h2>
    </div>

    @if($subscriptions->isEmpty())
        <div class="bfh-card" style="text-align:center;padding:20px">
            <p style="color:#555;font-size:13px">No subscriptions yet.</p>
        </div>
    @else
        @foreach($subscriptions as $sub)
            <div class="bfh-card" style="margin-bottom:10px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                    <p style="color:#fff;font-size:14px;font-weight:600">{{ $sub->membership->name }}</p>
                    <span class="bfh-badge {{ $sub->status }}">{{ $sub->status }}</span>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                    <div>
                        <p style="color:#666;font-size:10px;text-transform:uppercase;letter-spacing:1px">Total due</p>
                        <p style="color:#fff;font-size:13px;font-weight:600;margin-top:2px">UGX {{ number_format($sub->custom_price ?? $sub->membership->price) }}</p>
                    </div>
                    <div>
                        <p style="color:#666;font-size:10px;text-transform:uppercase;letter-spacing:1px">Paid</p>
                        <p style="color:#4caf50;font-size:13px;font-weight:600;margin-top:2px">UGX {{ number_format($sub->payment->amount_paid ?? 0) }}</p>
                    </div>
                </div>
                <div style="margin-top:10px;padding-top:10px;border-top:0.5px solid #222;display:flex;justify-content:space-between;align-items:center;gap:10px">
                    <p style="color:#555;font-size:11px">
                        {{ \Carbon\Carbon::parse($sub->start_date)->format('d M Y') }} → {{ \Carbon\Carbon::parse($sub->end_date)->format('d M Y') }}
                    </p>
                    <form method="POST" action="" id="sub-action-form-{{ $sub->id }}" onsubmit="return window.confirmSubAction(event, {{ $sub->id }})">
                        @csrf
                        <select class="bfh-select" style="font-size:11px;padding:6px 8px" onchange="window.handleSubAction(this, {{ $sub->id }})">
                            <option value="">Action…</option>
                            <option value="{{ route('admin.subscription.activate', $sub->id) }}" data-msg="Activate this subscription? All other subscriptions for this client will be marked as changed.">Activate</option>
                            <option value="{{ route('admin.subscription.expire', $sub->id) }}" data-msg="Mark this subscription as expired? The client will lose gym access.">Expire</option>
                            <option value="{{ route('admin.subscription.delete', $sub->id) }}" data-msg="Delete this subscription AND its payment record permanently? This cannot be undone.">Delete</option>
                        </select>
                    </form>
                </div>
            </div>
        @endforeach

        <script>
            window.handleSubAction = function(select, subId) {
                const form = document.getElementById('sub-action-form-' + subId);
                const selectedOption = select.options[select.selectedIndex];
                if (!select.value) return;
                const msg = selectedOption.getAttribute('data-msg');
                if (confirm(msg)) {
                    form.action = select.value;
                    form.submit();
                } else {
                    select.value = '';
                }
            };
        </script>
    @endif

</x-becky-layout>