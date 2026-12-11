<x-admin-layout>
    <x-slot name="title">Admin Dashboard</x-slot>
    <x-slot name="header">Analytics &amp; Revenue Overview</x-slot>

    <!-- Merchant Filter -->
    <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
        <div class="flex items-center gap-3">
            <label for="merchant_id" class="text-xs font-semibold uppercase text-gray-500">Merchant:</label>
            <select name="merchant_id" id="merchant_id" onchange="this.form.submit()" class="rounded-xl border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500">
                <option value="">All Merchants</option>
                @foreach($merchants as $m)
                    <option value="{{ $m->id }}" {{ (string)$merchantId === (string)$m->id ? 'selected' : '' }}>
                        {{ $m->business_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <a href="{{ route('admin.reports') }}" class="px-4 py-2 bg-pink-600 text-white text-xs font-semibold rounded-xl hover:bg-pink-700 transition">
            Open Full Reports &rarr;
        </a>
    </form>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <p class="text-xs font-semibold uppercase text-gray-400">Today's Revenue</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">KSh {{ number_format($todayRevenue, 2) }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <p class="text-xs font-semibold uppercase text-gray-400">This Month's Revenue</p>
            <p class="text-2xl font-bold text-pink-600 mt-1">KSh {{ number_format($currentMonthRevenue, 2) }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <p class="text-xs font-semibold uppercase text-gray-400">Peak Revenue Day</p>
            @if($peakDay)
                <p class="text-lg font-bold text-gray-900 mt-1">{{ \Carbon\Carbon::parse($peakDay->booking_day)->format('M d, Y') }}</p>
                <p class="text-xs text-gray-500 mt-0.5">KSh {{ number_format($peakDay->total_revenue, 2) }} ({{ $peakDay->total_bookings }} bookings)</p>
            @else
                <p class="text-sm text-gray-400 mt-2">No data yet</p>
            @endif
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <p class="text-xs font-semibold uppercase text-gray-400">Highest Visiting Customer</p>
            @if($highestCustomer)
                <p class="text-lg font-bold text-gray-900 mt-1 truncate">{{ $highestCustomer->client_name }}</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ $highestCustomer->visits_count }} visits &middot; KSh {{ number_format($highestCustomer->total_spent, 0) }}</p>
            @else
                <p class="text-sm text-gray-400 mt-2">No data yet</p>
            @endif
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h2 class="font-bold text-gray-900 text-base mb-4">Daily Revenue (Last 30 Days)</h2>
            <canvas id="dailyRevenueChart" height="140"></canvas>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h2 class="font-bold text-gray-900 text-base mb-4">Monthly Revenue (Last 12 Months)</h2>
            <canvas id="monthlyRevenueChart" height="140"></canvas>
        </div>
    </div>

    <!-- Top Visiting Customers Table -->
    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <h2 class="font-bold text-gray-900 text-base mb-4">Top Visiting Customers</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-100 text-xs uppercase text-gray-400">
                    <tr>
                        <th class="py-2.5 pr-4">Customer</th>
                        <th class="py-2.5 px-4">Phone</th>
                        <th class="py-2.5 px-4">Visits</th>
                        <th class="py-2.5 px-4">Total Spend</th>
                        <th class="py-2.5 pl-4">Last Visit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($topCustomers as $customer)
                        <tr>
                            <td class="py-3 pr-4 font-semibold text-gray-900">{{ $customer->client_name }}</td>
                            <td class="py-3 px-4 text-gray-600">{{ $customer->client_phone }}</td>
                            <td class="py-3 px-4 font-bold text-pink-600">{{ $customer->visits_count }}</td>
                            <td class="py-3 px-4 text-gray-900">KSh {{ number_format($customer->total_spent, 2) }}</td>
                            <td class="py-3 pl-4 text-gray-500">{{ \Carbon\Carbon::parse($customer->last_visit)->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-gray-400">No customer visits recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @push('scripts')
    <script>
        new Chart(document.getElementById('dailyRevenueChart'), {
            type: 'line',
            data: {
                labels: @json($dailyLabels),
                datasets: [{
                    label: 'Daily Revenue (KSh)',
                    data: @json($dailyRevenue),
                    borderColor: '#db2777',
                    backgroundColor: 'rgba(219, 39, 119, 0.1)',
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true } }
            }
        });

        new Chart(document.getElementById('monthlyRevenueChart'), {
            type: 'bar',
            data: {
                labels: @json($monthlyLabels),
                datasets: [{
                    label: 'Monthly Revenue (KSh)',
                    data: @json($monthlyRevenue),
                    backgroundColor: '#ec4899',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true } }
            }
        });
    </script>
    @endpush
</x-admin-layout>