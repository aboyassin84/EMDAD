<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::withCount('invoices')->latest()->get();

        return view('projects', compact('projects'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        $data['is_active'] = $request->boolean('is_active', true);

        Project::create($data);

        return back()->with('success', 'تم إضافة المشروع بنجاح');
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $data = $this->validated($request, $project->id);
        $data['is_active'] = $request->boolean('is_active');
        $project->update($data);

        return back()->with('success', 'تم تعديل المشروع بنجاح');
    }

    public function destroy(Project $project): RedirectResponse
    {
        if ($project->invoices()->exists()) {
            return back()->with('error', 'لا يمكن حذف مشروع مرتبط بفواتير.');
        }

        $project->delete();

        return back()->with('success', 'تم حذف المشروع بنجاح');
    }

    private function validated(Request $request, ?int $ignore = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:projects,name'.($ignore ? ','.$ignore : '')],
            'description' => ['nullable', 'string'],
        ], [
            'name.required' => 'اسم المشروع مطلوب.',
            'name.unique' => 'اسم المشروع مستخدم بالفعل.',
        ]);
    }
}
