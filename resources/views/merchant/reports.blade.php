<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 leading-tight">
                    {{ $merchant->business_name }} — Detailed Reports
                </h2>
                <p class="text-sm text-gray-500 mt-1">Filter your bookings by date range or status and export to CSV.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('merchant.dashboard') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-xs font-semibold hover:bg-gray-200 transition">
                    Bookings Dashboard
                </a>
                <a href="{{ route('merchant.analytics') }}" class="px-4 py-2 bg-pink-50 text-pink-700 rounded-xl text-xs font-semibold hover:bg-pink-100 transition">
                    Analytics &amp; Graphs
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Filter Form -->
            <form method="GET" action="{{ route('merchant.reports') }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex flex-wrap items-end gap-4">
                <div>
                    <label for="from" class="block text-xs font-semibold uppercase text-gray-500 mb-1">From Date</label>
                    <input type="date" name="from" id="from" value="{{ $from }}" class="rounded-xl border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500">
                </div>

                <div>
                    <label for="to" class="block text-xs font-semibold uppercase text-gray-500 mb-1">To Date</label>
                    <input type="date" name="to" id="to" value="{{ $to }}" class="rounded-xl border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500">
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold uppercase text-gray-500 mb-1">Booking Status</label>
                    <select name="status" id="status" class="rounded-xl border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="confirmed" {{ $status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                        <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 bg-pink-600 text-white text-sm font-semibold rounded-xl hover:bg-pink-700 transition">
                        Filter
                    </button>
                    <a href="{{ route('merchant.reports.export', request()->query()) }}" class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-semibold rounded-xl hover:bg-gray-200 transition">
                        Export CSV
                    </a>
                </div>
            </form>

            <!-- Bookings Report Table -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="py-3 px-4">Date</th>
                                <th class="py-3 px-4">Client</th>
                                <th class="py-3 px-4">Service</th>
                                <th class="py-3 px-4">Amount</th>
                                <th class="py-3 px-4">Payment</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Inspiration</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($bookings as $booking)
                                <tr class="hover:bg-gray-50/60">
                                    <td class="py-3 px-4 whitespace-nowrap font-medium text-gray-900">
                                        {{ optional($booking->booking_date)->format('M d, Y') }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-gray-900">{{ $booking->client_name }}</div>
                                        <div class="text-xs text-gray-500">{{ $booking->client_phone }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-gray-700">
                                        {{ $booking->service->name ?? '-' }}
                                    </td>
                                    <td class="py-3 px-4 font-semibold text-gray-900">
                                        KSh {{ number_format($booking->service->price ?? 0, 2) }}
                                    </td>
                                    <td class="py-3 px-4 text-xs uppercase">
                                        <span class="font-semibold text-gray-700">{{ $booking->payment_method }}</span>
                                        <span class="text-gray-500">({{ $booking->payment_status }})</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold uppercase
                                            @if($booking->status === 'completed') bg-green-50 text-green-700
                                            @elseif($booking->status === 'confirmed') bg-blue-50 text-blue-700
                                            @elseif($booking->status === 'cancelled') bg-red-50 text-red-700
                                            @else bg-amber-50 text-amber-700 @endif">
                                            {{ $booking->status }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        @if(!empty($booking->inspiration_images))
                                            <div class="flex items-center -space-x-2">
                                                @foreach(array_slice($booking->inspiration_images, 0, 3) as $imgPath)
                                                    <a href="{{ asset('storage/' . $imgPath) }}" target="_blank" title="View inspiration image">
                                                        <img src="{{ asset('storage/' . $imgPath) }}" alt="Inspiration" class="w-8 h-8 rounded-lg object-cover ring-2 ring-white">
                                                    </a>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400">None</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-gray-400">
                                        No bookings found for this period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-gray-100">
                    {{ $bookings->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
