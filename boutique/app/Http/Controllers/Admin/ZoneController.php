<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ZoneRequest;
use App\Models\Zone;
use App\Support\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.zones.index', [
            'zones' => Zone::query()->withCount('orders')->orderBy('id')->get(),
            'threshold' => Store::info()['free_shipping_threshold'],
            'canManageSettings' => $request->user()?->hasPermission('manage-settings') ?? false,
        ]);
    }

    public function create(): View
    {
        return view('admin.zones.form', [
            'zone' => new Zone(['fee' => 1000, 'is_active' => true]),
        ]);
    }

    public function store(ZoneRequest $request): RedirectResponse
    {
        $zone = Zone::query()->create($request->zoneData());

        return redirect()
            ->route('admin.zones.index')
            ->with('success', "La zone « {$zone->name} » a été créée.");
    }

    public function edit(Zone $zone): View
    {
        return view('admin.zones.form', [
            'zone' => $zone,
        ]);
    }

    public function update(ZoneRequest $request, Zone $zone): RedirectResponse
    {
        $zone->update($request->zoneData());

        return redirect()
            ->route('admin.zones.index')
            ->with('success', "La zone « {$zone->name} » a été mise à jour.");
    }

    /**
     * Active ou désactive une zone (sans la supprimer).
     */
    public function toggle(Zone $zone): RedirectResponse
    {
        $zone->update(['is_active' => ! $zone->is_active]);

        return back()->with(
            'success',
            $zone->is_active
                ? "La zone « {$zone->name} » est de nouveau proposée à la commande."
                : "La zone « {$zone->name} » a été désactivée (les commandes existantes sont conservées)."
        );
    }

    public function destroy(Zone $zone): RedirectResponse
    {
        if ($zone->orders()->exists()) {
            return redirect()
                ->route('admin.zones.index')
                ->with('error', "Impossible de supprimer « {$zone->name} » : des commandes y sont rattachées. Désactivez-la plutôt.");
        }

        $name = $zone->name;
        $zone->delete();

        return redirect()
            ->route('admin.zones.index')
            ->with('success', "La zone « {$name} » a été supprimée.");
    }
}
