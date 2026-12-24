<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::withCount('userPlans')->orderBy('price')->get();

        return view('admin.plans', compact('plans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePlan($request);

        if ($request->hasFile('image')) {
            $data['image'] = $this->storePlanImage($request);
        }

        Plan::create($data);

        return back()->with('success', 'Plan VIP creado exitosamente.');
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $this->validatePlan($request);

        if ($request->hasFile('image')) {
            if ($plan->image) {
                $oldPath = public_path(ltrim($plan->image, '/'));
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $data['image'] = $this->storePlanImage($request);
        }

        $plan->update($data);

        return back()->with('success', "Plan {$plan->name} actualizado correctamente.");
    }

    public function toggleStatus(Plan $plan): RedirectResponse
    {
        $plan->update(['status' => ! $plan->status]);

        return back()->with('success', 'Estado del plan actualizado.');
    }

    public function toggleHome(Plan $plan): RedirectResponse
    {
        $plan->update(['show_on_home' => ! $plan->show_on_home]);

        return back()->with('success', 'Visibilidad en inicio actualizada.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->userPlans()->where('status', 'active')->exists()) {
            return back()->with('error', 'No puedes eliminar un plan que tiene membresías activas. Desactívalo en su lugar.');
        }

        if ($plan->image) {
            $oldPath = public_path(ltrim($plan->image, '/'));
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $plan->delete();

        return back()->with('success', 'Plan VIP eliminado correctamente.');
    }

    protected function storePlanImage(Request $request): string
    {
        $dir = public_path('uploads/plans');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'plan_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$ext;
        $file->move($dir, $filename);

        return 'uploads/plans/'.$filename;
    }

    protected function validatePlan(Request $request): array
    {
        $price = $this->normalizeCopNumber($request->input('price'));
        $maxReturn = $this->normalizeCopNumber($request->input('max_return'));
        $dailyPct = str_replace(',', '.', trim((string) $request->input('daily_percentage', '0')));
        $stockRaw = $request->input('stock');

        $request->merge([
            'price' => $price,
            'max_return' => $maxReturn,
            'daily_percentage' => $dailyPct,
            'stock' => ($stockRaw === '' || $stockRaw === null) ? null : (int) $stockRaw,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'price' => ['required', 'numeric', 'min:1000'],
            'daily_percentage' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'max_return' => ['nullable', 'numeric', 'min:1000'],
            'badge' => ['nullable', 'string', 'max:60'],
            'stock' => ['nullable', 'integer', 'min:0'],
        ]);

        $daily = round(((float) $validated['price'] * (float) $validated['daily_percentage']) / 100, 2);
        $calculatedMax = round($daily * (int) $validated['duration_days'], 2);

        if (empty($validated['max_return']) || (float) $validated['max_return'] < $daily) {
            $validated['max_return'] = $calculatedMax;
        }

        $validated['status'] = $request->boolean('status', true);
        $validated['show_on_home'] = $request->boolean('show_on_home', true);

        return $validated;
    }

    /**
     * Normaliza precios en COP aceptando puntos de miles o comas (ej. "150.000", "150,000", "150000").
     */
    protected function normalizeCopNumber(mixed $value): string
    {
        $str = trim((string) $value);
        if ($str === '') {
            return '';
        }

        return preg_replace('/[^\d]/', '', $str) ?: '0';
    }
}
