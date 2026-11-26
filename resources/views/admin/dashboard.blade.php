<x-layouts.admin title="Dashboard">
    <div class="page-title"><h1>Dashboard</h1></div>
    <div class="stat-grid">
        <div class="stat"><strong>{{ $products }}</strong> products</div>
        <div class="stat"><strong>{{ $activeProducts }}</strong> active</div>
        <div class="stat"><strong>{{ $categories }}</strong> categories</div>
    </div>
    <p class="muted" style="margin-top:1.4rem">Orders, RFQs and reports arrive in later phases.</p>
</x-layouts.admin>
