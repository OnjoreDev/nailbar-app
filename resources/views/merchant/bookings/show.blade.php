<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 leading-tight">
                    Booking #{{ $booking->id }} — {{ $booking->client_name }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $merchant->business_name }} &middot; {{ optional($booking->booking_date)->format('l, M d, Y') }}
                </p>
            </div>
            <a href="{{ route('merchant.dashboard', ['date' => optional($booking->booking_date)->toDateString()]) }}"
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-xs font-semibold hover:bg-gray-200 transition">
                &larr; Back to Bookings
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="p-4 bg-green-50 border border-green-200 text-green-700 rounded-2xl text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left: Client, Service & Payment Info -->
                <div class="lg:col-span-2 bg-white p-6 md:p-8 rounded-3xl border border-gray-100 shadow-sm space-y-6">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                        <h3 class="font-bold text-lg text-gray-900">Appointment Details</h3>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold uppercase
                            @if($booking->status === 'completed') bg-green-50 text-green-700
                            @elseif($booking->status === 'confirmed') bg-blue-50 text-blue-700
                            @elseif($booking->status === 'cancelled') bg-red-50 text-red-700
                            @else bg-amber-50 text-amber-700 @endif">
                            {{ $booking->status }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Client Name</dt>
                            <dd class="mt-1 font-semibold text-gray-900">{{ $booking->client_name }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Phone Number</dt>
                            <dd class="mt-1 font-semibold text-gray-900">{{ $booking->client_phone }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Email</dt>
                            <dd class="mt-1 text-gray-700">{{ $booking->client_email ?? 'Not provided' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Appointment Date</dt>
                            <dd class="mt-1 font-semibold text-gray-900">{{ optional($booking->booking_date)->format('M d, Y') }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Service</dt>
                            <dd class="mt-1 font-semibold text-pink-600">{{ $booking->service->name ?? 'N/A' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Service Price / Deposit</dt>
                            <dd class="mt-1 font-semibold text-gray-900">
                                KSh {{ number_format($booking->service->price ?? 0, 2) }}
                                <span class="text-xs font-normal text-gray-500">(Deposit: KSh {{ number_format($booking->deposit_amount, 2) }})</span>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Payment Method &amp; Status</dt>
                            <dd class="mt-1 uppercase text-xs font-semibold text-gray-800">
                                {{ $booking->payment_method }} &middot; {{ $booking->payment_status }}
                            </dd>
                        </div>

                        @if($booking->mpesa_receipt_number)
                            <div>
                                <dt class="text-xs font-semibold uppercase text-gray-400">M-Pesa Receipt</dt>
                                <dd class="mt-1 font-mono text-xs font-semibold text-gray-900">{{ $booking->mpesa_receipt_number }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="pt-4 border-t border-gray-100">
                        <dt class="text-xs font-semibold uppercase text-gray-400 mb-1.5">Client Notes / Design Requests</dt>
                        <dd class="text-sm text-gray-700 bg-gray-50 p-4 rounded-2xl">
                            {{ $booking->notes ?: 'No special notes provided by the client.' }}
                        </dd>
                    </div>
                </div>

                <!-- Right: Quick Status Update -->
                <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm h-fit space-y-4">
                    <h3 class="font-bold text-base text-gray-900">Update Booking</h3>
                    <form action="{{ route('merchant.bookings.update-status', $booking) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="status" class="block text-xs font-semibold uppercase text-gray-500 mb-1.5">Appointment Status</label>
                            <select name="status" id="status" class="w-full rounded-xl border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500">
                                <option value="pending" {{ $booking->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="confirmed" {{ $booking->status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                <option value="completed" {{ $booking->status === 'completed' ? 'selected' : '' }}>Completed</option>
                                <option value="cancelled" {{ $booking->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>

                        <div>
                            <label for="payment_status" class="block text-xs font-semibold uppercase text-gray-500 mb-1.5">Payment Status</label>
                            <select name="payment_status" id="payment_status" class="w-full rounded-xl border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500">
                                <option value="pending" {{ $booking->payment_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="paid" {{ $booking->payment_status === 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="failed" {{ $booking->payment_status === 'failed' ? 'selected' : '' }}>Failed</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-gray-900 text-white rounded-xl text-sm font-semibold hover:bg-gray-800 transition">
                            Save Changes
                        </button>
                    </form>
                </div>
            </div>

            <!-- Inspiration Pictures Gallery -->
            <div class="bg-white p-6 md:p-8 rounded-3xl border border-gray-100 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-lg text-gray-900">Style Inspiration Pictures</h3>
                    @php
                        $inspos = is_array($booking->inspiration_images) ? $booking->inspiration_images : [];
                    @endphp
                    <span class="text-xs font-semibold text-pink-600 bg-pink-50 px-3 py-1 rounded-full">
                        {{ count($inspos) }} {{ Str::plural('image', count($inspos)) }}
                    </span>
                </div>

                @if(!empty($inspos))
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                        @foreach($inspos as $index => $path)
                            <a href="{{ asset('storage/' . $path) }}" target="_blank" rel="noopener noreferrer"
                               class="group relative block rounded-2xl overflow-hidden border border-gray-200 bg-gray-50 aspect-square">
                                <img
                                    src="{{ asset('storage/' . $path) }}"
                                    alt="Inspiration {{ $index + 1 }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200"
                                >
                                <span class="absolute bottom-2.5 right-2.5 px-2.5 py-1 rounded-lg bg-black/70 text-white text-xs font-medium opacity-90 group-hover:opacity-100">
                                    Open Full Size &nearr;
                                </span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="p-8 text-center text-sm text-gray-400 border border-dashed border-gray-200 rounded-2xl">
                        No inspiration pictures were uploaded for this booking.
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>