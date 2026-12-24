<?php

namespace App\Http\Controllers\Admin\Student;

use App\Http\Controllers\Controller;
use App\Models\Admin\Center;
use App\Models\Admin\Student\Certificate;
use App\Models\Admin\Student\CertificateDesign;
use App\Models\Admin\Student\CertificateNumberSequence;
use App\Models\Admin\Student\CertificateSetting;
use App\Models\Admin\Student\CertificateSignatorySet;
use App\Models\Admin\Student\CertificateSigner;
use App\Models\Admin\Student\Course;
use App\Models\Admin\Student\Period;
use App\Models\Admin\Student\Student;
use App\Models\Admin\Student\StudentEnrollment;
use App\Support\Certificates\UnifiedCertificateTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CertificateController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:App\Models\Admin\Student\Certificate,view')->only(['index', 'designs', 'show', 'preview', 'printBatch']);
        $this->middleware('permission:App\Models\Admin\Student\Certificate,create')->only(['createDesign', 'storeDesign', 'editDesign', 'updateDesign', 'duplicateDesign', 'issue', 'generateCertificates', 'confirmCertificates', 'updateSettings']);
        $this->middleware('permission:App\Models\Admin\Student\Certificate,delete')->only(['destroyDesign', 'cancel']);
    }

    // ─── Issued Certificates List ───

    public function index(Request $request)
    {
        $search = $request->input('search');
        $perPage = (int) $request->input('per_page', 10);
        $designId = $request->input('design_id');

        $showCancelled = $request->input('show_cancelled');
        $certificates = Certificate::with(['student', 'design'])
            ->whereHas('student')
            ->when(! $showCancelled, fn ($q) => $q->whereNull('cancelled_at'))
            ->when($search, fn ($q, $v) => $q->where(fn ($searchQuery) => $searchQuery
                ->whereHas('student', fn ($sq) => $sq->where('first_name_ar', 'like', "%{$v}%")
                    ->orWhere('last_name_ar', 'like', "%{$v}%")
                    ->orWhere('student_code', 'like', "%{$v}%"))
                ->orWhere('certificate_number', 'like', "%{$v}%")))
            ->when($designId, fn ($q, $v) => $q->where('design_id', $v))
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->appends($request->only(['search', 'per_page', 'design_id', 'show_cancelled']));

        $designs = CertificateDesign::orderBy('name')->get();

        return view('admin.students.certificates.index', compact('certificates', 'search', 'perPage', 'designId', 'designs'));
    }

    // ─── Designs List ───

    public function designs(Request $request)
    {
        $search = $request->input('search');
        $courseId = $request->input('course_id');
        $year = $request->input('year');
        $perPage = (int) $request->input('per_page', 12);

        $designs = CertificateDesign::with('course')->withCount('certificates')
            ->when($search, fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->when($courseId, fn ($q, $v) => $q->where('course_id', $v))
            ->when($year, fn ($q, $v) => $q->where('year', $v))
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->appends($request->only(['search', 'course_id', 'year', 'per_page']));

        $courses = Course::orderBy('name_ar')->get();
        $years = CertificateDesign::select('year')->distinct()->orderBy('year', 'desc')->pluck('year');
        $view = $request->input('view', 'table');

        $settings = CertificateSetting::current();

        return view('admin.students.certificates.designs', compact('designs', 'courses', 'years', 'search', 'courseId', 'year', 'view', 'settings'));
    }

    public function updateSettings(Request $request)
    {
        $request->validate(['default_template_image' => 'required|image|mimes:jpg,jpeg,png|max:4096']);
        $settings = CertificateSetting::current();
        $settings->update([
            'default_template_image' => $request->file('default_template_image')->store('certificates/templates', 'public'),
        ]);

        return back()->with('success', 'تم تحديث خلفية الشهادات الافتراضية');
    }

    // ─── Designer (Create) ───

    public function createDesign(Request $request)
    {
        $courses = Course::orderBy('name_ar')->get();
        $studentIds = $request->input('student_ids', []);
        $courseId = $request->input('course_id');
        $periodId = $request->input('period_id');
        $students = Student::whereIn('id', $studentIds)->get();
        $engine = $request->input('engine') === 'unified' ? 'unified' : 'legacy';
        $defaultFields = $engine === 'unified' ? UnifiedCertificateTemplate::fields() : [];
        $defaultSignatures = $engine === 'unified' ? UnifiedCertificateTemplate::signatures() : [];

        return view('admin.students.certificates.designer', compact(
            'courses', 'studentIds', 'courseId', 'periodId', 'students', 'engine', 'defaultFields', 'defaultSignatures'
        ));
    }

    // ─── Designer (Edit) ───

    public function editDesign($id)
    {
        $design = CertificateDesign::findOrFail($id);
        $courses = Course::orderBy('name_ar')->get();

        return view('admin.students.certificates.designer', compact('design', 'courses'));
    }

    // ─── Save Design ───

    public function storeDesign(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'engine' => 'required|in:legacy,unified',
            'language' => 'required|in:ar,en,bi',
            'course_id' => 'nullable|exists:courses,id',
            'template_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'fields_config' => 'required|json',
            'signatures_config' => 'nullable|json',
            'font_family' => 'nullable|string|max:100',
            'year' => 'required|integer|min:2000|max:2100',
        ]);

        $fieldsConfig = json_decode($validated['fields_config'], true);
        $signaturesConfig = ! empty($validated['signatures_config']) ? json_decode($validated['signatures_config'], true) : null;

        $data = [
            'name' => $validated['name'],
            'language' => $validated['engine'] === 'unified' ? 'bi' : $validated['language'],
            'engine' => $validated['engine'],
            'course_id' => $validated['course_id'],
            'fields_config' => $fieldsConfig,
            'signatures_config' => $signaturesConfig,
            'font_family' => $validated['font_family'] ?? null,
            'year' => $validated['year'],
        ];

        if ($request->hasFile('template_image')) {
            $data['template_image'] = $request->file('template_image')->store('certificates/templates', 'public');
        }

        $design = CertificateDesign::create($data);

        // Handle signature image uploads
        $this->handleSignatureUploads($request, $design);

        // If students are provided, go to issue step
        $raw = $request->input('student_ids', []);
        $studentIds = is_string($raw) ? json_decode($raw, true) ?? [] : $raw;
        if (! empty($studentIds)) {
            return redirect()->route('admin.students.certificates.issue', [
                'design_id' => $design->id,
                'student_ids' => $studentIds,
                'course_id' => $validated['course_id'],
            ])->with('success', 'تم حفظ التصميم. يمكنك الآن إصدار الشهادات.');
        }

        return redirect()->route('admin.students.certificates.designs')
            ->with('success', 'تم حفظ التصميم بنجاح');
    }

    // ─── Update Design ───

    public function updateDesign(Request $request, $id)
    {
        $design = CertificateDesign::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'engine' => 'required|in:legacy,unified',
            'language' => 'required|in:ar,en,bi',
            'course_id' => 'nullable|exists:courses,id',
            'template_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'fields_config' => 'required|json',
            'signatures_config' => 'nullable|json',
            'font_family' => 'nullable|string|max:100',
            'year' => 'required|integer|min:2000|max:2100',
        ]);

        $data = [
            'name' => $validated['name'],
            'language' => $validated['engine'] === 'unified' ? 'bi' : $validated['language'],
            'engine' => $validated['engine'],
            'course_id' => $validated['course_id'],
            'fields_config' => json_decode($validated['fields_config'], true),
            'signatures_config' => ! empty($validated['signatures_config']) ? json_decode($validated['signatures_config'], true) : null,
            'font_family' => $validated['font_family'] ?? null,
            'year' => $validated['year'],
        ];

        if ($request->hasFile('template_image')) {
            if ($design->template_image && ! $design->certificates()->exists()) {
                Storage::disk('public')->delete($design->template_image);
            }
            $data['template_image'] = $request->file('template_image')->store('certificates/templates', 'public');
        }

        $design->update($data);

        // Handle signature image uploads
        $this->handleSignatureUploads($request, $design);

        return redirect()->route('admin.students.certificates.designs')
            ->with('success', 'تم تحديث التصميم بنجاح');
    }

    protected function handleSignatureUploads(Request $request, CertificateDesign $design): void
    {
        $signatures = $design->signatures_config ?? [];
        $updated = false;

        foreach ($signatures as $i => $sig) {
            $fieldName = "signature_image_{$i}";
            if ($request->hasFile($fieldName)) {
                if (! empty($sig['image_path']) && ! $design->certificates()->exists()) {
                    Storage::disk('public')->delete($sig['image_path']);
                }
                $signatures[$i]['image_path'] = $request->file($fieldName)->store('certificates/signatures', 'public');
                $updated = true;
            }
        }

        if ($updated) {
            $design->update(['signatures_config' => $signatures]);
        }
    }

    // ─── Duplicate Design ───

    public function duplicateDesign($id)
    {
        $design = CertificateDesign::findOrFail($id);

        $new = $design->replicate();
        $new->name = $design->name.' (نسخة)';

        if ($design->template_image && Storage::disk('public')->exists($design->template_image)) {
            $ext = pathinfo($design->template_image, PATHINFO_EXTENSION);
            $new->template_image = 'certificates/templates/'.Str::uuid().'.'.$ext;
            Storage::disk('public')->copy($design->template_image, $new->template_image);
        }

        $signatures = $design->signatures_config ?? [];
        foreach ($signatures as $i => $sig) {
            if (! empty($sig['image_path']) && Storage::disk('public')->exists($sig['image_path'])) {
                $ext = pathinfo($sig['image_path'], PATHINFO_EXTENSION);
                $copy = 'certificates/signatures/'.Str::uuid().'.'.$ext;
                Storage::disk('public')->copy($sig['image_path'], $copy);
                $signatures[$i]['image_path'] = $copy;
            }
        }
        $new->signatures_config = $signatures;
        $new->save();

        return redirect()->route('admin.students.certificates.designer.edit', $new)
            ->with('success', 'تم نسخ التصميم — عدّله الآن كما تشاء');
    }

    // ─── Delete Design ───

    public function destroyDesign($id)
    {
        $design = CertificateDesign::findOrFail($id);
        if ($design->certificates()->exists()) {
            return redirect()->route('admin.students.certificates.designs')
                ->with('error', 'لا يمكن حذف تصميم استُخدم لإصدار شهادات. احتفظ به للسجل التاريخي.');
        }

        if ($design->template_image) {
            Storage::disk('public')->delete($design->template_image);
        }
        $design->delete();

        return redirect()->route('admin.students.certificates.designs')
            ->with('success', 'تم حذف التصميم');
    }

    // ─── Issue Form (select design → generate) ───

    public function issue(Request $request)
    {
        $designId = $request->input('design_id');
        $raw = $request->input('student_ids', []);
        $courseId = $request->input('course_id');

        // student_ids can be array (from checkboxes) or JSON string (from designer redirect)
        $studentIds = is_string($raw) ? json_decode($raw, true) ?? [] : $raw;

        $design = $designId ? CertificateDesign::findOrFail($designId) : null;
        $students = Student::whereIn('id', $studentIds)->get();
        $designs = CertificateDesign::orderBy('id', 'desc')->get();
        $courses = Course::orderBy('name_ar')->get();
        $periods = Period::orderBy('name_ar')->get();
        $signatorySets = CertificateSignatorySet::with(['course', 'period', 'center'])->orderBy('name')->get();
        $centers = Center::orderBy('name')->get();

        return view('admin.students.certificates.issue', compact(
            'design', 'students', 'studentIds', 'designs', 'courses', 'periods', 'courseId', 'signatorySets', 'centers'
        ));
    }

    // ─── Preview, then confirm issuance ───

    public function generateCertificates(Request $request)
    {
        // student_ids may be JSON string (from hidden input) or array (from individual inputs)
        $raw = $request->input('student_ids', []);
        if (is_string($raw)) {
            $request->merge(['student_ids' => json_decode($raw, true) ?? []]);
        }

        $validated = $request->validate([
            'design_id' => 'required|exists:certificate_designs,id',
            'english_design_id' => 'nullable|exists:certificate_designs,id|different:design_id',
            'scope' => 'nullable|in:students,center',
            'student_ids' => 'required_if:scope,students|array',
            'student_ids.*' => 'exists:students,id',
            'center_id' => 'required_if:scope,center|nullable|exists:centers,id',
            'course_id' => 'nullable|exists:courses,id',
            'period_id' => 'nullable|exists:periods,id',
            'signatory_set_id' => 'nullable|exists:certificate_signatory_sets,id',
            'output_languages' => 'nullable|array|min:1',
            'output_languages.*' => 'in:ar,en',
            'project_name_ar' => 'nullable|string|max:500',
            'project_name_en' => 'nullable|string|max:500',
            'course_dates_ar' => 'nullable|string|max:500',
            'course_dates_en' => 'nullable|string|max:500',
            'hide_project' => 'nullable|boolean',
            'hide_course_dates' => 'nullable|boolean',
        ]);

        $design = CertificateDesign::findOrFail($validated['design_id']);
        if ($design->isUnified()) {
            return $this->previewUnifiedCertificates($request, $validated, $design);
        }
        $englishDesign = ! empty($validated['english_design_id']) ? CertificateDesign::findOrFail($validated['english_design_id']) : null;
        if ($design->language !== 'ar' || ($englishDesign && ($englishDesign->language !== 'en' || $englishDesign->year !== $design->year))) {
            throw ValidationException::withMessages(['design_id' => 'اختر تصميمًا عربيًا، وتصميمًا إنكليزيًا من السنة نفسها عند طلب النسختين.']);
        }
        $basePrepared = $this->prepareEnrollments($validated, $design);
        $prepared = $this->expandLanguages($basePrepared, $design, $englishDesign);
        $expectedLast = CertificateNumberSequence::currentNumber($design->year);
        $numbers = collect(range(1, count($prepared)))
            ->map(fn ($offset) => $design->year.'-'.str_pad($expectedLast + $offset, 5, '0', STR_PAD_LEFT));
        $token = (string) Str::uuid();
        $request->session()->put("certificate_previews.{$token}", [
            'design_id' => $design->id,
            'english_design_id' => $englishDesign?->id,
            'enrollment_ids' => collect($prepared)->pluck('enrollment.id')->unique()->values()->all(),
            'signatory_set_id' => $validated['signatory_set_id'] ?? null,
            'expected_last' => $expectedLast,
            'fingerprints' => collect($prepared)->mapWithKeys(fn ($row) => [$row['enrollment']->id.'-'.$row['language'] => $row['fingerprint']])->all(),
        ]);

        $certificates = collect($prepared)->values()->map(function ($row, $index) use ($numbers, $token) {
            $certificate = new Certificate([
                'certificate_number' => $numbers[$index], 'language' => $row['language'], 'design_id' => $row['design']->id,
                'student_id' => $row['student']->id, 'enrollment_id' => $row['enrollment']->id,
                'signatory_set_id' => $row['set']?->id,
                'snapshot' => $row['snapshot'], 'barcode_hash' => 'preview-'.$token.'-'.$index, 'issue_date' => now(),
            ]);
            $certificate->setRelation('student', $row['student']);
            $certificate->setRelation('enrollment', $row['enrollment']);
            $certificate->setRelation('design', $row['design']);
            $certificate->setRelation('signatorySet', $row['set']);

            return $certificate;
        });

        return view('admin.students.certificates.print-batch', ['certificates' => $certificates, 'previewToken' => $token]);
    }

    public function confirmCertificates(Request $request)
    {
        $validated = $request->validate(['preview_token' => 'required|uuid']);
        $key = 'certificate_previews.'.$validated['preview_token'];
        $preview = $request->session()->get($key);
        abort_unless($preview, 419, 'انتهت صلاحية المعاينة. أعد إنشاءها.');
        $design = CertificateDesign::findOrFail($preview['design_id']);
        if ($design->isUnified()) {
            return $this->confirmUnifiedCertificates($request, $preview, $design, $key);
        }
        $englishDesign = ! empty($preview['english_design_id']) ? CertificateDesign::findOrFail($preview['english_design_id']) : null;
        $certIds = [];

        try {
            DB::transaction(function () use ($preview, $design, $englishDesign, &$certIds): void {
                $basePrepared = $this->prepareEnrollmentIds($preview['enrollment_ids'], $design, $preview['signatory_set_id'], true);
                $prepared = $this->expandLanguages($basePrepared, $design, $englishDesign);
                foreach ($prepared as $row) {
                    if (($preview['fingerprints'][$row['enrollment']->id.'-'.$row['language']] ?? null) !== $row['fingerprint']) {
                        throw new \RuntimeException('تغيّرت بيانات أحد التسجيلات أو التواقيع منذ المعاينة. أعد المعاينة.');
                    }
                }
                $numbers = CertificateNumberSequence::reserveRange($design->year, count($prepared), $preview['expected_last']);
                foreach (array_values($prepared) as $index => $row) {
                    $cert = Certificate::create([
                        'certificate_number' => $numbers[$index], 'language' => $row['language'], 'design_id' => $row['design']->id,
                        'student_id' => $row['student']->id, 'enrollment_id' => $row['enrollment']->id,
                        'signatory_set_id' => $row['set']?->id, 'snapshot' => $row['snapshot'],
                        'barcode_hash' => hash('sha256', $row['student']->id.$numbers[$index].$row['enrollment']->id.Str::uuid().config('app.key')),
                        'issue_date' => now(),
                    ]);
                    $certIds[] = $cert->id;
                }
            });
        } catch (\Throwable $e) {
            return redirect()->route('admin.students.certificates.issue')->with('error', 'لم يتم حجز أي رقم: '.$e->getMessage());
        }

        $request->session()->forget($key);

        return redirect()->route('admin.students.certificates.print-batch', ['ids' => implode(',', $certIds)])
            ->with('success', 'تم تثبيت وإصدار '.count($certIds).' شهادة بالأرقام التي ظهرت في المعاينة');
    }

    protected function previewUnifiedCertificates(Request $request, array $validated, CertificateDesign $design)
    {
        $languages = array_values(array_unique($validated['output_languages'] ?? ['ar']));
        $basePrepared = $this->prepareEnrollments($validated, $design);
        $overrides = $this->unifiedOverrides($validated);
        $prepared = $this->prepareUnifiedRows($basePrepared, $design, $languages, $overrides);
        $expectedLast = CertificateNumberSequence::currentNumber($design->year);
        $numbers = collect(range(1, count($prepared)))
            ->map(fn ($offset) => $design->year.'-'.str_pad($expectedLast + $offset, 5, '0', STR_PAD_LEFT));
        $token = (string) Str::uuid();

        $request->session()->put("certificate_previews.{$token}", [
            'design_id' => $design->id,
            'enrollment_ids' => collect($prepared)->pluck('enrollment.id')->values()->all(),
            'signatory_set_id' => $validated['signatory_set_id'] ?? null,
            'expected_last' => $expectedLast,
            'output_languages' => $languages,
            'overrides' => $overrides,
            'fingerprints' => collect($prepared)->mapWithKeys(fn ($row) => [$row['enrollment']->id => $row['fingerprint']])->all(),
        ]);

        $certificates = collect($prepared)->values()->map(function ($row, $index) use ($numbers, $token) {
            $certificate = new Certificate([
                'certificate_number' => $numbers[$index], 'language' => 'bi', 'design_id' => $row['design']->id,
                'student_id' => $row['student']->id, 'enrollment_id' => $row['enrollment']->id,
                'signatory_set_id' => $row['set']?->id, 'snapshot' => $row['snapshot'],
                'barcode_hash' => 'preview-'.$token.'-'.$index, 'issue_date' => now(),
            ]);
            $certificate->setRelation('student', $row['student']);
            $certificate->setRelation('enrollment', $row['enrollment']);
            $certificate->setRelation('design', $row['design']);
            $certificate->setRelation('signatorySet', $row['set']);

            return $certificate;
        });

        return view('admin.students.certificates.print-batch', [
            'certificates' => $certificates,
            'previewToken' => $token,
            'requestedLanguages' => $languages,
        ]);
    }

    protected function confirmUnifiedCertificates(Request $request, array $preview, CertificateDesign $design, string $key)
    {
        $certIds = [];
        try {
            DB::transaction(function () use ($preview, $design, &$certIds): void {
                $basePrepared = $this->prepareEnrollmentIds($preview['enrollment_ids'], $design, $preview['signatory_set_id'], true);
                $prepared = $this->prepareUnifiedRows($basePrepared, $design, $preview['output_languages'], $preview['overrides']);
                foreach ($prepared as $row) {
                    if (($preview['fingerprints'][$row['enrollment']->id] ?? null) !== $row['fingerprint']) {
                        throw new \RuntimeException('تغيّرت بيانات أحد التسجيلات أو التواقيع منذ المعاينة. أعد المعاينة.');
                    }
                }
                $numbers = CertificateNumberSequence::reserveRange($design->year, count($prepared), $preview['expected_last']);
                foreach (array_values($prepared) as $index => $row) {
                    $cert = Certificate::create([
                        'certificate_number' => $numbers[$index], 'language' => 'bi', 'design_id' => $design->id,
                        'student_id' => $row['student']->id, 'enrollment_id' => $row['enrollment']->id,
                        'signatory_set_id' => $row['set']?->id, 'snapshot' => $row['snapshot'],
                        'barcode_hash' => hash('sha256', $row['student']->id.$numbers[$index].$row['enrollment']->id.Str::uuid().config('app.key')),
                        'issue_date' => now(),
                    ]);
                    $certIds[] = $cert->id;
                }
            });
        } catch (\Throwable $e) {
            return redirect()->route('admin.students.certificates.issue')->with('error', 'لم يتم حجز أي رقم: '.$e->getMessage());
        }

        $request->session()->forget($key);

        return redirect()->route('admin.students.certificates.print-batch', ['ids' => implode(',', $certIds), 'language' => 'all'])
            ->with('success', 'تم تثبيت وإصدار '.count($certIds).' شهادة موحّدة بالأرقام التي ظهرت في المعاينة');
    }

    protected function prepareUnifiedRows(array $prepared, CertificateDesign $design, array $languages, array $overrides): array
    {
        $errors = [];
        $rows = [];
        foreach ($prepared as $row) {
            $student = $row['student'];
            $enrollment = $row['enrollment'];
            $rowLanguages = $languages;
            $missingEnglishData = [];
            if (in_array('en', $languages, true)
                && (! $student->first_name_en || ! $student->father_name_en || ! $student->last_name_en || ! $enrollment->course?->name_en)) {
                $missingEnglishData[] = 'بيانات الاسم الثلاثي أو اسم المقرر';
            }
            foreach ($this->requiredSignerRoles($design) as $role) {
                $signer = $role === 'instructor' ? ($enrollment->instructorSigner ?? $row['set']?->instructorSigner) : $row['set']?->signerFor($role);
                if (in_array('en', $languages, true) && ! $signer?->name_en) {
                    $missingEnglishData[] = "الاسم الإنكليزي للموقّع {$signer?->name_ar}";
                }
            }
            if ($missingEnglishData) {
                $rowLanguages = array_values(array_diff($rowLanguages, ['en']));
                if ($rowLanguages === []) {
                    $errors[] = "{$student->student_code}: لا يمكن إصدار النسخة الإنجليزية لعدم اكتمال ".implode(' و', $missingEnglishData);

                    continue;
                }
            }
            $snapshot = $this->unifiedCertificateSnapshot($student, $enrollment, $design, $row['set'], $rowLanguages, $overrides);
            if ($missingEnglishData) {
                $snapshot['english_output_omitted'] = true;
                $snapshot['english_omission_reason'] = implode(' و', $missingEnglishData);
            }
            $fingerprint = hash('sha256', json_encode([
                $enrollment->id, $row['set']?->id, $enrollment->instructor_signer_id, $snapshot,
            ], JSON_UNESCAPED_UNICODE));
            $rows[] = array_merge($row, compact('design', 'snapshot', 'fingerprint'));
        }
        if ($errors) {
            throw ValidationException::withMessages(['student_ids' => $errors]);
        }

        return $rows;
    }

    protected function unifiedCertificateSnapshot(Student $student, StudentEnrollment $enrollment, CertificateDesign $design, ?CertificateSignatorySet $set, array $languages, array $overrides): array
    {
        $instructor = $enrollment->instructorSigner ?? $set?->instructorSigner;
        $period = $enrollment->period;
        $project = $enrollment->course?->project ?? $period?->project;
        $projectAr = ($overrides['hide_project'] ?? false) ? null : ($overrides['project_name_ar'] ?: $project?->name_ar ?? $project?->name);
        $projectEn = ($overrides['hide_project'] ?? false) ? null : ($overrides['project_name_en'] ?: $project?->name_en ?? $projectAr);
        $datesAr = ($overrides['hide_course_dates'] ?? false) ? null : ($overrides['course_dates_ar'] ?: $this->defaultCourseDates($period, 'ar'));
        $datesEn = ($overrides['hide_course_dates'] ?? false) ? null : ($overrides['course_dates_en'] ?: $this->defaultCourseDates($period, 'en'));

        return [
            'template_engine' => 'unified',
            'output_languages' => $languages,
            'student_name_ar' => collect([$student->first_name_ar, $student->father_name, $student->last_name_ar])->filter()->implode(' '),
            'student_name_en' => collect([$student->first_name_en, $student->father_name_en, $student->last_name_en])->filter()->implode(' '),
            'student_code' => $student->student_code,
            'course_name_ar' => $enrollment->course?->name_ar,
            'course_name_en' => $enrollment->course?->name_en,
            'project_name_ar' => $projectAr,
            'project_name_en' => $projectEn,
            'course_dates_ar' => $datesAr,
            'course_dates_en' => $datesEn,
            'center_name_ar' => $student->center?->name ?? $set?->center?->name,
            'center_name_en' => $student->center?->name_en ?? $student->center?->name ?? $set?->center?->name,
            'evaluation_ar' => $this->evaluationLabel($enrollment->grade, 'ar'),
            'evaluation_en' => $this->evaluationLabel($enrollment->grade, 'en'),
            'course_hours' => $enrollment->course?->training_hours,
            'font_family' => $design->font_family,
            'fields_config' => $design->fields_config ?? UnifiedCertificateTemplate::fields(),
            'signatures_config' => $design->signatures_config ?? UnifiedCertificateTemplate::signatures(),
            'instructor_name_ar' => $instructor?->name_ar,
            'instructor_name_en' => $instructor?->name_en,
            'instructor_signature_path' => $instructor?->signature_path,
            'center_manager_name_ar' => $set?->centerManagerSigner?->name_ar,
            'center_manager_name_en' => $set?->centerManagerSigner?->name_en,
            'center_manager_signature_path' => $set?->centerManagerSigner?->signature_path,
            'project_manager_name_ar' => $set?->projectManagerSigner?->name_ar,
            'project_manager_name_en' => $set?->projectManagerSigner?->name_en,
            'project_manager_signature_path' => $set?->projectManagerSigner?->signature_path,
        ];
    }

    protected function unifiedOverrides(array $validated): array
    {
        return [
            'project_name_ar' => trim((string) ($validated['project_name_ar'] ?? '')),
            'project_name_en' => trim((string) ($validated['project_name_en'] ?? '')),
            'course_dates_ar' => trim((string) ($validated['course_dates_ar'] ?? '')),
            'course_dates_en' => trim((string) ($validated['course_dates_en'] ?? '')),
            'hide_project' => (bool) ($validated['hide_project'] ?? false),
            'hide_course_dates' => (bool) ($validated['hide_course_dates'] ?? false),
        ];
    }

    protected function defaultCourseDates(?Period $period, string $language): ?string
    {
        if (! $period?->start_date || ! $period?->end_date) {
            return null;
        }
        $start = $period->start_date->format('Y-m-d');
        $end = $period->end_date->format('Y-m-d');

        return $language === 'en' ? "From {$start} to {$end}" : "من تاريخ {$start} إلى تاريخ {$end}";
    }

    protected function requiredSignerRoles(CertificateDesign $design): array
    {
        $roles = collect($design->signatures_config ?? [])->pluck('dynamic')
            ->merge(collect($design->fields_config ?? [])->pluck('type')->map(fn ($type) => match ($type) {
                'instructor_name' => 'instructor',
                'center_manager_name' => 'center_manager',
                'project_manager_name' => 'project_manager',
                default => null,
            }))
            ->filter(fn ($role) => isset(CertificateSigner::ROLES[$role]))
            ->unique()
            ->values();

        return $roles->all();
    }

    protected function prepareEnrollments(array $validated, CertificateDesign $design): array
    {
        $query = StudentEnrollment::query()
            ->where('is_certificate_eligible', true)
            ->when(($validated['scope'] ?? 'students') === 'center', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('center_id', $validated['center_id'])))
            ->when(($validated['scope'] ?? 'students') === 'students', fn ($q) => $q->whereIn('student_id', $validated['student_ids'] ?? []))
            ->when($validated['course_id'] ?? null, fn ($q, $id) => $q->where('course_id', $id))
            ->when($validated['period_id'] ?? null, fn ($q, $id) => $q->where('period_id', $id));

        $ids = $query->pluck('id')->all();
        if (! $ids) {
            throw ValidationException::withMessages(['student_ids' => 'لا توجد تسجيلات مؤهلة مطابقة للاختيار.']);
        }

        return $this->prepareEnrollmentIds($ids, $design, $validated['signatory_set_id'] ?? null);
    }

    protected function prepareEnrollmentIds(array $ids, CertificateDesign $design, ?int $selectedSetId, bool $lock = false): array
    {
        $query = StudentEnrollment::with([
            'student.center', 'course.project', 'period.project', 'instructorSigner',
            'signatorySet.instructorSigner', 'signatorySet.centerManagerSigner', 'signatorySet.projectManagerSigner',
        ])->whereIn('id', $ids);
        if ($lock) {
            $query->lockForUpdate();
        }
        $enrollments = $query->orderBy('id')->get();
        $selectedSet = $selectedSetId ? CertificateSignatorySet::with(['instructorSigner', 'centerManagerSigner', 'projectManagerSigner'])->find($selectedSetId) : null;
        $errors = [];
        $prepared = [];

        foreach ($enrollments as $enrollment) {
            $student = $enrollment->student;
            if (! $enrollment->is_certificate_eligible || Certificate::where('enrollment_id', $enrollment->id)->whereNull('cancelled_at')->exists()) {
                $errors[] = "{$student->student_code}: التسجيل غير مؤهل أو لديه شهادة فعالة";

                continue;
            }
            $set = $selectedSet ?? $enrollment->signatorySet
                ?? CertificateSignatorySet::resolve($enrollment->course_id, $enrollment->period_id, $student->center_id);
            if ($set && (($set->course_id && $set->course_id !== $enrollment->course_id)
                || ($set->period_id && $set->period_id !== $enrollment->period_id)
                || ($set->center_id && $set->center_id !== $student->center_id))) {
                $errors[] = "{$student->student_code}: مجموعة التوقيعات لا تطابق التسجيل";

                continue;
            }
            foreach ($this->requiredSignerRoles($design) as $role) {
                $signer = $role === 'instructor' ? ($enrollment->instructorSigner ?? $set?->instructorSigner) : $set?->signerFor($role);
                if (! $signer || $signer->role !== $role) {
                    $errors[] = "{$student->student_code}: لا يوجد موقّع صالح لدور ".(CertificateSigner::ROLES[$role] ?? $role);
                }
            }
            $snapshot = $this->certificateSnapshot($student, $enrollment, $design, $set);
            $fingerprint = hash('sha256', json_encode([$enrollment->id, $set?->id, $enrollment->instructor_signer_id, $snapshot], JSON_UNESCAPED_UNICODE));
            $prepared[] = compact('student', 'enrollment', 'set', 'snapshot', 'fingerprint');
        }
        if ($errors || count($prepared) !== count($ids)) {
            throw ValidationException::withMessages(['student_ids' => $errors ?: 'تعذر تحميل جميع التسجيلات المحددة.']);
        }

        usort($prepared, fn ($a, $b) => [
            $a['student']->center?->name, $a['snapshot']['instructor_name'], $a['snapshot']['course_name'], $a['student']->student_code,
        ] <=> [
            $b['student']->center?->name, $b['snapshot']['instructor_name'], $b['snapshot']['course_name'], $b['student']->student_code,
        ]);

        return $prepared;
    }

    protected function expandLanguages(array $prepared, CertificateDesign $arabicDesign, ?CertificateDesign $englishDesign): array
    {
        $expanded = [];
        $errors = [];
        foreach ($prepared as $row) {
            foreach ([['ar', $arabicDesign], ['en', $englishDesign]] as [$language, $design]) {
                if (! $design) {
                    continue;
                }
                $student = $row['student'];
                $enrollment = $row['enrollment'];
                if ($language === 'en' && (! $student->first_name_en || ! $student->father_name_en || ! $student->last_name_en || ! $enrollment->course?->name_en)) {
                    continue;
                }
                if (Certificate::where('enrollment_id', $enrollment->id)->where('language', $language)->whereNull('cancelled_at')->exists()) {
                    $errors[] = "{$student->student_code}: توجد شهادة فعالة باللغة {$language} لهذا التسجيل";

                    continue;
                }
                if ($language === 'en') {
                    foreach ($this->requiredSignerRoles($design) as $role) {
                        $signer = $role === 'instructor' ? ($enrollment->instructorSigner ?? $row['set']?->instructorSigner) : $row['set']?->signerFor($role);
                        if (! $signer?->name_en) {
                            $errors[] = "{$student->student_code}: الاسم الإنكليزي للموقّع {$signer?->name_ar} غير موجود";
                        }
                    }
                }
                $snapshot = $this->certificateSnapshot($student, $enrollment, $design, $row['set'], $language);
                $fingerprint = hash('sha256', json_encode([$enrollment->id, $row['set']?->id, $enrollment->instructor_signer_id, $language, $snapshot], JSON_UNESCAPED_UNICODE));
                $expanded[] = array_merge($row, compact('language', 'design', 'snapshot', 'fingerprint'));
            }
        }
        if ($errors) {
            throw ValidationException::withMessages(['student_ids' => $errors]);
        }

        return $expanded;
    }

    protected function certificateSnapshot(Student $student, StudentEnrollment $enrollment, CertificateDesign $design, ?CertificateSignatorySet $set, string $language = 'ar'): array
    {
        $english = $language === 'en';
        $instructor = $enrollment->instructorSigner ?? $set?->instructorSigner;

        return [
            'language' => $language,
            'student_name' => collect($english
                ? [$student->first_name_en, $student->father_name_en, $student->last_name_en]
                : [$student->first_name_ar, $student->father_name, $student->last_name_ar])->filter()->implode(' '),
            'student_code' => $student->student_code,
            'course_name' => $english ? $enrollment->course?->name_en : $enrollment->course?->name_ar,
            'period_name' => $enrollment->period?->name_ar,
            'center_name' => $student->center?->name ?? $set?->center?->name,
            'evaluation' => $this->evaluationLabel($enrollment->grade, $language),
            'course_hours' => $enrollment->course?->training_hours,
            'font_family' => $design->font_family,
            'template_image' => $design->resolvedTemplateImage(),
            'fields_config' => $design->fields_config ?? [],
            'signatures_config' => $design->signatures_config ?? [],
            'instructor_name' => $english ? $instructor?->name_en : $instructor?->name_ar,
            'instructor_signature_path' => $instructor?->signature_path,
            'center_manager_name' => $english ? $set?->centerManagerSigner?->name_en : $set?->centerManagerSigner?->name_ar,
            'center_manager_signature_path' => $set?->centerManagerSigner?->signature_path,
            'project_manager_name' => $english ? $set?->projectManagerSigner?->name_en : $set?->projectManagerSigner?->name_ar,
            'project_manager_signature_path' => $set?->projectManagerSigner?->signature_path,
        ];
    }

    protected function evaluationLabel(mixed $grade, string $language): ?string
    {
        if ($grade === null || $grade === '') {
            return $language === 'en' ? 'Good' : 'جيد';
        }
        $labels = $language === 'en'
            ? [90 => 'Excellent', 80 => 'Very Good', 70 => 'Good', 60 => 'Pass', 0 => 'Fail']
            : [90 => 'ممتاز', 80 => 'جيد جداً', 70 => 'جيد', 60 => 'مقبول', 0 => 'راسب'];
        foreach ($labels as $minimum => $label) {
            if ((float) $grade >= $minimum) {
                return $label;
            }
        }

        return null;
    }

    // ─── Batch Print ───

    public function printBatch(Request $request)
    {
        $designId = $request->input('design_id');
        $certificateIds = $request->input('ids');

        $query = Certificate::with(['student.center', 'design', 'enrollment.course', 'enrollment.period', 'signatorySet.course', 'signatorySet.instructorSigner', 'signatorySet.centerManagerSigner', 'signatorySet.projectManagerSigner'])
            ->has('student')
            ->whereNull('cancelled_at');

        if ($designId) {
            $query->where('design_id', $designId);
        }

        if ($certificateIds) {
            $ids = is_string($certificateIds) ? explode(',', $certificateIds) : $certificateIds;
            $query->whereIn('id', $ids);
        }

        $certificates = $query->orderBy('id', 'desc')->get();

        if ($certificates->isEmpty()) {
            return redirect()->route('admin.students.certificates.index')
                ->with('error', 'لا توجد شهادات للطباعة');
        }

        $language = $request->input('language', 'all');
        $requestedLanguages = in_array($language, ['ar', 'en'], true) ? [$language] : null;

        return view('admin.students.certificates.print-batch', compact('certificates', 'requestedLanguages'));
    }

    // ─── Preview Certificate ───

    public function preview($id)
    {
        $certificate = Certificate::with(['student.center', 'design', 'enrollment.course', 'enrollment.period', 'signatorySet.course', 'signatorySet.instructorSigner', 'signatorySet.centerManagerSigner', 'signatorySet.projectManagerSigner'])->findOrFail($id);
        if ($certificate->design?->isUnified() || $certificate->snapshotValue('template_engine') === 'unified') {
            return view('admin.students.certificates.print-batch', ['certificates' => collect([$certificate])]);
        }

        return view('admin.students.certificates.preview', compact('certificate'));
    }

    // ─── Public Verification ───

    public function verifyCertificate($hash)
    {
        $certificate = Certificate::with(['student.center', 'design', 'enrollment.course', 'enrollment.period', 'signatorySet.course', 'signatorySet.instructorSigner', 'signatorySet.centerManagerSigner', 'signatorySet.projectManagerSigner'])
            ->where('barcode_hash', $hash)
            ->whereNull('cancelled_at')
            ->first();

        if (! $certificate) {
            abort(404, 'الشهادة غير موجودة أو تم إلغاؤها');
        }

        return view('admin.students.certificates.verify', compact('certificate'));
    }

    public function publicPreview($hash)
    {
        $certificate = Certificate::with(['student.center', 'design', 'enrollment.course', 'enrollment.period', 'signatorySet.course', 'signatorySet.instructorSigner', 'signatorySet.centerManagerSigner', 'signatorySet.projectManagerSigner'])
            ->where('barcode_hash', $hash)
            ->whereNull('cancelled_at')
            ->firstOrFail();

        if ($certificate->design?->isUnified() || $certificate->snapshotValue('template_engine') === 'unified') {
            $language = request('language', 'all');
            $requestedLanguages = in_array($language, ['ar', 'en'], true) ? [$language] : null;

            return view('admin.students.certificates.print-batch', ['certificates' => collect([$certificate]), 'requestedLanguages' => $requestedLanguages]);
        }

        return view('admin.students.certificates.preview', compact('certificate'));
    }

    public function cancel($id)
    {
        $certificate = Certificate::findOrFail($id);
        $certificate->update(['cancelled_at' => now()]);

        return redirect()->route('admin.students.certificates.index')
            ->with('success', 'تم إلغاء الشهادة رقم '.$certificate->certificate_number);
    }
}
