@props(['title' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title . ' | ' : '' }}Admin | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin">
    <header class="admin-bar">
        <div class="container header-row">
            <a href="{{ route('admin.dashboard') }}" class="logo">YINJIANG <span>Admin</span></a>
            <nav class="nav">
                <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
                @can('orders.view')
                    <a href="{{ route('admin.orders.index') }}" @class(['active' => request()->routeIs('admin.orders.*')])>Orders</a>
                @endcan
                @can('products.manage')
                    <a href="{{ route('admin.products.index') }}" @class(['active' => request()->routeIs('admin.products.*')])>Products</a>
                @endcan
                @can('inventory.manage')
                    <a href="{{ route('admin.inventory.index') }}" @class(['active' => request()->routeIs('admin.inventory.*')])>Inventory</a>
                @endcan
                @can('categories.manage')
                    <a href="{{ route('admin.categories.index') }}" @class(['active' => request()->routeIs('admin.categories.*')])>Categories</a>
                @endcan
                @can('rfqs.view')
                    <a href="{{ route('admin.rfqs.index') }}" @class(['active' => request()->routeIs('admin.rfqs.*') || request()->routeIs('admin.quotations.*')])>RFQs</a>
                @endcan
                @can('payments.view')
                    <a href="{{ route('admin.payments.index') }}" @class(['active' => request()->routeIs('admin.payments.*')])>Payments</a>
                @endcan
                @can('customers.manage')
                    <a href="{{ route('admin.customers.index') }}" @class(['active' => request()->routeIs('admin.customers.*')])>Customers</a>
                @endcan
                @can('reports.view')
                    <a href="{{ route('admin.reports.index') }}" @class(['active' => request()->routeIs('admin.reports.*')])>Reports</a>
                @endcan
                @can('shipments.manage')
                    <a href="{{ route('admin.shipping.index') }}" @class(['active' => request()->routeIs('admin.shipping.*')])>Shipping</a>
                @endcan
                <a href="{{ route('home') }}">View store</a>
            </nav>
            <form method="POST" action="{{ route('store.logout') }}" style="display:inline">
                @csrf
                <button type="submit" class="linklike">Log out</button>
            </form>
        </div>
    </header>

    <main class="container">
        @if (session('status'))
            <div class="flash">{{ session('status') }}</div>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
