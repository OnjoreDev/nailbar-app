<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">
            {{ __('Waiting for Payment') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-md mx-auto sm:px-6 lg:px-8 text-center">
            <div class="bg-white rounded-3xl p-10 shadow-sm border border-gray-100 space-y-6">
                <!-- Animated Spinner (hidden once timed out or failed) -->
                <div id="spinner-container" class="relative w-20 h-20 mx-auto">
                    <div class="absolute inset-0 rounded-full border-4 border-green-100"></div>
                    <div class="absolute inset-0 rounded-full border-4 border-green-600 border-t-transparent animate-spin"></div>
                    <div class="absolute inset-0 flex items-center justify-center text-2xl">📲</div>
                </div>

                <!-- Timeout / Failure Icon (hidden initially) -->
                <div id="status-icon-failed" class="hidden w-20 h-20 mx-auto rounded-full bg-red-50 text-red-600 flex items-center justify-center text-3xl">
                    ⏱️
                </div>

                <div>
                    <h3 id="status-heading" class="text-xl font-bold text-gray-900">STK Push Sent!</h3>
                    <p id="status-description" class="text-sm text-gray-500 mt-2">
                        Please check your phone and enter your M-Pesa PIN to complete the <span class="font-semibold text-gray-800">KSh {{ number_format($booking->deposit_amount, 2) }}</span> deposit.
                    </p>
                </div>

                <div id="status-banner" class="p-4 bg-gray-50 rounded-2xl text-xs text-gray-400">
                    Booking Reference: <span class="font-bold text-gray-700">#{{ $booking->id }}</span><br>
                    <span id="status-subtext">Waiting for confirmation from Safaricom...</span>
                </div>

                <div id="action-links" class="space-y-2">
                    <a id="retry-payment-link" href="{{ route('booking.payment') }}" class="hidden w-full inline-flex items-center justify-center px-4 py-3 bg-gradient-to-r from-pink-600 to-rose-500 hover:from-pink-500 hover:to-rose-400 text-white rounded-2xl font-semibold text-xs uppercase tracking-widest shadow-sm transition">
                        Try Payment Again
                    </a>

                    <div>
                        <a href="{{ route('tenant.booking.create', $booking->merchant->slug) }}" class="text-xs text-red-500 hover:underline">
                            Cancel or try another payment method
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Polling Script -->
    @push('scripts')
    <script>
        const statusUrl = "{{ route('booking.status', $booking->id) }}";
        const pollIntervalMs = 3000; // Poll every 3 seconds
        const timeoutMs = 5 * 60 * 1000; // 5 minutes (300,000 ms)
        const startedAt = Date.now();

        const spinnerEl = document.getElementById('spinner-container');
        const failedIconEl = document.getElementById('status-icon-failed');
        const headingEl = document.getElementById('status-heading');
        const descriptionEl = document.getElementById('status-description');
        const bannerEl = document.getElementById('status-banner');
        const subtextEl = document.getElementById('status-subtext');
        const retryLinkEl = document.getElementById('retry-payment-link');

        let poller = null;

        function stopPolling() {
            if (poller !== null) {
                clearInterval(poller);
                poller = null;
            }
        }

        function showTerminalState(title, message, bannerNote) {
            stopPolling();

            spinnerEl.classList.add('hidden');
            failedIconEl.classList.remove('hidden');

            headingEl.textContent = title;
            descriptionEl.textContent = message;

            bannerEl.classList.remove('bg-gray-50', 'text-gray-400');
            bannerEl.classList.add('bg-red-50', 'text-red-600');
            subtextEl.textContent = bannerNote;

            retryLinkEl.classList.remove('hidden');
        }

        async function pollBookingStatus() {
            if (Date.now() - startedAt >= timeoutMs) {
                showTerminalState(
                    'Payment Timed Out',
                    'We did not receive confirmation from Safaricom within 5 minutes. If you dismissed or missed the prompt, you can try again.',
                    'Polling stopped after 5 minutes.'
                );
                return;
            }

            try {
                const response = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json' }
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                console.log('Polling check status:', data);

                if (data.payment_status === 'paid' || data.status === 'confirmed') {
                    stopPolling();
                    window.location.href = data.redirect_url;
                } else if (data.payment_status === 'failed' || data.status === 'cancelled') {
                    showTerminalState(
                        'Payment Not Completed',
                        'The M-Pesa request was cancelled or did not go through. You can request a new prompt or choose another payment option.',
                        'Transaction marked as ' + (data.payment_status || data.status) + '.'
                    );
                }
            } catch (error) {
                console.error('Polling error:', error);
            }
        }

        poller = setInterval(pollBookingStatus, pollIntervalMs);
    </script>
    @endpush
</x-app-layout>