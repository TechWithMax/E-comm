<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SizeRequest;
use App\Models\Size;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SizeController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(): View
    {
        return view('admin.sizes.index', [
            'sizes' => Size::query()->withCount('variants')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function edit(Size $size): View
    {
        return view('admin.sizes.form', compact('size'));
    }

    public function store(SizeRequest $request): RedirectResponse
    {
        $size = Size::create($request->validated());
        $this->auditLogger->log('size.created', $size, [], $size->only(['name', 'code']));

        return back()->with('success', 'Size added.');
    }

    public function update(SizeRequest $request, Size $size): RedirectResponse
    {
        $old = $size->only(['name', 'code']);
        $size->update($request->validated());
        $this->auditLogger->log('size.updated', $size, $old, $size->only(['name', 'code']));

        return back()->with('success', 'Size updated.');
    }

    public function destroy(Size $size): RedirectResponse
    {
        if ($size->variants()->exists()) {
            return back()->with('error', 'This size is used by product variants and cannot be deleted.');
        }

        $this->auditLogger->log('size.deleted', $size, $size->only(['name', 'code']), []);
        $size->delete();

        return back()->with('success', 'Size deleted.');
    }
}
