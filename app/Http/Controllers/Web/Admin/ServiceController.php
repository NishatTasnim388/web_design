<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The ADMIN manages the services of the company (what customers can order).
 * A service is never deleted (old orders point to it): the admin hides it instead (is_active = false).
 * A hidden service disappears from the website and the order form; old orders keep working.
 *
 *   index()   GET  /admin/services              list
 *   create()  GET  /admin/services/new          form
 *   store()   POST /admin/services              save a new one
 *   edit()    GET  /admin/services/{id}/edit    form
 *   update()  PUT  /admin/services/{id}         save changes
 *   toggle()  POST /admin/services/{id}/toggle  show or hide
 */
class ServiceController extends Controller
{
    public function index(): View
    {
        return view('admin.services.index', [
            'services' => Service::withCount('orders')->orderByDesc('is_active')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.services.form', ['service' => new Service(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $service = new Service();
        $this->fill($service, $this->checked($request));
        $service->save();

        return redirect()->route('admin.services.index')->with('success', 'The service "'.$service->name.'" was added.');
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', ['service' => $service]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $this->fill($service, $this->checked($request));
        $service->save();

        return redirect()->route('admin.services.index')->with('success', 'The service "'.$service->name.'" was saved.');
    }

    /** Show or hide a service on the website and in the order form. */
    public function toggle(Service $service): RedirectResponse
    {
        $service->is_active = ! $service->is_active;
        $service->save();

        return back()->with('success', 'The service "'.$service->name.'" is now '.($service->is_active ? 'shown' : 'hidden').'.');
    }

    // ---------------------------------------------------------------------
    // Helper methods
    // ---------------------------------------------------------------------

    /** Check the form. Only http(s) addresses are allowed as demo link (no javascript: links). */
    private function checked(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],
            'demo_url' => ['nullable', 'string', 'max:255', 'regex:#^https?://#i'],
            'demo_name' => ['nullable', 'string', 'max:100'],
            'demo_category' => ['nullable', 'string', 'max:50'],
            'task_template' => ['nullable', 'string', 'max:5000'],
        ], [
            'demo_url.regex' => 'The demo link must start with http:// or https://',
        ]);
    }

    private function fill(Service $service, array $data): void
    {
        $service->name = $data['name'];
        $service->description = $data['description'];
        $service->demo_url = $data['demo_url'] ?? null;
        $service->demo_name = $data['demo_name'] ?? null;
        $service->demo_category = $data['demo_category'] ?? null;
        $service->task_template = $data['task_template'] ?? null;
        // a checkbox sends nothing when it is not ticked
        $service->is_active = request()->boolean('is_active');
    }
}
