<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\TicketCategory;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', ['categories' => TicketCategory::where('tenant_id', request()->user()->tenant_id)->withCount('tickets')->orderBy('name')->get()]);
    }

    public function store(CategoryRequest $request, AuditLogger $audit): RedirectResponse
    {
        $cat = new TicketCategory(['name' => $request->validated('name'), 'slug' => $this->slug($request->validated('name'), $request->user()->tenant_id), 'tenant_id' => $request->user()->tenant_id, 'is_active' => true]);
        $cat->save();
        $audit->log('category.created', $request->user(), $cat, ['name' => $cat->name]);

        return back()->with('success', __('messages.categories.created'));
    }

    public function update(CategoryRequest $request, TicketCategory $category, AuditLogger $audit): RedirectResponse
    {
        abort_unless($category->tenant_id === $request->user()->tenant_id, 404);
        $category->fill(['name' => $request->validated('name'), 'is_active' => $request->boolean('is_active')])->save();
        $audit->log('category.updated', $request->user(), $category, ['name' => $category->name, 'is_active' => $category->is_active]);

        return back()->with('success', __('messages.categories.updated'));
    }

    /** Categories that were ever used are never deleted (history is preserved) – they can be deactivated instead. */
    public function destroy(\Illuminate\Http\Request $request, TicketCategory $category, AuditLogger $audit): RedirectResponse
    {
        abort_unless($category->tenant_id === $request->user()->tenant_id, 404);
        if ($category->tickets()->withTrashed()->exists()) {
            return back()->with('warning', __('messages.categories.in_use'));
        }
        $audit->log('category.deleted', $request->user(), $category, ['name' => $category->name]);
        $category->delete();

        return back()->with('success', __('messages.categories.deleted'));
    }

    private function slug(string $name, int $tenantId): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (TicketCategory::where('tenant_id', $tenantId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
