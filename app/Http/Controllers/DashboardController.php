<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Merchant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    /**
     * Merchant: Own studio graphs, daily/monthly revenue, peak day, top customers
     */
    public function merchantAnalytics()
    {
        $merchant = Auth::user()->merchant;
        abort_if(!$merchant, 403, 'Merchant profile not found.');

        $metrics = $this->buildRevenueMetrics($merchant->id);

        return view('merchant.analytics', array_merge([
            'merchant' => $merchant,
        ], $metrics));
    }

    /**
     * Merchant: Own studio bookings report
     */
    public function merchantReports(Request $request)
    {
        $merchant = Auth::user()->merchant;
        abort_if(!$merchant, 403, 'Merchant profile not found.');

        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->endOfMonth()->toDateString());
        $status = $request->input('status');

        $bookings = Booking::with(['service'])
            ->where('merchant_id', $merchant->id)
            ->whereBetween('booking_date', [$from, $to])
            ->when($status, fn($q) => $q->where('status', $status))
            ->latest('booking_date')
            ->paginate(20)
            ->withQueryString();

        return view('merchant.reports', compact('merchant', 'bookings', 'from', 'to', 'status'));
    }

    /**
     * General Admin: Platform-wide overview + user insights + graphs
     */
    public function adminDashboard(Request $request)
    {
        $merchantId = $request->input('merchant_id');
        $merchants = Merchant::orderBy('business_name')->get();

        $metrics = $this->buildRevenueMetrics($merchantId);

        // User statistics for General Admin
        $totalUsers = User::count();
        $merchantUsersCount = User::role('merchant')->count();
        $adminUsersCount = User::role('admin')->count();
        $recentUsers = User::with(['roles', 'merchant'])
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', array_merge([
            'merchants'          => $merchants,
            'merchantId'         => $merchantId,
            'totalUsers'         => $totalUsers,
            'merchantUsersCount' => $merchantUsersCount,
            'adminUsersCount'    => $adminUsersCount,
            'recentUsers'        => $recentUsers,
        ], $metrics));
    }

    /**
     * General Admin: Full Users Directory (everything about users)
     */
    public function users(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role');

        $users = User::with(['roles', 'merchant'])
            ->withCount([
                'merchant as services_count' => function ($query) {
                    $query->join('services', 'merchants.id', '=', 'services.merchant_id');
                },
            ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('merchant', fn($m) => $m->where('business_name', 'like', "%{$search}%"));
                });
            })
            ->when($role, fn($query) => $query->role($role))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // Attach booking counts for users who own a merchant profile
        $merchantIds = $users->pluck('merchant.id')->filter()->values();
        $bookingCountsByMerchant = $merchantIds->isNotEmpty()
            ? Booking::whereIn('merchant_id', $merchantIds)
            ->selectRaw('merchant_id, COUNT(*) as total_bookings')
            ->groupBy('merchant_id')
            ->pluck('total_bookings', 'merchant_id')
            : collect();

        return view('admin.users', compact('users', 'search', 'role', 'bookingCountsByMerchant'));
    }

    /**
     * General Admin: Filterable platform bookings report
     */
    public function adminReports(Request $request)
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->endOfMonth()->toDateString());
        $merchantId = $request->input('merchant_id');
        $status = $request->input('status');
        $merchants = Merchant::orderBy('business_name')->get();

        $bookings = Booking::with(['service', 'merchant'])
            ->whereBetween('booking_date', [$from, $to])
            ->when($merchantId, fn($q) => $q->where('merchant_id', $merchantId))
            ->when($status, fn($q) => $q->where('status', $status))
            ->latest('booking_date')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports', compact('bookings', 'merchants', 'from', 'to', 'merchantId', 'status'));
    }


    /**
     * CSV Export (scoped automatically if called by a non-admin merchant)
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        $merchantId = ($user && $user->hasRole('admin'))
            ? $request->input('merchant_id')
            : optional($user?->merchant)->id;

        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->endOfMonth()->toDateString());
        $status = $request->input('status');

        $rows = Booking::with(['service', 'merchant'])
            ->whereBetween('booking_date', [$from, $to])
            ->when($merchantId, fn($q) => $q->where('merchant_id', $merchantId))
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderBy('booking_date')
            ->get();

        $filename = "nailbar-report-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Date',
                'Merchant',
                'Client Name',
                'Phone',
                'Service',
                'Service Price (KSh)',
                'Deposit (KSh)',
                'Payment Method',
                'Payment Status',
                'Booking Status',
            ]);

            foreach ($rows as $b) {
                fputcsv($handle, [
                    optional($b->booking_date)->toDateString(),
                    $b->merchant->business_name ?? '',
                    $b->client_name,
                    $b->client_phone,
                    $b->service->name ?? '',
                    $b->service->price ?? 0,
                    $b->deposit_amount,
                    $b->payment_method,
                    $b->payment_status,
                    $b->status,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function buildRevenueMetrics($merchantId): array
    {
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

        // Daily revenue (last 30 days)
        $startDay = Carbon::today()->subDays(29)->toDateString();
        $dailyRows = (clone $revenueQuery)
            ->whereDate('bookings.booking_date', '>=', $startDay)
            ->selectRaw('DATE(bookings.booking_date) as day, SUM(services.price) as revenue')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $dailyLabels = [];
        $dailyRevenue = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();
            $dailyLabels[] = Carbon::parse($date)->format('M d');
            $dailyRevenue[] = (float) ($dailyRows[$date]->revenue ?? 0);
        }

        // Monthly revenue (last 12 months)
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
            $month = Carbon::today()->subMonths($i);
            $key = $month->format('Y-m');
            $monthlyLabels[] = $month->format('M Y');
            $monthlyRevenue[] = (float) ($monthlyRows[$key]->revenue ?? 0);
        }

        // Peak day
        $peakDay = (clone $revenueQuery)
            ->selectRaw('DATE(bookings.booking_date) as booking_day, SUM(services.price) as total_revenue, COUNT(*) as total_bookings')
            ->groupBy('booking_day')
            ->orderByDesc('total_revenue')
            ->first();

        // Highest visiting customers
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

        return [
            'totalRevenue'        => (float) (clone $revenueQuery)->sum('services.price'),
            'currentMonthRevenue' => (float) (clone $revenueQuery)
                ->whereBetween('bookings.booking_date', [
                    now()->startOfMonth()->toDateString(),
                    now()->endOfMonth()->toDateString(),
                ])
                ->sum('services.price'),
            'todayRevenue'        => (float) (clone $revenueQuery)
                ->whereDate('bookings.booking_date', today()->toDateString())
                ->sum('services.price'),
            'totalBookingsCount'  => (clone $revenueQuery)->count(),
            'dailyLabels'         => $dailyLabels,
            'dailyRevenue'        => $dailyRevenue,
            'monthlyLabels'       => $monthlyLabels,
            'monthlyRevenue'      => $monthlyRevenue,
            'peakDay'             => $peakDay,
            'highestCustomer'     => $highestCustomer,
            'topCustomers'        => $topCustomers,
        ];
    }
}
