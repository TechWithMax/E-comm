<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ColourRequest;
use App\Models\Colour;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ColourController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(): View
    {
        return view('admin.colours.index', [
            'colours' => Colour::query()->withCount('variants')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function edit(Colour $colour): View
    {
        return view('admin.colours.form', compact('colour'));
    }

    public function store(ColourRequest $request): RedirectResponse
    {
        $colour = Colour::create($request->validated());
        $this->auditLogger->log('colour.created', $colour, [], $colour->only(['name', 'slug']));

        return back()->with('success', 'Colour added.');
    }

    public function update(ColourRequest $request, Colour $colour): RedirectResponse
    {
        $old = $colour->only(['name', 'slug', 'hex_code']);
        $colour->update($request->validated());
        $this->auditLogger->log('colour.updated', $colour, $old, $colour->only(['name', 'slug', 'hex_code']));

        return back()->with('success', 'Colour updated.');
    }

    public function destroy(Colour $colour): RedirectResponse
    {
        if ($colour->variants()->exists()) {
            return back()->with('error', 'This colour is used by product variants and cannot be deleted.');
        }

        $this->auditLogger->log('colour.deleted', $colour, $colour->only(['name', 'slug']), []);
        $colour->delete();

        return back()->with('success', 'Colour deleted.');
    }
}
