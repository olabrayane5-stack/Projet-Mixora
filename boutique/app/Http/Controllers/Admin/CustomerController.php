<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    /**
     * Liste des clientes ayant un compte (les commandes invitées n'y figurent pas).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $cancelled = OrderStatus::Annulee->value;

        $customers = User::query()
            ->where('role', UserRole::Client->value)
            ->withCount(['orders as orders_count' => fn ($query) => $query->where('status', '!=', $cancelled)])
            ->withSum(['orders as orders_total' => fn ($query) => $query->where('status', '!=', $cancelled)], 'total')
            ->when($search !== '', function ($query) use ($search): void {
                $digits = preg_replace('/\D+/', '', $search) ?? '';

                $query->where(function ($sub) use ($search, $digits): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');

                    if ($digits !== '') {
                        $sub->orWhere('phone', 'like', '%'.$digits.'%');
                    }
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    /**
     * Fiche cliente : coordonnées, adresses, historique et total dépensé.
     */
    public function show(User $customer): View
    {
        abort_unless($customer->role === UserRole::Client, 404);

        $customer->load(['addresses.zone']);

        $orders = $customer->orders()->withCount('items')->latest()->get();
        $activeOrders = $orders->where('status', '!=', OrderStatus::Annulee);
        $totalSpent = (int) $activeOrders->sum('total');
        $averageBasket = $activeOrders->isNotEmpty() ? (int) round($totalSpent / $activeOrders->count()) : 0;

        $whatsappUrl = $customer->phone
            ? \App\Support\Format::whatsapp($customer->phone, 'Bonjour '.Str::before($customer->name, ' ').', c\'est MIXORA.')
            : null;

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'totalSpent' => $totalSpent,
            'averageBasket' => $averageBasket,
            'activeOrdersCount' => $activeOrders->count(),
            'whatsappUrl' => $whatsappUrl,
        ]);
    }
}
