<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AlertController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Alert::class);

        $filters = $request->only(['type', 'level', 'read']);

        $alerts = Alert::query()
            ->with('order:id,equipment_id')
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when($filters['level'] ?? null, fn ($query, string $level) => $query->where('level', $level))
            ->when(array_key_exists('read', $filters) && $filters['read'] !== null, fn ($query) => $query->where('is_read', $filters['read'] === 'true'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Alert/Index', [
            'alerts' => $alerts,
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        abort(404);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort(404);
    }

    /**
     * Display the specified resource.
     */
    public function show(Alert $alert): Response
    {
        $this->authorize('view', $alert);

        if (! $alert->is_read) {
            $alert->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return Inertia::render('Alert/Show', [
            'alert' => $alert->load('order.equipment'),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Alert $alert)
    {
        abort(404);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Alert $alert): RedirectResponse
    {
        $this->authorize('update', $alert);

        $alert->update([
            'is_read' => (bool) $request->boolean('is_read', true),
            'read_at' => $request->boolean('is_read', true) ? now() : null,
        ]);

        return back()->with('success', 'Alerta atualizado.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Alert $alert)
    {
        abort(405);
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Alert::class);

        Alert::query()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'Todos os alertas foram marcados como lidos.');
    }
}
