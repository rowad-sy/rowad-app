<?php

use App\Http\Controllers\Admin\AdDesignRequestController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\BeneficiaryController;
use App\Http\Controllers\Admin\CenterController;
use App\Http\Controllers\Admin\CohortController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\EventCardController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\HandoverNoteController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\Hr\EmployeeController;
use App\Http\Controllers\Admin\Hr\EmployeeStatisticsController;
use App\Http\Controllers\Admin\Hr\HrAttendanceController;
use App\Http\Controllers\Admin\Hr\JobPositionController;
use App\Http\Controllers\Admin\Hr\LeaveApprovalController;
use App\Http\Controllers\Admin\Hr\LeavePolicyController;
use App\Http\Controllers\Admin\Hr\LeaveRequestController;
use App\Http\Controllers\Admin\Hr\TimesheetController;
use App\Http\Controllers\Admin\Logistics\ApprovalRuleController;
use App\Http\Controllers\Admin\Logistics\AssetController;
use App\Http\Controllers\Admin\Logistics\LogisticsExportController;
use App\Http\Controllers\Admin\Logistics\LogisticsStatisticsController;
use App\Http\Controllers\Admin\Logistics\PurchaseRequestController;
use App\Http\Controllers\Admin\Logistics\SettingsController;
use App\Http\Controllers\Admin\Logistics\WarehouseController;
use App\Http\Controllers\Admin\Logistics\WarehouseItemController;
use App\Http\Controllers\Admin\MediaPlanController;
use App\Http\Controllers\Admin\MonthlyReports\MonthlyReportController;
use App\Http\Controllers\Admin\MonthlyReports\MonthlyReportTemplateController;
use App\Http\Controllers\Admin\MovementPlanController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\Physiotherapy\PhysioFollowupController;
use App\Http\Controllers\Admin\Physiotherapy\PhysioPatientController;
use App\Http\Controllers\Admin\Physiotherapy\PhysioRoomController;
use App\Http\Controllers\Admin\Physiotherapy\PhysioSessionController;
use App\Http\Controllers\Admin\Physiotherapy\PhysioStatisticsController;
use App\Http\Controllers\Admin\Physiotherapy\PhysioTransferController;
use App\Http\Controllers\Admin\PortalController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProjectActivityController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ProjectDocs\AnnexDocumentController;
use App\Http\Controllers\Admin\ProjectDocs\AnnexTemplateController;
use App\Http\Controllers\Admin\ProjectDocs\UploadedDocumentController;
use App\Http\Controllers\Admin\ProjectHubController;
use App\Http\Controllers\Admin\ProjectManagerController;
use App\Http\Controllers\Admin\ProjectOfficerController;
use App\Http\Controllers\Admin\ProjectPathController;
use App\Http\Controllers\Admin\ProjectStructureController;
use App\Http\Controllers\Admin\ProjectsManagerController;
use App\Http\Controllers\Admin\ProjectTaskController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RowadunaController;
use App\Http\Controllers\Admin\Student\AcademicLevelController;
use App\Http\Controllers\Admin\Student\AttendanceController;
use App\Http\Controllers\Admin\Student\CertificateController;
use App\Http\Controllers\Admin\Student\CertificateSignatorySetController;
use App\Http\Controllers\Admin\Student\CertificateSignerController;
use App\Http\Controllers\Admin\Student\CourseController;
use App\Http\Controllers\Admin\Student\PeriodController;
use App\Http\Controllers\Admin\Student\StudentController;
use App\Http\Controllers\Admin\Student\StudentExportController;
use App\Http\Controllers\Admin\Student\StudentGradeController;
use App\Http\Controllers\Admin\Student\StudentStatisticsController;
use App\Http\Controllers\Admin\Student\TrainingPlanController;
use App\Http\Controllers\Admin\Tech\TechController;
use App\Http\Controllers\Admin\Tech\TechEquipmentController;
use App\Http\Controllers\Admin\Tech\TechIssueController;
use App\Http\Controllers\Admin\Tech\TechStatisticsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkspaceController;
use App\Http\Controllers\Auth\ActivationController;
use App\Http\Controllers\Auth\ActivationResendController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($landing = $user->landingRoute()) {
            return redirect($landing);
        }

        return redirect()->route('admin.portal');
    }

    // الصفحة الرئيسية = تسجيل دخول فقط
    return redirect()->route('login');
})->name('home');

// Accessible to all authenticated users (profile & password change)
// خاصة بالمستخدمين النشطين وغير النشطين - لا تتطلب التحقق من البريد
Route::middleware('auth')->group(function () {

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('profile', [ProfileController::class, 'index'])->name('profile');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'password'])->name('profile.password');
        Route::get('password/change', [ProfileController::class, 'forceChange'])->name('password.change');
        Route::put('password/change', [ProfileController::class, 'forceUpdate'])->name('password.update');
    });

    // تفعيل الحساب من رابط البريد الإلكتروني
    Route::get('activate/{user}', ActivationController::class)
        ->middleware('signed')
        ->name('activation.verify');

    // إعادة إرسال بريد التفعيل للمستخدم غير النشط
    Route::post('activation/resend', ActivationResendController::class)
        ->name('activation.resend');

});

Route::middleware(['auth', 'verified', 'active', 'password_changed'])->group(function () {

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::get('/dashboard', [WorkspaceController::class, 'index'])->name('dashboard');

        Route::get('beneficiary/dashboard', [BeneficiaryController::class, 'dashboard'])->name('beneficiary.dashboard');
        Route::get('project-manager', [ProjectManagerController::class, 'dashboard'])->name('project-manager.dashboard');
        Route::get('projects-manager', [ProjectsManagerController::class, 'dashboard'])->name('projects-manager.dashboard');
        Route::get('project-officer', [ProjectOfficerController::class, 'dashboard'])->name('project-officer.dashboard');
        Route::resource('centers', CenterController::class)->except(['show']);
        Route::prefix('projects')->name('projects.')->group(function () {
            Route::get('tasks', [ProjectTaskController::class, 'index'])->name('tasks.index');
            Route::get('tasks/create', [ProjectTaskController::class, 'create'])->name('tasks.create');
            Route::post('tasks', [ProjectTaskController::class, 'store'])->name('tasks.store');
            Route::get('tasks/{task}', [ProjectTaskController::class, 'show'])->name('tasks.show');
            Route::get('tasks/{task}/edit', [ProjectTaskController::class, 'edit'])->name('tasks.edit');
            Route::put('tasks/{task}', [ProjectTaskController::class, 'update'])->name('tasks.update');
            Route::delete('tasks/{task}', [ProjectTaskController::class, 'destroy'])->name('tasks.destroy');
            Route::post('tasks/{task}/update-status', [ProjectTaskController::class, 'updateStatus'])->name('tasks.update-status');
            Route::get('calendar', [ProjectTaskController::class, 'calendar'])->name('calendar');
            Route::get('statistics', [ProjectTaskController::class, 'statistics'])->name('statistics');
        });
        Route::prefix('media-plans')->name('media-plans.')->group(function () {
            Route::get('/', [MediaPlanController::class, 'index'])->name('index');
            Route::get('calendar', [MediaPlanController::class, 'calendar'])->name('calendar');
            Route::get('calendar/feed', [MediaPlanController::class, 'calendarFeed'])->name('calendar.feed');
            Route::get('planner', [MediaPlanController::class, 'planner'])->name('planner');
            Route::post('planner/events', [MediaPlanController::class, 'plannerAddEvent'])->name('planner.events.store');
            Route::patch('planner/events/{event}/move', [MediaPlanController::class, 'plannerMoveEvent'])->name('planner.events.move');
            Route::post('planner/{plan}/submit', [MediaPlanController::class, 'plannerSubmit'])->name('planner.submit');
            Route::get('create', [MediaPlanController::class, 'create'])->name('create');
            Route::post('/', [MediaPlanController::class, 'store'])->name('store');
            Route::post('{plan}/clone', [MediaPlanController::class, 'clonePlan'])->name('clone');
            Route::get('help', [MediaPlanController::class, 'help'])->name('help');
            Route::get('{plan}/print', [MediaPlanController::class, 'printForm'])->name('print');
            Route::get('{plan}/export', [MediaPlanController::class, 'exportExcel'])->name('export');
            Route::get('{plan}', [MediaPlanController::class, 'show'])->name('show');
            Route::get('{plan}/edit', [MediaPlanController::class, 'edit'])->name('edit');
            Route::put('{plan}', [MediaPlanController::class, 'update'])->name('update');
            Route::delete('{plan}', [MediaPlanController::class, 'destroy'])->name('destroy');
            Route::post('{plan}/events', [MediaPlanController::class, 'storeEvent'])->name('events.store');
            Route::delete('events/{event}', [MediaPlanController::class, 'destroyEvent'])->name('events.destroy');
            Route::post('events/{event}/comment', [MediaPlanController::class, 'addComment'])->name('events.comment');
            Route::post('events/{event}/assign', [MediaPlanController::class, 'assignEvent'])->name('events.assign');
            Route::post('events/{event}/reporter-decide', [MediaPlanController::class, 'reporterDecide'])->name('events.reporter-decide');
            Route::post('events/{event}/publisher-preview', [MediaPlanController::class, 'publisherPreview'])->name('events.publisher-preview');
            Route::post('events/{event}/reviewer-decide', [MediaPlanController::class, 'reviewerDecide'])->name('events.reviewer-decide');
            Route::post('events/{event}/publish-final', [MediaPlanController::class, 'publishFinal'])->name('events.publish-final');
            Route::post('events/{event}/reschedule', [MediaPlanController::class, 'rescheduleEvent'])->name('events.reschedule');
            Route::post('{plan}/direct-manager-decide', [MediaPlanController::class, 'directManagerDecide'])->name('direct-manager-decide');
            Route::post('{plan}/pm2-decide', [MediaPlanController::class, 'pm2Decide'])->name('pm2-decide');
            Route::post('{plan}/reopen', [MediaPlanController::class, 'reopenSimple'])->name('reopen');
            Route::post('{plan}/finalize', [MediaPlanController::class, 'finalize'])->name('finalize');
            Route::post('{plan}/refer', [MediaPlanController::class, 'refer'])->name('refer');
        });
        Route::prefix('ad-design-requests')->name('ad-design-requests.')->group(function () {
            Route::get('/', [AdDesignRequestController::class, 'index'])->name('index');
            Route::get('create', [AdDesignRequestController::class, 'create'])->name('create');
            Route::post('/', [AdDesignRequestController::class, 'store'])->name('store');
            Route::get('help', [AdDesignRequestController::class, 'help'])->name('help');
            Route::get('{ad}', [AdDesignRequestController::class, 'show'])->name('show');
            Route::get('{ad}/edit', [AdDesignRequestController::class, 'edit'])->name('edit');
            Route::put('{ad}', [AdDesignRequestController::class, 'update'])->name('update');
            Route::delete('{ad}', [AdDesignRequestController::class, 'destroy'])->name('destroy');
            Route::post('{ad}/pm2-decide', [AdDesignRequestController::class, 'pm2Decide'])->name('pm2-decide');
            Route::post('{ad}/rowaduna-decide', [AdDesignRequestController::class, 'rowadunaDecide'])->name('rowaduna-decide');
            Route::post('{ad}/designer-submit', [AdDesignRequestController::class, 'designerSubmit'])->name('designer-submit');
            Route::post('{ad}/requester-decide', [AdDesignRequestController::class, 'requesterDecide'])->name('requester-decide');
            Route::post('{ad}/publish-final', [AdDesignRequestController::class, 'publishFinal'])->name('publish-final');
            Route::post('{ad}/refer', [AdDesignRequestController::class, 'refer'])->name('refer');
        });
        Route::get('rowaduna', [RowadunaController::class, 'dashboard'])->name('rowaduna.dashboard');
        Route::prefix('movement-plans')->name('movement-plans.')->group(function () {
            Route::get('/', [MovementPlanController::class, 'index'])->name('index');
            Route::get('create', [MovementPlanController::class, 'create'])->name('create');
            Route::post('/', [MovementPlanController::class, 'store'])->name('store');
            Route::get('help', [MovementPlanController::class, 'help'])->name('help');
            Route::get('export', [MovementPlanController::class, 'exportExcel'])->name('export');
            Route::get('print', [MovementPlanController::class, 'exportPdf'])->name('print');
            Route::get('{movement_plan}/print', [MovementPlanController::class, 'printOne'])->name('print-one');
            Route::get('{movement_plan}/export', [MovementPlanController::class, 'exportExcelOne'])->name('export-one');
            Route::get('{movement_plan}/edit', [MovementPlanController::class, 'edit'])->name('edit');
            Route::put('{movement_plan}', [MovementPlanController::class, 'update'])->name('update');
            Route::get('{movement_plan}', [MovementPlanController::class, 'show'])->name('show');
            Route::post('{movement_plan}/approve', [MovementPlanController::class, 'approve'])->name('approve');
            Route::post('{movement_plan}/reject', [MovementPlanController::class, 'reject'])->name('reject');
            Route::post('{movement_plan}/accept', [MovementPlanController::class, 'accept'])->name('accept');
            Route::post('{movement_plan}/assign', [MovementPlanController::class, 'assign'])->name('assign');
            Route::post('{movement_plan}/complete', [MovementPlanController::class, 'complete'])->name('complete');
            Route::post('{movement_plan}/refer', [MovementPlanController::class, 'refer'])->name('refer');
            Route::delete('{movement_plan}', [MovementPlanController::class, 'destroy'])->name('destroy');
        });
        Route::resource('projects', ProjectController::class)->except(['show']);

        // صفحة المشروع المخصصة (Hub)
        Route::get('projects/{project}/overview', [ProjectHubController::class, 'show'])->name('projects.overview');
        Route::get('project-structures', [ProjectStructureController::class, 'index'])->name('projects.structures.index');
        Route::prefix('projects/{project}/structure')->name('projects.structure.')->group(function () {
            Route::get('/', [ProjectStructureController::class, 'show'])->name('show');
            Route::get('edit', [ProjectStructureController::class, 'edit'])->name('edit');
            Route::post('import', [ProjectStructureController::class, 'import'])->name('import');
            Route::post('blank', [ProjectStructureController::class, 'createBlank'])->name('blank');
            Route::post('canvas', [ProjectStructureController::class, 'createCanvas'])->name('canvas.create');
            Route::get('versions/{version}/canvas', [ProjectStructureController::class, 'canvasEditor'])->name('canvas.edit');
            Route::put('versions/{version}/canvas', [ProjectStructureController::class, 'updateCanvas'])->name('canvas.update');
            Route::post('versions/{version}/nodes', [ProjectStructureController::class, 'saveNode'])->name('nodes.save');
            Route::put('versions/{version}/layout', [ProjectStructureController::class, 'updateLayout'])->name('layout.update');
            Route::delete('versions/{version}/nodes/{node}', [ProjectStructureController::class, 'destroyNode'])->name('nodes.destroy');
            Route::delete('versions/{version}', [ProjectStructureController::class, 'destroyVersion'])->name('versions.destroy');
            Route::delete('/', [ProjectStructureController::class, 'destroy'])->name('destroy');
            Route::put('versions/{version}/centers', [ProjectStructureController::class, 'updateCenters'])->name('centers.update');
            Route::post('versions/{version}/publish', [ProjectStructureController::class, 'publish'])->name('publish');
            Route::post('versions/{version}/clone', [ProjectStructureController::class, 'cloneVersion'])->name('clone');
            Route::get('versions/{version}/export', [ProjectStructureController::class, 'export'])->name('export');
            Route::get('versions/{version}/print', [ProjectStructureController::class, 'print'])->name('print');
        });

        // المسارات
        Route::prefix('paths')->name('paths.')->group(function () {
            Route::get('tree', [ProjectPathController::class, 'tree'])->name('tree');
            Route::get('export/excel', [ProjectPathController::class, 'exportExcel'])->name('export.excel');
            Route::get('export/pdf', [ProjectPathController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/', [ProjectPathController::class, 'index'])->name('index');
            Route::get('create', [ProjectPathController::class, 'create'])->name('create');
            Route::post('/', [ProjectPathController::class, 'store'])->name('store');
            Route::get('{path}/edit', [ProjectPathController::class, 'edit'])->name('edit');
            Route::put('{path}', [ProjectPathController::class, 'update'])->name('update');
            Route::delete('{path}', [ProjectPathController::class, 'destroy'])->name('destroy');
        });

        // بطاقات الفعاليات
        Route::prefix('event-cards')->name('event-cards.')->group(function () {
            Route::get('/', [EventCardController::class, 'index'])->name('index');
            Route::get('create', [EventCardController::class, 'create'])->name('create');
            Route::post('/', [EventCardController::class, 'store'])->name('store');
            Route::get('{eventCard}', [EventCardController::class, 'show'])->name('show');
            Route::get('{eventCard}/edit', [EventCardController::class, 'edit'])->name('edit');
            Route::put('{eventCard}', [EventCardController::class, 'update'])->name('update');
            Route::delete('{eventCard}', [EventCardController::class, 'destroy'])->name('destroy');
            Route::post('{eventCard}/approve', [EventCardController::class, 'approve'])->name('approve');
            Route::post('{eventCard}/reject', [EventCardController::class, 'reject'])->name('reject');
            Route::post('{eventCard}/finalize', [EventCardController::class, 'finalize'])->name('finalize');
            Route::post('{eventCard}/refer', [EventCardController::class, 'refer'])->name('refer');
        });

        // البوابة: الصفحة الرئيسية بعد تسجيل الدخول + المعرفات + تقويم الفعاليات
        Route::get('portal', [PortalController::class, 'portal'])->name('portal');
        Route::get('identities', [PortalController::class, 'identities'])->name('identities');
        Route::get('events-calendar', [PortalController::class, 'calendar'])->name('events-calendar');
        Route::prefix('documents-archive')->name('documents-archive.')->group(function () {
            // صفحة الأرشيف المستقلة أُلغيت — تحويل إلى صفحة الوثائق الموحّدة مع الحفاظ على الفلاتر
            Route::get('/', function (Request $request) {
                return redirect()->route('admin.project-docs.documents.index', array_filter([
                    'type' => 'archive',
                    'category' => $request->query('category'),
                    'q' => $request->query('q'),
                    'year' => $request->query('year'),
                    'project_id' => $request->query('project_id'),
                    'center_id' => $request->query('center_id'),
                ]));
            })->name('index');
            Route::get('create', [UploadedDocumentController::class, 'create'])->name('create');
            Route::post('/', [UploadedDocumentController::class, 'store'])->name('store');
            Route::get('{document}', [UploadedDocumentController::class, 'show'])->name('show');
            Route::get('{document}/edit', [UploadedDocumentController::class, 'edit'])->name('edit');
            Route::put('{document}', [UploadedDocumentController::class, 'update'])->name('update');
            Route::delete('{document}', [UploadedDocumentController::class, 'destroy'])->name('destroy');
            Route::get('{document}/download', [UploadedDocumentController::class, 'download'])->name('download');
            Route::post('{document}/convert', [UploadedDocumentController::class, 'convert'])->name('convert');
        });
        Route::prefix('project-docs')->name('project-docs.')->group(function () {
            Route::resource('templates', AnnexTemplateController::class)->except(['show']);
            Route::get('documents', [AnnexDocumentController::class, 'index'])->name('documents.index');
            Route::get('documents/create', [AnnexDocumentController::class, 'create'])->name('documents.create');
            Route::post('documents', [AnnexDocumentController::class, 'store'])->name('documents.store');
            Route::get('documents/help', [AnnexDocumentController::class, 'help'])->name('documents.help');
            Route::get('documents/{document}', [AnnexDocumentController::class, 'show'])->name('documents.show');
            Route::get('documents/{document}/edit', [AnnexDocumentController::class, 'edit'])->name('documents.edit');
            Route::put('documents/{document}', [AnnexDocumentController::class, 'update'])->name('documents.update');
            Route::post('documents/{document}/submit', [AnnexDocumentController::class, 'submit'])->name('documents.submit');
            Route::post('documents/{document}/reopen', [AnnexDocumentController::class, 'reopen'])->name('documents.reopen');
            Route::post('documents/{document}/reopen-approved', [AnnexDocumentController::class, 'reopenApproved'])->name('documents.reopen-approved');
            Route::post('documents/{document}/signoff', [AnnexDocumentController::class, 'signoff'])->name('documents.signoff');
            Route::post('documents/{document}/reassign', [AnnexDocumentController::class, 'reassign'])->name('documents.reassign');
            Route::post('documents/{document}/duplicate', [AnnexDocumentController::class, 'duplicate'])->name('documents.duplicate');
            Route::get('documents/{document}/print', [AnnexDocumentController::class, 'printDocument'])->name('documents.print');
            Route::get('documents/{document}/file', [AnnexDocumentController::class, 'file'])->name('documents.file');
            Route::delete('documents/{document}', [AnnexDocumentController::class, 'destroy'])->name('documents.destroy');
        });
        Route::prefix('monthly-reports')->name('monthly-reports.')->group(function () {
            Route::resource('templates', MonthlyReportTemplateController::class)->except(['show']);
            Route::get('/', [MonthlyReportController::class, 'index'])->name('index');
            Route::get('create', [MonthlyReportController::class, 'create'])->name('create');
            Route::post('/', [MonthlyReportController::class, 'store'])->name('store');
            Route::get('{report}', [MonthlyReportController::class, 'show'])->name('show');
            Route::get('{report}/edit', [MonthlyReportController::class, 'edit'])->name('edit');
            Route::put('{report}', [MonthlyReportController::class, 'update'])->name('update');
            Route::post('{report}/submit', [MonthlyReportController::class, 'submit'])->name('submit');
            Route::post('{report}/reopen', [MonthlyReportController::class, 'reopen'])->name('reopen');
            Route::post('{report}/reopen-approved', [MonthlyReportController::class, 'reopenApproved'])->name('reopen-approved');
            Route::post('{report}/signoff', [MonthlyReportController::class, 'signoff'])->name('signoff');
            Route::post('{report}/reassign', [MonthlyReportController::class, 'reassign'])->name('reassign');
            Route::post('{report}/duplicate', [MonthlyReportController::class, 'duplicate'])->name('duplicate');
            Route::get('{report}/print', [MonthlyReportController::class, 'printDocument'])->name('print');
            Route::delete('{report}', [MonthlyReportController::class, 'destroy'])->name('destroy');
        });
        Route::resource('project-activities', ProjectActivityController::class)->except(['show'])->parameters(['project-activities' => 'activity']);
        Route::prefix('physiotherapy')->name('physiotherapy.')->group(function () {
            Route::resource('rooms', PhysioRoomController::class)->except(['show']);
            Route::resource('patients', PhysioPatientController::class);
            Route::post('sessions', [PhysioSessionController::class, 'store'])->name('sessions.store');
            Route::put('sessions/{session}', [PhysioSessionController::class, 'update'])->name('sessions.update');
            Route::delete('sessions/{session}', [PhysioSessionController::class, 'destroy'])->name('sessions.destroy');
            Route::get('followups', [PhysioFollowupController::class, 'index'])->name('followups.index');
            Route::get('transfers', [PhysioTransferController::class, 'index'])->name('transfers.index');
            Route::get('statistics', [PhysioStatisticsController::class, 'index'])->name('statistics.index');
        });
        Route::resource('departments', DepartmentController::class)->except(['show']);
        Route::resource('groups', GroupController::class)->except(['show']);
        Route::resource('cohorts', CohortController::class)->except(['show']);
        Route::resource('permissions', PermissionController::class)->except(['show']);

        // الأدوار والنطاقات (الترتيبة v2) — تعريف الأدوار وإسنادها بالنطاق (مركز/مشروع/فوج)
        Route::prefix('roles')->name('roles.')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::get('create', [RoleController::class, 'create'])->name('create');
            Route::post('/', [RoleController::class, 'store'])->name('store');
            Route::get('assign', [RoleController::class, 'assign'])->name('assign');
            Route::post('assign', [RoleController::class, 'storeAssignment'])->name('assign.store');
            Route::delete('{role}', [RoleController::class, 'destroy'])->name('destroy');
            Route::get('{role}/edit', [RoleController::class, 'edit'])->name('edit');
            Route::put('{role}', [RoleController::class, 'update'])->name('update');
            Route::get('{group}/{user}/edit', [RoleController::class, 'editAssignment'])->name('assignment.edit');
            Route::put('{group}/{user}', [RoleController::class, 'updateAssignment'])->name('assignment.update');
            Route::delete('{group}/{user}', [RoleController::class, 'destroyAssignment'])->name('assignment.destroy');
        });

        // Audit Log
        Route::get('audit-logs', [AuditController::class, 'index'])->name('audit-logs.index');
        Route::get('audit-logs/history', [AuditController::class, 'history'])->name('audit-logs.history');

        Route::get('users/export', [UserController::class, 'export'])->name('users.export');
        Route::post('users/import', [UserController::class, 'import'])->name('users.import');
        Route::resource('users', UserController::class)->except(['show']);
        Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

        // Literal routes before wildcard {student}
        Route::get('students/attendance', [AttendanceController::class, 'index'])->name('students.attendance');
        Route::post('students/attendance', [AttendanceController::class, 'store'])->name('students.attendance.store');
        Route::get('students/courses/help', [CourseController::class, 'help'])->name('students.courses.help');
        Route::resource('students/courses', CourseController::class)->except(['show'])->names(['index' => 'students.courses.index', 'create' => 'students.courses.create', 'store' => 'students.courses.store', 'edit' => 'students.courses.edit', 'update' => 'students.courses.update', 'destroy' => 'students.courses.destroy']);
        Route::get('students/enrollments/{enrollment}/grades', [StudentGradeController::class, 'edit'])->name('students.enrollments.grades.edit');
        Route::put('students/enrollments/{enrollment}/grades', [StudentGradeController::class, 'update'])->name('students.enrollments.grades.update');
        Route::resource('students/periods', PeriodController::class)->except(['show'])->names(['index' => 'students.periods.index', 'create' => 'students.periods.create', 'store' => 'students.periods.store', 'edit' => 'students.periods.edit', 'update' => 'students.periods.update', 'destroy' => 'students.periods.destroy']);
        Route::get('students/levels', [AcademicLevelController::class, 'index'])->name('students.levels.index');
        Route::get('students/levels/create', [AcademicLevelController::class, 'create'])->name('students.levels.create');
        Route::post('students/levels', [AcademicLevelController::class, 'store'])->name('students.levels.store');
        Route::get('students/levels/{level}/edit', [AcademicLevelController::class, 'edit'])->name('students.levels.edit');
        Route::put('students/levels/{level}', [AcademicLevelController::class, 'update'])->name('students.levels.update');
        Route::get('students/levels/{level}', [AcademicLevelController::class, 'show'])->name('students.levels.show');
        Route::get('students/training-plans', [TrainingPlanController::class, 'index'])->name('students.training-plans.index');
        Route::get('students/training-plans/create', [TrainingPlanController::class, 'create'])->name('students.training-plans.create');
        Route::post('students/training-plans', [TrainingPlanController::class, 'store'])->name('students.training-plans.store');
        Route::get('students/training-plans/{plan}/edit', [TrainingPlanController::class, 'edit'])->name('students.training-plans.edit');
        Route::put('students/training-plans/{plan}', [TrainingPlanController::class, 'update'])->name('students.training-plans.update');
        Route::get('students/training-plans/{plan}', [TrainingPlanController::class, 'show'])->name('students.training-plans.show');
        // Student resource (with wildcard {student})
        Route::get('students/statistics', [StudentStatisticsController::class, 'index'])->name('students.statistics');
        // Certificates
        Route::get('students/certificates', [CertificateController::class, 'index'])->name('students.certificates.index');
        Route::get('students/certificates/designs', [CertificateController::class, 'designs'])->name('students.certificates.designs');
        Route::get('students/certificates/designs/create', [CertificateController::class, 'createDesign'])->name('students.certificates.designer.create');
        Route::post('students/certificates/designs', [CertificateController::class, 'storeDesign'])->name('students.certificates.designs.store');
        Route::get('students/certificates/designs/{id}/edit', [CertificateController::class, 'editDesign'])->name('students.certificates.designer.edit');
        Route::put('students/certificates/designs/{id}', [CertificateController::class, 'updateDesign'])->name('students.certificates.designs.update');
        Route::post('students/certificates/designs/{id}/duplicate', [CertificateController::class, 'duplicateDesign'])->name('students.certificates.designs.duplicate');
        Route::delete('students/certificates/designs/{id}', [CertificateController::class, 'destroyDesign'])->name('students.certificates.designs.destroy');
        Route::get('students/certificates/issue', [CertificateController::class, 'issue'])->name('students.certificates.issue');
        Route::post('students/certificates/generate', [CertificateController::class, 'generateCertificates'])->name('students.certificates.generate');
        Route::post('students/certificates/confirm', [CertificateController::class, 'confirmCertificates'])->name('students.certificates.confirm');
        Route::post('students/certificates/settings', [CertificateController::class, 'updateSettings'])->name('students.certificates.settings.update');
        Route::get('students/certificates/{id}/preview', [CertificateController::class, 'preview'])->name('students.certificates.preview');
        Route::post('students/certificates/{id}/cancel', [CertificateController::class, 'cancel'])->name('students.certificates.cancel');
        Route::get('students/certificates/print-batch', [CertificateController::class, 'printBatch'])->name('students.certificates.print-batch');
        // Certificate signers & signatory sets (temporary standalone data until HR tables are active)
        Route::resource('students/certificates/signers', CertificateSignerController::class)->except(['show'])->parameters(['signers' => 'signer'])->names(['index' => 'students.certificates.signers.index', 'create' => 'students.certificates.signers.create', 'store' => 'students.certificates.signers.store', 'edit' => 'students.certificates.signers.edit', 'update' => 'students.certificates.signers.update', 'destroy' => 'students.certificates.signers.destroy']);
        Route::resource('students/certificates/signatory-sets', CertificateSignatorySetController::class)->except(['show'])->parameters(['signatory-sets' => 'set'])->names(['index' => 'students.certificates.signatory-sets.index', 'create' => 'students.certificates.signatory-sets.create', 'store' => 'students.certificates.signatory-sets.store', 'edit' => 'students.certificates.signatory-sets.edit', 'update' => 'students.certificates.signatory-sets.update', 'destroy' => 'students.certificates.signatory-sets.destroy']);
        Route::post('students/check-identity', [StudentController::class, 'checkIdentity'])->name('students.check-identity');
        Route::post('students/{student}/add-to-projects', [StudentController::class, 'addToProjects'])->name('students.add-to-projects');
        Route::resource('students', StudentController::class);
        Route::post('students/{student}/create-user', [StudentController::class, 'createUser'])->name('students.create-user');
        Route::post('students/export', [StudentExportController::class, 'export'])->name('students.export');
        Route::post('students/export-full', [StudentExportController::class, 'exportFull'])->name('students.export-full');
        Route::post('students/import', [StudentExportController::class, 'import'])->name('students.import');
        Route::post('students/import-full', [StudentExportController::class, 'importFull'])->name('students.import-full');

        Route::prefix('hr')->name('hr.')->group(function () {
            // ثابت قبل المورد حتى لا يلتقطه employees/{employee} (كان يعطي 404)
            Route::get('employees/statistics', [EmployeeStatisticsController::class, 'index'])->name('employees.statistics');
            Route::resource('employees', EmployeeController::class);
            Route::resource('job-positions', JobPositionController::class)->except(['show']);
            Route::post('employees/export', [ExportController::class, 'employees'])->name('employees.export');
            Route::post('employees/export-full', [ExportController::class, 'employeesFullExport'])->name('employees.export-full');
            Route::post('employees/import', [ExportController::class, 'importEmployees'])->name('employees.import');
            Route::post('employees/import-full', [ExportController::class, 'importEmployeesFull'])->name('employees.import-full');

            Route::resource('leave-requests', LeaveRequestController::class)->only(['index', 'create', 'store', 'destroy']);
            Route::prefix('leave-approvals')->name('leave-approvals.')->group(function () {
                Route::get('/', [LeaveApprovalController::class, 'index'])->name('index');
                Route::post('{leaveRequest}/approve', [LeaveApprovalController::class, 'approve'])->name('approve');
                Route::post('{leaveRequest}/reject', [LeaveApprovalController::class, 'reject'])->name('reject');
            });
            Route::resource('leave-policies', LeavePolicyController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::get('attendances', [HrAttendanceController::class, 'index'])->name('attendances.index');
            Route::post('attendances', [HrAttendanceController::class, 'store'])->name('attendances.store');
            Route::post('attendances/{employeeId}', [HrAttendanceController::class, 'update'])->name('attendances.update');
            Route::get('timesheets', [TimesheetController::class, 'index'])->name('timesheets.index');
            Route::get('timesheets/print', [TimesheetController::class, 'print'])->name('timesheets.print');
        });

        Route::prefix('tech')->name('tech.')->group(function () {
            Route::resource('issues', TechIssueController::class);
            Route::post('issues/{issue}/respond', [TechIssueController::class, 'respond'])->name('issues.respond');
            Route::resource('equipment', TechEquipmentController::class);
            Route::get('statistics', [TechStatisticsController::class, 'index'])->name('statistics');
            Route::get('emails', [TechController::class, 'emails'])->name('emails');
        });

        // Logistics
        Route::prefix('logistics')->name('logistics.')->group(function () {
            Route::get('statistics', [LogisticsStatisticsController::class, 'index'])->name('statistics');
            Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
            Route::post('settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::resource('approval-rules', ApprovalRuleController::class)->except(['show']);
            Route::get('purchase-requests/help', [PurchaseRequestController::class, 'help'])->name('purchase-requests.help');
            Route::resource('purchase-requests', PurchaseRequestController::class)->only(['index', 'create', 'store', 'edit', 'update', 'show', 'destroy']);
            Route::post('purchase-requests/{purchaseRequest}/approve', [PurchaseRequestController::class, 'approve'])->name('purchase-requests.approve');
            Route::post('purchase-requests/{purchaseRequest}/reject', [PurchaseRequestController::class, 'reject'])->name('purchase-requests.reject');
            Route::post('purchase-requests/{purchaseRequest}/refer', [PurchaseRequestController::class, 'refer'])->name('purchase-requests.refer');
            Route::post('purchase-requests/{purchaseRequest}/execute-items', [PurchaseRequestController::class, 'executeItems'])->name('purchase-requests.execute-items');
            Route::get('purchase-requests/{purchaseRequest}/print', [PurchaseRequestController::class, 'printForm'])->name('purchase-requests.print');
            Route::get('purchase-requests/{purchaseRequest}/export', [PurchaseRequestController::class, 'exportExcel'])->name('purchase-requests.export');

            // محاضر التسليم (GRN) — تُنشأ من طلب شراء مُنفَّذ
            Route::get('purchase-requests/{purchaseRequest}/handover/create', [HandoverNoteController::class, 'create'])->name('handover-notes.create');
            Route::post('purchase-requests/{purchaseRequest}/handover', [HandoverNoteController::class, 'store'])->name('handover-notes.store');
            Route::prefix('handover-notes')->name('handover-notes.')->group(function () {
                Route::get('{handoverNote}', [HandoverNoteController::class, 'show'])->name('show');
                Route::get('{handoverNote}/print', [HandoverNoteController::class, 'print'])->name('print');
                Route::get('{handoverNote}/export', [HandoverNoteController::class, 'export'])->name('export');
                Route::delete('{handoverNote}', [HandoverNoteController::class, 'destroy'])->name('destroy');
            });
            Route::resource('warehouses', WarehouseController::class)->except(['show']);
            Route::get('warehouses/{warehouse}/items', [WarehouseItemController::class, 'index'])->name('warehouses.items.index');
            Route::get('warehouses/{warehouse}/items/create', [WarehouseItemController::class, 'create'])->name('warehouses.items.create');
            Route::post('warehouses/{warehouse}/items', [WarehouseItemController::class, 'store'])->name('warehouses.items.store');
            Route::get('warehouses/{warehouse}/items/{item}/edit', [WarehouseItemController::class, 'edit'])->name('warehouses.items.edit');
            Route::put('warehouses/{warehouse}/items/{item}', [WarehouseItemController::class, 'update'])->name('warehouses.items.update');
            Route::post('warehouses/{warehouse}/items/{item}/delete', [WarehouseItemController::class, 'destroy'])->name('warehouses.items.destroy');
            Route::get('warehouses/{warehouse}/deleted-items', [WarehouseItemController::class, 'deleted'])->name('warehouses.items.deleted');
            Route::resource('assets', AssetController::class);

            // Export/Import
            Route::get('export/purchase-requests', [LogisticsExportController::class, 'exportPurchaseRequests'])->name('export.purchase-requests');
            Route::post('import/purchase-requests', [LogisticsExportController::class, 'importPurchaseRequests'])->name('import.purchase-requests');
            Route::get('export/warehouses', [LogisticsExportController::class, 'exportWarehouses'])->name('export.warehouses');
            Route::post('import/warehouses', [LogisticsExportController::class, 'importWarehouses'])->name('import.warehouses');
            Route::get('export/assets', [LogisticsExportController::class, 'exportAssets'])->name('export.assets');
            Route::post('import/assets', [LogisticsExportController::class, 'importAssets'])->name('import.assets');
        });
    });

});

// Public certificate verification
Route::get('verify-certificate/{hash}', [CertificateController::class, 'verifyCertificate']);
Route::get('certificate/{hash}', [CertificateController::class, 'publicPreview'])->name('certificate.public-preview');

require __DIR__.'/auth.php';
