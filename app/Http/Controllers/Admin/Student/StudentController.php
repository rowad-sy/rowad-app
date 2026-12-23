<?php

namespace App\Http\Controllers\Admin\Student;

use App\Http\Controllers\Controller;
use App\Helpers\PermissionHelper;
use App\Models\Admin\Center;
use App\Models\Admin\Project;
use App\Models\Admin\Student\Course;
use App\Models\Admin\Student\Student;
use App\Models\User;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:App\Models\Admin\Student\Student,view')->only(['index']);
        $this->middleware('permission:App\Models\Admin\Student\Student,create')->only(['create', 'store', 'createUser', 'addToProjects']);
        $this->middleware('permission:App\Models\Admin\Student\Student,view')->only(['checkIdentity']);
        $this->middleware('permission:App\Models\Admin\Student\Student,edit')->only(['edit', 'update']);
        $this->middleware('permission:App\Models\Admin\Student\Student,delete')->only(['destroy']);
    }

    /*
     * حماية السجل المحدد (إغلاق IDOR — W2): لا يكفي أن يملك المستخدم صلاحية
     * على موديل الطلاب — يجب أن يقع الطالب نفسه داخل نطاقه.
     */
    private function assertRecordAccess(string $action, Student $student): void
    {
        abort_unless(
            PermissionHelper::canAccessRecord(auth()->user(), Student::class, $action, $student),
            403,
            'ليس لديك صلاحية الوصول إلى هذا الطالب ضمن نطاقك'
        );
    }

    /*
     * التأكد أن قيم النطاق المرسلة في نموذج الإضافة تقع داخل نطاق الصلاحية.
     */
    private function assertSubmittedScope(array $data, string $action = 'can_create'): void
    {
        $scope = PermissionHelper::getEffectiveScope(auth()->user(), Student::class, $action);

        if ($scope['sees_all']) {
            return;
        }

        foreach (['center_id' => 'center_ids', 'project_id' => 'project_ids', 'cohort_id' => 'cohort_ids'] as $column => $key) {
            $value = $data[$column] ?? null;
            if ($value !== null && !empty($scope[$key]) && !in_array((int) $value, array_map('intval', $scope[$key]), true)) {
                abort(403, 'النطاق المرسل (مركز/مشروع/فوج) خارج نطاق صلاحياتك');
            }
        }

        foreach ($data['project_ids'] ?? [] as $projectId) {
            if (!empty($scope['project_ids']) && !in_array((int) $projectId, array_map('intval', $scope['project_ids']), true)) {
                abort(403, 'لا يمكنك ربط الطلاب بمشاريع خارج نطاقك');
            }
        }
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $gender = $request->input('gender');
        $courseId = $request->input('course_id');
        $perPage = (int) $request->input('per_page', 10);

        // Default scope from user's permission
        $scope = \App\Helpers\PermissionHelper::getEffectiveScope(auth()->user(), 'App\Models\Admin\Student\Student');
        $centerId = $request->filled('center_id') ? $request->input('center_id') : (count($scope['center_ids']) === 1 ? $scope['center_ids'][0] : '');
        $projectId = $request->filled('project_id') ? $request->input('project_id') : (count($scope['project_ids']) === 1 ? $scope['project_ids'][0] : '');
        $cohortId = $request->filled('cohort_id') ? $request->input('cohort_id') : (count($scope['cohort_ids']) === 1 ? $scope['cohort_ids'][0] : '');

        $students = Student::with(['center', 'projects', 'cohort'])
            ->when($search, function ($q, $search) {
                return $q->where(function ($q) use ($search) {
                    $q->where('first_name_ar', 'like', "%{$search}%")
                        ->orWhere('last_name_ar', 'like', "%{$search}%")
                        ->orWhere('student_code', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status && $status !== 'all', function ($q) use ($status) {
                return $q->where('status', $status);
            })
            ->when($gender && $gender !== 'all', function ($q) use ($gender) {
                return $q->where('gender', $gender);
            })
            ->when($courseId, function ($q) use ($courseId) {
                return $q->whereHas('enrollments', function ($q) use ($courseId) {
                    $q->where('course_id', $courseId);
                });
            })
            ->when($centerId, function ($q, $centerId) {
                return $q->where('center_id', $centerId);
            })
            ->when($projectId, function ($q, $projectId) {
                return $q->inProjects([(int) $projectId]);
            })
            ->when($cohortId, function ($q, $cohortId) {
                return $q->where('cohort_id', $cohortId);
            })
            // Force scope from permission (cannot be bypassed by manual filters)
            ->when(!$scope['sees_all'] && !empty($scope['center_ids']), function ($q) use ($scope) {
                $q->whereIn('center_id', $scope['center_ids']);
            })
            ->when(!$scope['sees_all'] && !empty($scope['project_ids']), function ($q) use ($scope) {
                $q->inProjects($scope['project_ids']);
            })
            ->when(!$scope['sees_all'] && !empty($scope['cohort_ids']), function ($q) use ($scope) {
                $q->whereIn('cohort_id', $scope['cohort_ids']);
            })
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->appends($request->only(['search', 'status', 'center_id', 'project_id', 'cohort_id', 'gender', 'course_id', 'per_page']));

        $centers = Center::when(!$scope['sees_all'] && !empty($scope['center_ids']), fn($q) => $q->whereIn('id', $scope['center_ids']))->orderBy('name')->get();
        $projects = Project::when(!$scope['sees_all'] && !empty($scope['project_ids']), fn($q) => $q->whereIn('id', $scope['project_ids']))->ordered()->get();
        $courses = Course::orderBy('name_ar')->get();
        $cohorts = \App\Models\Admin\Cohort::when(!$scope['sees_all'] && !empty($scope['cohort_ids']), fn($q) => $q->whereIn('id', $scope['cohort_ids']))->with('project')->orderBy('name')->get();

        return view('admin.students.index', compact('students', 'search', 'status', 'centerId', 'projectId', 'cohortId', 'gender', 'courseId', 'perPage', 'centers', 'projects', 'courses', 'cohorts'));
    }

    public function create(Request $request)
    {
        $scope = PermissionHelper::getEffectiveScope(auth()->user(), Student::class);

        $centers = Center::when(!$scope['sees_all'] && !empty($scope['center_ids']), fn($q) => $q->whereIn('id', $scope['center_ids']))->orderBy('name')->get();
        $projects = Project::when(!$scope['sees_all'] && !empty($scope['project_ids']), fn($q) => $q->whereIn('id', $scope['project_ids']))->ordered()->get();
        $users = User::orderBy('name')->get();
        $courses = \App\Models\Admin\Student\Course::with('project')->orderBy('name_ar')->get();
        $periods = \App\Models\Admin\Student\Period::orderBy('name_ar')->get();
        $instructorSigners = \App\Models\Admin\Student\CertificateSigner::role('instructor')->orderBy('name_ar')->get();
        $cohorts = \App\Models\Admin\Cohort::when(!$scope['sees_all'] && !empty($scope['cohort_ids']), fn($q) => $q->whereIn('id', $scope['cohort_ids']))->with('project')->orderBy('name')->get();

        // Default center/project from current user's employee record
        $userEmployee = \App\Models\Admin\Hr\Employee::where('user_id', auth()->id())->first();
        $defaultCenterId = $userEmployee?->center_id;
        $defaultProjectId = $userEmployee?->project_id;
        $defaultCohortId = $userEmployee?->cohort_id;

        // Pre-fill identity number from query (e.g. after identity check / create click)
        $identityNumber = $request->query('identity_number');

        return view('admin.students.form', compact('centers', 'projects', 'users', 'courses', 'periods', 'instructorSigners', 'cohorts', 'defaultCenterId', 'defaultProjectId', 'defaultCohortId', 'identityNumber'));
    }

    public function store(Request $request)
    {
        if ($request->filled('student_code')) {
            $trashedTwin = Student::onlyTrashed()->where('student_code', $request->input('student_code'))->first();
            if ($trashedTwin) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors([
                        'student_code' => 'هذا الكود يعود لطالبة/طالب محذوف سابقاً ('
                            . $trashedTwin->first_name_ar . ' ' . $trashedTwin->last_name_ar
                            . '). لا يمكن إنشاء سجل جديد بنفس الكود — استعِد السجل المحذوف أولاً أو احذفه نهائياً.',
                    ]);
            }
        }

        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'student_code' => 'required|string|max:20|unique:students,student_code',
            'identity_type' => 'nullable|string|max:50',
            'identity_number' => 'nullable|string|max:50',
            'first_name_ar' => 'required|string|max:100',
            'last_name_ar' => 'required|string|max:100',
            'first_name_en' => 'nullable|string|max:100',
            'last_name_en' => 'nullable|string|max:100',
            'father_name' => 'nullable|string|max:100',
            'father_name_en' => 'nullable|string|max:100',
            'mother_name' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'birth_place' => 'nullable|string|max:100',
            'gender' => 'required|in:male,female',
            'nationality' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'center_id' => 'nullable|exists:centers,id',
            'project_id' => 'nullable|exists:projects,id',
            'cohort_id' => 'nullable|exists:cohorts,id',
            'sync_project_ids' => 'nullable|in:1',
            'project_ids' => 'nullable|array',
            'project_ids.*' => 'exists:projects,id',
            'status' => 'required|in:active,inactive,graduated,suspended',
            'enrollment_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'enrollments' => 'nullable|array',
            'enrollments.*.course_id' => 'required|exists:courses,id',
            'enrollments.*.period_id' => 'required|exists:periods,id',
            'enrollments.*.enrollment_date' => 'nullable|date',
            'enrollments.*.status' => 'nullable|in:enrolled,completed,dropped',
            'enrollments.*.grade' => 'nullable|numeric|min:0|max:100',
            'enrollments.*.instructor_signer_id' => 'nullable|exists:certificate_signers,id',
        ]);

        $this->assertSubmittedScope($validated);

        $student = Student::create($validated);

        if ($request->has('sync_project_ids')) {
            $student->projects()->sync($request->project_ids ?? []);
        }

        if ($request->has('enrollments')) {
            foreach ($request->enrollments as $enrollment) {
                $student->enrollments()->create([
                    'course_id' => $enrollment['course_id'],
                    'period_id' => $enrollment['period_id'],
                    'enrollment_date' => $enrollment['enrollment_date'] ?? now(),
                    'status' => $enrollment['status'] ?? 'enrolled',
                    'grade' => $enrollment['grade'] ?? null,
                    'instructor_signer_id' => $enrollment['instructor_signer_id'] ?? null,
                ]);
            }
        }

        return redirect()->route('admin.students.index')
            ->with('success', 'تم إضافة الطالب بنجاح');
    }

    public function edit(Student $student)
    {
        $this->assertRecordAccess('edit', $student);

        $centers = Center::orderBy('name')->get();
        $projects = Project::ordered()->get();
        $users = User::orderBy('name')->get();
        $courses = \App\Models\Admin\Student\Course::with('project')->orderBy('name_ar')->get();
        $periods = \App\Models\Admin\Student\Period::orderBy('name_ar')->get();
        $instructorSigners = \App\Models\Admin\Student\CertificateSigner::role('instructor')->orderBy('name_ar')->get();
        $cohorts = \App\Models\Admin\Cohort::with('project')->orderBy('name')->get();

        $student->load('enrollments', 'projects');

        return view('admin.students.form', compact('student', 'centers', 'projects', 'users', 'courses', 'periods', 'instructorSigners', 'cohorts'));
    }

    public function update(Request $request, Student $student)
    {
        $this->assertRecordAccess('edit', $student);

        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'student_code' => 'required|string|max:20|unique:students,student_code,' . $student->id,
            'identity_type' => 'nullable|string|max:50',
            'identity_number' => 'nullable|string|max:50',
            'first_name_ar' => 'required|string|max:100',
            'last_name_ar' => 'required|string|max:100',
            'first_name_en' => 'nullable|string|max:100',
            'last_name_en' => 'nullable|string|max:100',
            'father_name' => 'nullable|string|max:100',
            'father_name_en' => 'nullable|string|max:100',
            'mother_name' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'birth_place' => 'nullable|string|max:100',
            'gender' => 'required|in:male,female',
            'nationality' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'center_id' => 'nullable|exists:centers,id',
            'project_id' => 'nullable|exists:projects,id',
            'cohort_id' => 'nullable|exists:cohorts,id',
            'sync_project_ids' => 'nullable|in:1',
            'project_ids' => 'nullable|array',
            'project_ids.*' => 'exists:projects,id',
            'status' => 'required|in:active,inactive,graduated,suspended',
            'enrollment_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'enrollments' => 'nullable|array',
            'enrollments.*.course_id' => 'required|exists:courses,id',
            'enrollments.*.period_id' => 'required|exists:periods,id',
            'enrollments.*.enrollment_date' => 'nullable|date',
            'enrollments.*.status' => 'nullable|in:enrolled,completed,dropped',
            'enrollments.*.grade' => 'nullable|numeric|min:0|max:100',
            'enrollments.*.instructor_signer_id' => 'nullable|exists:certificate_signers,id',
        ]);

        $this->assertSubmittedScope($validated, 'can_edit');

        $student->update($validated);

        if ($request->has('sync_project_ids')) {
            $student->projects()->sync($request->project_ids ?? []);
        }

        if ($request->has('enrollments')) {
            foreach ($request->enrollments as $enrollment) {
                $existing = $student->enrollments()
                    ->where('course_id', $enrollment['course_id'])
                    ->where('period_id', $enrollment['period_id'])
                    ->first();

                if ($existing) {
                    $existing->update(['instructor_signer_id' => $enrollment['instructor_signer_id'] ?? null]);
                } else {
                    $student->enrollments()->create([
                        'course_id' => $enrollment['course_id'],
                        'period_id' => $enrollment['period_id'],
                        'enrollment_date' => $enrollment['enrollment_date'] ?? now(),
                        'status' => $enrollment['status'] ?? 'enrolled',
                        'grade' => $enrollment['grade'] ?? null,
                        'instructor_signer_id' => $enrollment['instructor_signer_id'] ?? null,
                    ]);
                }
            }
        }

        return redirect()->route('admin.students.index')
            ->with('success', 'تم تحديث بيانات الطالب بنجاح');
    }

    public function show(Student $student)
    {
        // Allow if user has scoped permission on THIS student, OR is the student owner
        if (auth()->id() !== $student->user_id) {
            $this->assertRecordAccess('view', $student);
        }

        $student->load(['center', 'project', 'projects', 'user', 'enrollments.course', 'enrollments.period', 'certificates.design', 'certificates.enrollment.course']);

        $attendanceSummary = $student->attendance()
            ->selectRaw("status, COUNT(*) as count")
            ->groupBy('status')
            ->pluck('count', 'status');

        $recentAttendance = $student->attendance()
            ->with('createdBy')
            ->orderBy('date', 'desc')
            ->limit(30)
            ->get();

        return view('admin.students.profile', compact('student', 'attendanceSummary', 'recentAttendance'));
    }

    public function createUser(Student $student)
    {
        $this->assertRecordAccess('create', $student);

        if ($student->user_id) {
            return redirect()->route('admin.students.show', $student)
                ->with('error', 'الطالب لديه حساب مستخدم بالفعل');
        }

        $email = $student->email ?? $student->student_code . '@student.rowad.app';
        $password = 'student123';

        $user = User::create([
            'name' => $student->first_name_ar . ' ' . $student->last_name_ar,
            'email' => $email,
            'password' => bcrypt($password),
            'type' => 'student',
            'is_active' => false,
            'must_change_password' => true,
        ]);

        $student->update(['user_id' => $user->id]);

        return redirect()->route('admin.students.show', $student)
            ->with('success', "تم إنشاء حساب المستخدم بنجاح. البريد: {$user->email} | كلمة المرور: {$password}");
    }

    public function checkIdentity(Request $request)
    {
        $request->validate(['identity_number' => 'required|string|max:50']);

        $student = Student::where('identity_number', $request->identity_number)->with('projects')->first();

        if (!$student) {
            return response()->json([
                'found' => false,
                'redirect' => route('admin.students.create', ['identity_number' => $request->identity_number]),
            ]);
        }

        $userEmployee = \App\Models\Admin\Hr\Employee::where('user_id', auth()->id())->first();
        $sameCenter = $userEmployee && $userEmployee->center_id && $student->center_id === $userEmployee->center_id;
        $sameProject = $userEmployee && $userEmployee->project_id && $student->projects->contains($userEmployee->project_id);

        if ($sameCenter && $sameProject) {
            return response()->json([
                'found' => true,
                'can_edit' => true,
                'redirect' => route('admin.students.edit', $student),
                'student' => [
                    'id' => $student->id,
                    'name' => $student->first_name_ar . ' ' . $student->last_name_ar,
                    'code' => $student->student_code,
                    'projects' => $student->projects->pluck('name'),
                ],
            ]);
        }

        $availableProjects = Project::whereNotIn('id', $student->projects->pluck('id'))->ordered()->get(['id', 'name']);

        return response()->json([
            'found' => true,
            'can_edit' => false,
            'redirect' => route('admin.students.edit', $student),
            'student' => [
                'id' => $student->id,
                'name' => $student->first_name_ar . ' ' . $student->last_name_ar,
                'code' => $student->student_code,
                'projects' => $student->projects->pluck('name'),
            ],
            'available_projects' => $availableProjects,
        ]);
    }

    public function addToProjects(Request $request, Student $student)
    {
        $request->validate([
            'project_ids' => 'required|array',
            'project_ids.*' => 'exists:projects,id',
        ]);

        $this->assertRecordAccess('create', $student);
        $this->assertSubmittedScope(['project_ids' => $request->input('project_ids', [])], 'can_create');

        foreach ($request->project_ids as $projectId) {
            $existing = \DB::table('project_student')
                ->where('project_id', $projectId)
                ->where('student_id', $student->id)
                ->first();

            if ($existing) {
                if ($existing->deleted_at !== null) {
                    \DB::table('project_student')
                        ->where('project_id', $projectId)
                        ->where('student_id', $student->id)
                        ->update(['deleted_at' => null]);
                }
            } else {
                \DB::table('project_student')->insert([
                    'project_id' => $projectId,
                    'student_id' => $student->id,
                ]);
            }
        }

        return redirect()->route('admin.students.show', $student)
            ->with('success', 'تم إضافة الطالب إلى المشاريع المحددة بنجاح');
    }

    public function destroy(Request $request, Student $student)
    {
        $this->assertRecordAccess('delete', $student);

        $projectId = $request->input('project_id');

        if ($projectId) {
            $this->assertSubmittedScope(['project_id' => (int) $projectId], 'can_delete');
        }

        if (!$projectId) {
            $userEmployee = \App\Models\Admin\Hr\Employee::where('user_id', auth()->id())->first();
            $projectId = $userEmployee?->project_id;
        }

        if ($projectId) {
            $student->projects()->updateExistingPivot($projectId, ['deleted_at' => now()]);

            if ($student->project_id == $projectId) {
                $student->update(['project_id' => null]);
            }

            return redirect()->route('admin.students.index')
                ->with('success', 'تم إزالة الطالب من المشروع بنجاح');
        }

        $student->delete();
        return redirect()->route('admin.students.index')
            ->with('success', 'تم حذف الطالب بنجاح');
    }
}
