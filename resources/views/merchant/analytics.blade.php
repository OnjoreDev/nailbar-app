<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 leading-tight">
                    {{ $merchant->business_name }} — Analytics
                </h2>
                <p class="text-sm text-gray-500 mt-1">Daily &amp; monthly revenue, peak days, and repeat clients.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('merchant.dashboard') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-xs font-semibold hover:bg-gray-200 transition">
                    Bookings Dashboard
                </a>
                <a href="{{ route('merchant.reports') }}" class="px-4 py-2 bg-pink-600 text-white rounded-xl text-xs font-semibold hover:bg-pink-700 transition">
                    Detailed Reports
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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
                    <h3 class="font-bold text-gray-900 text-base mb-4">Daily Revenue (Last 30 Days)</h3>
                    <canvas id="merchantDailyChart" height="140"></canvas>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
                    <h3 class="font-bold text-gray-900 text-base mb-4">Monthly Revenue (Last 12 Months)</h3>
                    <canvas id="merchantMonthlyChart" height="140"></canvas>
                </div>
            </div>

            <!-- Top Visiting Customers -->
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-gray-900 text-base mb-4">Top Visiting Customers</h3>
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
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        new Chart(document.getElementById('merchantDailyChart'), {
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

        new Chart(document.getElementById('merchantMonthlyChart'), {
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
</x-app-layout>