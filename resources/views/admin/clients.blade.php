<x-becky-layout>

    <div style="margin-bottom:24px">
        <h2 style="color:#fff;font-size:22px;font-weight:800">All <span style="color:#FF6B00">Clients</span></h2>
        <p style="color:#777;font-size:13px;margin-top:4px">{{ $regularClients->count() + $corporateClients->flatten()->count() }} client(s) found</p>
    </div>

    @include('clients._list', ['prefix' => 'admin'])

</x-becky-layout>
