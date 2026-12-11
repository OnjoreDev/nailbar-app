<x-admin-layout>
    <x-slot name="title">Users Directory</x-slot>
    <x-slot name="header">Users &amp; Accounts Overview</x-slot>

    <!-- Search & Role Filter -->
    <form method="GET" action="{{ route('admin.users') }}" class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-[220px]">
            <label for="search" class="block text-xs font-semibold uppercase text-gray-500 mb-1">Search User or Salon</label>
            <input
                type="text"
                name="search"
                id="search"
                value="{{ $search }}"
                placeholder="Name, email, or business name..."
                class="w-full rounded-xl border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500"
            >
        </div>

        <div>
            <label for="role" class="block text-xs font-semibold uppercase text-gray-500 mb-1">Role</label>
            <select name="role" id="role" class="rounded-xl border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500">
                <option value="">All Roles</option>
                <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="merchant" {{ $role === 'merchant' ? 'selected' : '' }}>Merchant</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 bg-pink-600 text-white text-sm font-semibold rounded-xl hover:bg-pink-700 transition">
                Filter
            </button>
            @if($search || $role)
                <a href="{{ route('admin.users') }}" class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-semibold rounded-xl hover:bg-gray-200 transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Users Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-100 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="py-3 px-4">User</th>
                        <th class="py-3 px-4">Roles</th>
                        <th class="py-3 px-4">Merchant Profile</th>
                        <th class="py-3 px-4">Services</th>
                        <th class="py-3 px-4">Bookings</th>
                        <th class="py-3 px-4">Joined</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($users as $user)
                        @php
                            $merchant = $user->merchant;
                            $bookingTotal = $merchant ? ($bookingCountsByMerchant[$merchant->id] ?? 0) : 0;
                        @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-gray-900">{{ $user->name }}</div>
                                <div class="text-xs text-gray-500">{{ $user->email }}</div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($user->roles as $r)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $r->name === 'admin' ? 'bg-purple-50 text-purple-700' : 'bg-pink-50 text-pink-700' }}">
                                            {{ $r->name }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-gray-400">No role</span>
                                    @endforelse
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                @if($merchant)
                                    <div class="font-semibold text-gray-900">{{ $merchant->business_name }}</div>
                                    <div class="text-xs text-gray-500">
                                        /{{ $merchant->slug }} &middot; {{ $merchant->phone }}
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">No merchant profile</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 font-semibold text-gray-700">
                                {{ $merchant ? ($user->services_count ?? 0) : '-' }}
                            </td>

                            <td class="py-3.5 px-4 font-semibold text-pink-600">
                                {{ $merchant ? $bookingTotal : '-' }}
                            </td>

                            <td class="py-3.5 px-4 text-xs text-gray-500 whitespace-nowrap">
                                {{ optional($user->created_at)->format('M d, Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-gray-400">
                                No users matched your filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-100">
            {{ $users->links() }}
        </div>
    </div>
</x-admin-layout>