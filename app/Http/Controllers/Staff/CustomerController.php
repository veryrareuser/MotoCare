<?php

namespace App\Http\Controllers\Staff;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Display a listing of registered customers.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $customers = User::query()
            ->where('role', UserRole::Customer)
            ->withCount(['motorcycles', 'bookings', 'serviceOrders'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhereHas('motorcycles', fn (Builder $query) => $query->where('license_plate', 'like', '%'.$search.'%'));
                });
            })
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $totalCustomers = User::query()->where('role', UserRole::Customer)->count();
        $activeCustomers = User::query()->where('role', UserRole::Customer)->where('is_active', true)->count();

        return view('staff.customers.index', [
            'customers' => $customers,
            'search' => $search,
            'status' => $status,
            'totalCustomers' => $totalCustomers,
            'activeCustomers' => $activeCustomers,
        ]);
    }

    /**
     * Display the specified customer's profile, motorcycles, and service history.
     */
    public function show(User $customer): View
    {
        abort_unless($customer->role === UserRole::Customer, 404);

        $customer->load([
            'motorcycles' => fn ($query) => $query->orderBy('brand')->orderBy('model'),
        ]);

        $recentBookings = $customer->bookings()
            ->with(['motorcycle', 'services'])
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $recentServiceOrders = $customer->serviceOrders()
            ->with(['motorcycle', 'services', 'invoice'])
            ->orderByDesc('checked_in_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('staff.customers.show', [
            'customer' => $customer,
            'recentBookings' => $recentBookings,
            'recentServiceOrders' => $recentServiceOrders,
        ]);
    }

    /**
     * Activate a customer account.
     */
    public function activate(Request $request, User $customer): RedirectResponse
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);
        abort_unless($customer->role === UserRole::Customer, 404);

        $customer->update(['is_active' => true]);

        return redirect()
            ->route('staff.customers.show', $customer)
            ->with('success', 'Akun pelanggan '.$customer->name.' diaktifkan.');
    }

    /**
     * Deactivate a customer account.
     */
    public function deactivate(Request $request, User $customer): RedirectResponse
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);
        abort_unless($customer->role === UserRole::Customer, 404);

        $customer->update(['is_active' => false]);

        return redirect()
            ->route('staff.customers.show', $customer)
            ->with('success', 'Akun pelanggan '.$customer->name.' dinonaktifkan.');
    }
}
