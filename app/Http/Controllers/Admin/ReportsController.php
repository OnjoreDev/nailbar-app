<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Merchant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public function index(Request $request)
    {
        $merchantId = $request->input('merchant_id');
        $merchants = Merchant::orderBy('business_name')->get();

        // Count valid bookings (not cancelled, and if mpesa then paid)
        $validBookings = $this->validBookingsQuery($merchantId);

        // Revenue uses service price for non-cancelled bookings; adjust if you track paid deposits separately
        $revenueQuery = DB::table('bookings')
            ->join('services', 'bookings.service_id', '=', 'services.id')
            ->where('bookings.status', '!=', 'cancelled')
            ->where(function ($q) {
                $q->where('bookings.payment_method', 'cash')
                    ->orWhere(function ($mpesa) {
                        $mpesa->where('bookings.payment_method', 'mpesa')
                            ->where('bookings.payment_status', 'paid');
                    });
            })
            ->when($merchantId, fn($q) => $q->where('bookings.merchant_id', $merchantId));

        // 1. Daily Revenue (Last 30 days)
        $startDay = Carbon::today()->subDays(29)->toDateString();
        $dailyRows = (clone $revenueQuery)
            ->whereDate('bookings.booking_date', '>=', $startDay)
            ->selectRaw('DATE(bookings.booking_date) as day, SUM(services.price) as revenue, COUNT(*) as bookings_count')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $dailyLabels = [];
        $dailyRevenue = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i)->toDateString();
            $dailyLabels[] = Carbon::parse($d)->format('M d');
            $dailyRevenue[] = (float) ($dailyRows[$d]->revenue ?? 0);
        }

        // 2. Monthly Revenue (Last 12 months)
        $startMonth = Carbon::today()->subMonths(11)->startOfMonth()->toDateString();
        $monthlyRows = (clone $revenueQuery)
            ->whereDate('bookings.booking_date', '>=', $startMonth)
            ->selectRaw("DATE_FORMAT(bookings.booking_date, '%Y-%m') as ym, SUM(services.price) as revenue")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get()
            ->keyBy('ym');

        $monthlyLabels = [];
        $monthlyRevenue = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = Carbon::today()->subMonths($i);
            $key = $m->format('Y-m');
            $monthlyLabels[] = $m->format('M Y');
            $monthlyRevenue[] = (float) ($monthlyRows[$key]->revenue ?? 0);
        }

        // 3. Peak Day (highest revenue day)
        $peakDay = (clone $revenueQuery)
            ->selectRaw('DATE(bookings.booking_date) as booking_day, SUM(services.price) as total_revenue, COUNT(*) as total_bookings')
            ->groupBy('booking_day')
            ->orderByDesc('total_revenue')
            ->first();

        // 4. Highest Visiting Customer (most bookings, then highest spend)
        $topCustomers = (clone $revenueQuery)
            ->selectRaw('
                bookings.client_phone,
                MAX(bookings.client_name) as client_name,
                COUNT(*) as visits_count,
                SUM(services.price) as total_spent,
                MAX(bookings.booking_date) as last_visit
            ')
            ->groupBy('bookings.client_phone')
            ->orderByDesc('visits_count')
            ->orderByDesc('total_spent')
            ->limit(5)
            ->get();

        $highestCustomer = $topCustomers->first();

        // Summary KPIs
        $totalRevenue = (float) (clone $revenueQuery)->sum('services.price');
        $currentMonthRevenue = (float) (clone $revenueQuery)
            ->whereBetween('bookings.booking_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('services.price');
        $todayRevenue = (float) (clone $revenueQuery)
            ->whereDate('bookings.booking_date', today()->toDateString())
            ->sum('services.price');
        $totalBookingsCount = (clone $validBookings)->count();

        return view('admin.dashboard', compact(
            'merchants',
            'merchantId',
            'totalRevenue',
            'currentMonthRevenue',
            'todayRevenue',
            'totalBookingsCount',
            'dailyLabels',
            'dailyRevenue',
            'monthlyLabels',
            'monthlyRevenue',
            'peakDay',
            'highestCustomer',
            'topCustomers'
        ));
    }

    public function reports(Request $request)
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->endOfMonth()->toDateString());
        $merchantId = $request->input('merchant_id');
        $merchants = Merchant::orderBy('business_name')->get();

        $bookings = Booking::with(['service', 'merchant'])
            ->whereBetween('booking_date', [$from, $to])
            ->when($merchantId, fn($q) => $q->where('merchant_id', $merchantId))
            ->latest('booking_date')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports', compact('bookings', 'merchants', 'from', 'to', 'merchantId'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->endOfMonth()->toDateString());
        $merchantId = $request->input('merchant_id');

        $rows = Booking::with(['service', 'merchant'])
            ->whereBetween('booking_date', [$from, $to])
            ->when($merchantId, fn($q) => $q->where('merchant_id', $merchantId))
            ->orderBy('booking_date')
            ->get();

        $filename = "nailbar-report-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Merchant', 'Client Name', 'Phone', 'Service', 'Price (KSh)', 'Payment Method', 'Payment Status', 'Booking Status']);

            foreach ($rows as $b) {
                fputcsv($handle, [
                    optional($b->booking_date)->toDateString(),
                    $b->merchant->business_name ?? '',
                    $b->client_name,
                    $b->client_phone,
                    $b->service->name ?? '',
                    $b->service->price ?? 0,
                    $b->payment_method,
                    $b->payment_status,
                    $b->status,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function validBookingsQuery(?string $merchantId)
    {
        return Booking::query()
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) {
                $q->where('payment_method', 'cash')
                    ->orWhere(function ($mpesa) {
                        $mpesa->where('payment_method', 'mpesa')
                            ->where('payment_status', 'paid');
                    });
            })
            ->when($merchantId, fn($q) => $q->where('merchant_id', $merchantId));
    }
}
