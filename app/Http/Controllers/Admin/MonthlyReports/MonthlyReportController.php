<?php

namespace App\Http\Controllers\Admin\MonthlyReports;

use App\Helpers\PermissionHelper;
use App\Http\Controllers\Controller;
use App\Models\Admin\Group;
use App\Models\Admin\MonthlyReports\MonthlyReport;
use App\Models\Admin\MonthlyReports\MonthlyReportTemplate;
use App\Models\Admin\Project;
use App\Models\User;
use App\Support\ProjectManagerProjectAccess;
use App\Support\ProjectsManagerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MonthlyReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:App\Models\Admin\MonthlyReports\MonthlyReport,view')->only(['index', 'show', 'printDocument']);
        $this->middleware('permission:App\Models\Admin\MonthlyReports\MonthlyReport,create')->only(['create', 'store', 'duplicate']);
        $this->middleware('permission:App\Models\Admin\MonthlyReports\MonthlyReport,edit')->only(['edit', 'update', 'submit', 'reopen', 'reopenApproved', 'signoff', 'reassign']);
        $this->middleware('permission:App\Models\Admin\MonthlyReports\MonthlyReport,delete')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $status = $request->input('status');
        $projectId = $request->input('project_id');

        $scope = PermissionHelper::getEffectiveScope($user, MonthlyReport::class);

        $query = MonthlyReport::with(['template', 'project', 'creator', 'blocks']);

        if (! $scope['sees_all']) {
            $query->whereIn('project_id', $scope['project_ids']);
        }

        if ($user->type !== 'super-admin' && ProjectsManagerAccess::isProjectsManager($user)) {
            $roleQueueIds = MonthlyReport::query()
                ->where(fn ($q) => $q->where('created_by', $user->id)
                    ->orWhere('assigned_to', $user->id)
                    ->orWhere('review_role_key', Group::ROLE_PROJECTS_MANAGER))
                ->get()
                ->filter(fn (MonthlyReport $report) => ProjectsManagerAccess::canViewRecord($user, MonthlyReport::class, $report))
                ->modelKeys();

            $query->whereIn('id', $roleQueueIds ?: [-1]);
        }

        $reports = $query
            ->when($status, fn ($q, $v) => $q->where('status', $v))
            ->when($projectId, fn ($q, $v) => $q->where('project_id', $v))
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $projects = Project::ordered()->get();

        return view('admin.monthly-reports.index', compact('reports', 'projects', 'status', 'projectId'));
    }

    public function create()
    {
        $templates = MonthlyReportTemplate::where('is_active', true)->orderBy('title_ar')->get();
        $projects = ProjectManagerProjectAccess::projects(auth()->user(), MonthlyReport::class);
        $defaultProjectId = $projects->count() === 1 ? $projects->first()->id : null;

        return view('admin.monthly-reports.create', compact('templates', 'projects', 'defaultProjectId'));
    }

    public function store(Request $request)
    {
        $projectIds = ProjectManagerProjectAccess::projects(auth()->user(), MonthlyReport::class)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        $projectRules = auth()->user()->type === 'super-admin'
            ? ['nullable', 'integer', 'exists:projects,id']
            : ['required', 'integer', Rule::in($projectIds)];

        $validated = $request->validate([
            'template_id' => 'required|exists:monthly_report_templates,id',
            'title' => 'nullable|string|max:255',
            'project_id' => $projectRules,
            'period' => 'nullable|string|max:20',
        ], [
            'project_id.required' => 'اختر مشروعاً من المشاريع المسندة إليك كمدير مشروع.',
            'project_id.in' => 'اختر مشروعاً من المشاريع المسندة إليك كمدير مشروع.',
        ]);

        $template = MonthlyReportTemplate::findOrFail($validated['template_id']);
        // عدد الصفحات يُقرأ حصراً من القالب — لا يُقبل من نموذج التقرير
        $pageCount = max(1, min(60, (int) ($template->default_page_count ?? 1)));

        $report = MonthlyReport::create([
            'template_id' => $template->id,
            'template_version' => $template->version,
            'title' => $validated['title'] ?? null,
            'project_id' => $validated['project_id'] ?? null,
            'period' => $validated['period'] ?? null,
            'status' => 'draft',
            'page_count' => $pageCount,
            'data' => null,
            'created_by' => auth()->id(),
            'assigned_to' => null,
            'signed_at' => null,
        ]);

        foreach ($template->sections() as $section) {
            $report->blocks()->create([
                'block_key' => $section['key'] ?? null,
                'page_number' => max(1, min((int) ($section['page'] ?? 1), $pageCount)),
                'json_value' => $section['default_rows'] ?? null,
                'updated_by' => null,
                'locked' => false,
            ]);
        }

        $report->logWorkflow('create', null, 'تم إنشاء التقرير من قالب: '.$template->title_ar, 'draft');

        return redirect()->route('admin.monthly-reports.edit', $report)
            ->with('success', 'تم إنشاء التقرير — ابدأ بتعبئة أقسامه');
    }

    public function duplicate(MonthlyReport $report)
    {
        abort_unless(ProjectManagerProjectAccess::canCreateForProject(
            auth()->user(), MonthlyReport::class, $report->project_id ? (int) $report->project_id : null
        ), 403, 'لا يمكنك إنشاء تقرير لمشروع غير مسند إليك.');

        $pageCount = max(1, (int) $report->page_count);
        $template = $report->template;

        $copy = MonthlyReport::create([
            'template_id' => $report->template_id,
            'template_version' => $report->template_version,
            'title' => trim(($report->title ?: ($template?->title_ar ?? 'تقرير شهري')).' — نسخة'),
            'project_id' => $report->project_id,
            'period' => $report->period,
            'status' => 'draft',
            'page_count' => $pageCount,
            'data' => $report->data,
            'cover_path' => $report->cover_path,
            'created_by' => auth()->id(),
            'assigned_to' => null,
            'signed_at' => null,
        ]);

        $copiedKeys = [];
        foreach ($report->blocks as $block) {
            $copy->blocks()->create([
                'block_key' => $block->block_key,
                'page_number' => max(1, min((int) $block->page_number, $pageCount)),
                'json_value' => $block->json_value,
                'updated_by' => auth()->id(),
                'locked' => false,
            ]);
            $copiedKeys[] = $block->block_key;
        }

        // أقسام أُضيفت على القالب بعد إنشاء التقرير الأصلي — تُنسخ كفراغات
        foreach ($template->sections() as $section) {
            if (! in_array($section['key'] ?? null, $copiedKeys, true)) {
                $copy->blocks()->create([
                    'block_key' => $section['key'] ?? null,
                    'page_number' => max(1, min((int) ($section['page'] ?? 1), $pageCount)),
                    'json_value' => null,
                    'updated_by' => null,
                    'locked' => false,
                ]);
            }
        }

        $copy->logWorkflow('create', null, 'نسخة من التقرير #'.$report->id.' قابلة للتعديل', 'draft');

        return redirect()->route('admin.monthly-reports.edit', $copy)
            ->with('success', 'تم إنشاء نسخة من التقرير — عدّلها كما تريد');
    }

    public function show(MonthlyReport $report)
    {
        abort_unless(ProjectsManagerAccess::canViewRecord(auth()->user(), MonthlyReport::class, $report), 403);

        $report->load(['template', 'project', 'creator', 'assignee', 'blocks.updater', 'signoffs.user', 'workflowActions.fromUser', 'workflowActions.toUser']);

        // قائمة المستخدمين لمنسدلة الإحالة (عند الإرسال أو إعادة الإحالة)
        $reviewers = $report->status === 'under_review' && $report->review_role_key !== Group::ROLE_PROJECTS_MANAGER
            ? User::orderBy('name')->get()
            : collect();

        return view('admin.monthly-reports.show', compact('report', 'reviewers'));
    }

    public function edit(MonthlyReport $report)
    {
        abort_unless(ProjectsManagerAccess::canViewRecord(auth()->user(), MonthlyReport::class, $report), 403);

        if (! in_array($report->status, ['draft', 'rejected'], true)) {
            return redirect()->route('admin.monthly-reports.show', $report)
                ->with('error', 'تعبئة الأقسام متاحة فقط للمسودات أو التقارير المعاد فتحها');
        }

        $report->load(['template', 'project', 'creator', 'blocks']);

        return view('admin.monthly-reports.edit', compact('report'));
    }

    public function update(Request $request, MonthlyReport $report)
    {
        abort_unless(ProjectsManagerAccess::canViewRecord(auth()->user(), MonthlyReport::class, $report), 403);

        if (in_array($report->status, ['under_review', 'approved'], true)) {
            return back()->with('error', 'التقرير ليس في حالة قابلة للتعديل حالياً');
        }

        $reportInput = $request->validate([
            'title' => 'sometimes|nullable|string|max:255',
            'section_spacing' => 'sometimes|in:compact,normal,spacious',
        ]);

        $user = auth()->user();
        $isCreator = $user->id === (int) $report->created_by;

        $coverInput = $request->validate([
            'cover_image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:8192',
            'remove_cover' => 'nullable|boolean',
        ]);

        if ($request->hasFile('cover_image')) {
            if ($report->cover_path) {
                Storage::disk('public')->delete($report->cover_path);
            }
            $report->update(['cover_path' => $request->file('cover_image')->store('doc-covers', 'public')]);
        } elseif (! empty($coverInput['remove_cover']) && $report->cover_path) {
            Storage::disk('public')->delete($report->cover_path);
            $report->update(['cover_path' => null]);
        }

        $reportChanges = [];
        if (array_key_exists('title', $reportInput)) {
            $reportChanges['title'] = $reportInput['title'];
        }
        if (array_key_exists('section_spacing', $reportInput)) {
            $reportChanges['data'] = array_merge($report->data ?? [], [
                'section_spacing' => $reportInput['section_spacing'],
            ]);
        }
        if ($reportChanges !== []) {
            $report->update($reportChanges);
        }

        // عدد الصفحات غير قابل للتعديل من التقرير — يُدار من القالب فقط
        $pageCount = max(1, (int) $report->page_count);

        $blocksInput = $request->input('blocks', []);
        $locksInput = $request->input('lock', []);
        $sections = $report->sections();

        foreach ($sections as $section) {
            $key = $section['key'];
            $block = $report->blocks->firstWhere('block_key', $key);

            $editable = ! $block?->locked || $isCreator;
            if (! $editable) {
                continue;
            }

            if (($section['type'] ?? '') === 'annex_uploads') {
                $existing = (array) ($block?->json_value ?? []);
                $items = $section['items'] ?? [];
                $remove = $request->input("blocks.{$key}.remove", []);

                foreach ($items as $idx => $item) {
                    if (! empty($remove[$idx]) && ! empty($existing[$idx]['file_path'])) {
                        Storage::disk('public')->delete($existing[$idx]['file_path']);
                        unset($existing[$idx]);
                    }

                    $fileKey = "annex_upload_{$key}_{$idx}";
                    if ($request->hasFile($fileKey)) {
                        $file = $request->file($fileKey);
                        if (! empty($existing[$idx]['file_path'])) {
                            Storage::disk('public')->delete($existing[$idx]['file_path']);
                        }
                        $path = $file->store("monthly-reports/{$report->id}/annexes", 'public');
                        $existing[$idx] = [
                            'title' => $item,
                            'file_path' => $path,
                            'file_name' => $file->getClientOriginalName(),
                            'file_size' => $file->getSize(),
                            'uploaded_at' => now()->toDateTimeString(),
                        ];
                    }
                }
                $value = $existing;
            } else {
                $value = $this->extractValue($section['type'] ?? 'paragraph', $blocksInput[$key] ?? []);
            }
            $shouldLock = ! empty($locksInput[$key]);
            $pageNumber = max(1, min((int) ($locksInput[$key.'_page'] ?? ($block?->page_number ?? 1)), $pageCount));

            if ($block) {
                $block->update([
                    'json_value' => $value,
                    'page_number' => $pageNumber,
                    'updated_by' => $user->id,
                    'locked' => $shouldLock,
                ]);
            }
        }

        $report->logWorkflow('update', null, 'تحديث محتوى الأقسام');

        return back()->with('success', 'تم حفظ الأقسام');
    }

    public function submit(Request $request, MonthlyReport $report)
    {
        abort_unless(ProjectManagerProjectAccess::canCreateForProject(
            auth()->user(), MonthlyReport::class, $report->project_id ? (int) $report->project_id : null
        ), 403, 'إحالة التقرير للمراجعة متاحة لمدير المشروع المسند إليه فقط.');

        $missing = $report->missingSections();

        if (! empty($missing)) {
            return back()->with('error', 'أقسام ناقصة قبل الإرسال: '.implode('، ', $missing));
        }

        ProjectsManagerAccess::assertConfigured(MonthlyReport::class, $report);

        $report->blocks()->update(['locked' => true]);
        $report->update([
            'status' => 'under_review',
            'assigned_to' => null,
            'review_role_key' => Group::ROLE_PROJECTS_MANAGER,
        ]);
        $report->logWorkflow('submit', null, 'أُرسل التقرير للمراجعة إلى دور مدير المشاريع', 'under_review');

        return back()->with('success', 'أُرسل التقرير للمراجعة إلى دور مدير المشاريع — أقسامه مقفلة');
    }

    public function reopen(MonthlyReport $report)
    {
        abort_unless(ProjectsManagerAccess::canViewRecord(auth()->user(), MonthlyReport::class, $report), 403);

        if ($report->status !== 'rejected') {
            return back()->with('error', 'إعادة الفتح متاحة فقط للتقارير المرفوضة');
        }

        $report->blocks()->update(['locked' => false]);
        $report->update(['status' => 'draft', 'signed_at' => null, 'assigned_to' => null, 'review_role_key' => null]);
        $report->logWorkflow('reopen', null, 'أُعيد فتح التقرير للتعديل — تُلغى الإحالة السابقة', 'draft');

        return redirect()->route('admin.monthly-reports.edit', $report)
            ->with('success', 'أُعيد فتح التقرير للتعديل');
    }

    public function reopenApproved(MonthlyReport $report)
    {
        abort_unless(ProjectsManagerAccess::canManageRecord(auth()->user(), MonthlyReport::class, $report), 403);

        if ($report->status !== 'approved') {
            return back()->with('error', 'إعادة فتح التعديل متاحة للتقارير المعتمدة فقط');
        }

        $report->blocks()->update(['locked' => false]);
        $report->update([
            'status' => 'draft',
            'signed_at' => null,
            'assigned_to' => null,
            'review_role_key' => null,
        ]);
        $report->logWorkflow('reopen', null, 'أُعيد فتح التقرير المعتمد للتعديل بواسطة إدارة المشاريع', 'draft');

        return redirect()->route('admin.monthly-reports.index')
            ->with('success', 'أُعيد فتح التقرير للتعديل. سيختفي من قائمتك حتى يُكمل مدير المشروع التعديل ويعيد إحالته إلى إدارة المشاريع.');
    }

    public function signoff(Request $request, MonthlyReport $report)
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject,comment',
            'note' => 'nullable|string|max:2000',
        ]);

        if (in_array($validated['action'], ['approve', 'reject'], true) && $report->status !== 'under_review') {
            return back()->with('error', 'الاعتماد أو الرفض متاح فقط للتقارير قيد المراجعة');
        }

        if ($report->isApproved()) {
            return back()->with('error', 'التقرير معتمد بالفعل');
        }

        // نظام الإحالة: الاعتماد/الرفض للمُحال إليه وحده (super-admin ليس استثناءً)،
        // والتعليق أثناء المراجعة كذلك. خارج المراجعة يبقى التعليق مفتوحاً لأصحاب edit.
        $requiresAssignee = in_array($validated['action'], ['approve', 'reject'], true)
            || ($validated['action'] === 'comment' && $report->status === 'under_review');
        if ($requiresAssignee && $report->review_role_key === Group::ROLE_PROJECTS_MANAGER) {
            if (! ProjectsManagerAccess::canManageRecord(auth()->user(), MonthlyReport::class, $report)) {
                return back()->with('error', 'الاعتماد والتعليق أثناء المراجعة متاحان لأعضاء دور مدير المشاريع المخولين ضمن نطاق التقرير فقط');
            }
        } elseif ($requiresAssignee && (int) $report->assigned_to !== (int) auth()->id()) {
            return back()->with('error', $report->assigned_to
                ? 'التقرير مُحال إليه إلى '.($report->assignee?->name ?? 'مستخدم آخر').' — لا يملك غيره الاعتماد أو التعليق'
                : 'التقرير غير مُحال إليه (أُرسل قبل نظام الإحالة) — لا يمكن اعتماده قبل إعادة الإحالة');
        }

        $role = auth()->user()->jobTitle?->title_ar;

        $report->signoffs()->create([
            'user_id' => auth()->id(),
            'role_label' => $role,
            'action' => $validated['action'],
            'note' => $validated['note'] ?? null,
        ]);

        if ($validated['action'] === 'approve') {
            $report->blocks()->update(['locked' => true]);
            $report->update(['status' => 'approved', 'signed_at' => now()]);
            $report->logWorkflow('approve', null, $validated['note'] ?? null, 'approved');

            return back()->with('success', 'تم اعتماد التقرير نهائياً');
        }

        if ($validated['action'] === 'reject') {
            $report->update(['status' => 'rejected']);
            $report->logWorkflow('reject', null, $validated['note'] ?? null, 'rejected');

            return back()->with('error', 'تم رفض التقرير — أعد فتحه للتعديل من صفحته');
        }

        $report->logWorkflow('comment', null, $validated['note'] ?? null);

        return back()->with('success', 'تمت إضافة الملاحظة');
    }

    /*
     * إعادة الإحالة: للمُحال إليه الحالي أو مدير النظام (super-admin) فقط،
     * وتعمل فقط على التقارير قيد المراجعة — تُستخدم أيضاً لإحالة التقارير
     * القديمة التي أُرسلت قبل نظام الإحالة (assigned_to = null).
     */
    public function reassign(Request $request, MonthlyReport $report)
    {
        if ($report->review_role_key === Group::ROLE_PROJECTS_MANAGER) {
            return back()->with('error', 'التقرير مُحال إلى دور مدير المشاريع ولا يحتاج إلى إعادة إحالة فردية');
        }

        $actor = auth()->user();
        $isCurrentAssignee = $report->assigned_to !== null && (int) $report->assigned_to === (int) $actor->id;

        if (! $isCurrentAssignee && $actor->type !== 'super-admin') {
            return back()->with('error', 'إعادة الإحالة متاحة للمُحال إليه أو مدير النظام فقط');
        }

        if ($report->status !== 'under_review') {
            return back()->with('error', 'إعادة الإحالة متاحة فقط للتقارير قيد المراجعة');
        }

        $validated = $request->validate([
            'reviewer_id' => 'required|exists:users,id',
        ], [
            'reviewer_id.required' => 'اختر المستخدم المُحال إليه.',
        ]);

        $newReviewerId = (int) $validated['reviewer_id'];
        $report->update(['assigned_to' => $newReviewerId, 'review_role_key' => null]);
        $report->logWorkflow('reassign', $newReviewerId, 'أُعيدت الإحالة إلى '.($report->assignee?->name ?? ''), 'under_review');

        return back()->with('success', 'أُعيدت الإحالة إلى '.($report->assignee?->name ?? ''));
    }

    public function printDocument(MonthlyReport $report)
    {
        abort_unless(ProjectsManagerAccess::canViewRecord(auth()->user(), MonthlyReport::class, $report), 403);

        $report->load(['template', 'project', 'creator', 'signoffs.user', 'blocks.updater']);

        return view('admin.monthly-reports.print', compact('report'));
    }

    public function destroy(MonthlyReport $report)
    {
        $user = auth()->user();
        abort_unless(ProjectsManagerAccess::canViewRecord($user, MonthlyReport::class, $report), 403);

        if (! PermissionHelper::canAccessRecord($user, MonthlyReport::class, 'delete', $report)) {
            return back()->with('error', 'لا تملك صلاحية حذف هذا التقرير أو أنه خارج نطاق صلاحياتك');
        }

        if ($user->type !== 'super-admin' && ! in_array($report->status, ['draft', 'rejected'], true)) {
            return back()->with('error', 'لا يمكن حذف التقرير في حالتي المراجعة والاعتماد إلا من قبل مدير النظام');
        }

        Storage::disk('public')->deleteDirectory("monthly-reports/{$report->id}");
        if ($report->cover_path) {
            Storage::disk('public')->delete($report->cover_path);
        }

        $report->delete();

        return redirect()->route('admin.monthly-reports.index')
            ->with('success', 'تم حذف التقرير');
    }

    private function extractValue(string $type, array $input): mixed
    {
        return match ($type) {
            'fields', 'key_value_table' => collect($input['fields'] ?? [])->filter(fn ($v) => trim((string) $v) !== '')->all(),
            'table' => collect($input['rows'] ?? [])
                ->map(fn ($row) => array_values($row ?? []))
                ->filter(fn ($row) => collect($row)->contains(fn ($v) => trim((string) $v) !== ''))
                ->values()
                ->all(),
            'list' => collect($input['items'] ?? [])->filter(fn ($v) => trim((string) $v) !== '')->values()->all(),
            default => trim((string) ($input['paragraph'] ?? '')),
        };
    }
}
