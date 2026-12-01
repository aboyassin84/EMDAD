<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Project;
use App\Support\SecureUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::with('attachments')->withCount('invoices')->latest()->get();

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

    public function storeAttachments(Request $request, Project $project): RedirectResponse
    {
        SecureUpload::dropEmpty($request);
        $request->validate(SecureUpload::rules());
        if (! $request->hasFile('attachments')) {
            return back()->with('error', 'اختر طلب الإدارة للرفع.');
        }
        SecureUpload::storeMany($request->file('attachments'), 'projects/'.$project->id, $project, ['kind' => 'admin_request']);

        return back()->with('success', 'تم رفع طلب الإدارة الأصلي للمشروع.');
    }

    public function destroyAttachment(Project $project, Attachment $attachment): RedirectResponse
    {
        abort_unless($attachment->attachable_id === $project->id && $attachment->attachable_type === $project->getMorphClass(), 404);
        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return back()->with('success', 'تم حذف المرفق.');
    }

    public function downloadAttachment(Project $project, Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->attachable_id === $project->id && $attachment->attachable_type === $project->getMorphClass(), 404);

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_name);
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
