@php
    $isEnglish = $language === 'en';
    $config = $certificate->snapshotValue('fields_config', $certificate->design?->fields_config ?? []);
    $pageKey = md5($certificate->certificate_number.'-'.$language.'-'.($pageIndex ?? 0));
    $valueFor = function (string $type) use ($certificate, $language, $isEnglish) {
        return match ($type) {
            'student_name' => $certificate->localizedSnapshotValue('student_name', $language),
            'student_code' => $certificate->snapshotValue('student_code'),
            'course_name' => $certificate->localizedSnapshotValue('course_name', $language),
            'project_name' => ($project = $certificate->localizedSnapshotValue('project_name', $language))
                ? ($isEnglish ? "Organized by {$project}" : "التي أقامها {$project}") : null,
            'course_dates' => $certificate->localizedSnapshotValue('course_dates', $language),
            'center_name' => $certificate->localizedSnapshotValue('center_name', $language),
            'center_sentence' => ($center = $certificate->localizedSnapshotValue('center_name', $language))
                ? ($isEnglish ? "At Al-Rowad Foundation Center in {$center}" : "في مركز مؤسسة الرواد للتعاون والتنمية في مدينة {$center}") : null,
            'certificate_number' => $certificate->certificate_number,
            'issue_date' => $certificate->issue_date?->format('Y-m-d'),
            'instructor_name' => $certificate->localizedSnapshotValue('instructor_name', $language),
            'center_manager_name' => $certificate->localizedSnapshotValue('center_manager_name', $language),
            'project_manager_name' => $certificate->localizedSnapshotValue('project_manager_name', $language),
            'evaluation' => ($evaluation = $certificate->localizedSnapshotValue('evaluation', $language))
                ? ($isEnglish ? "Grade: {$evaluation}" : "التقدير: {$evaluation}") : null,
            'course_hours' => ($hours = $certificate->snapshotValue('course_hours'))
                ? ($isEnglish ? "Course hours: {$hours}" : "عدد ساعات الدورة: {$hours}") : null,
            default => null,
        };
    };
@endphp
<div class="certificate-page unified-page" data-language="{{ $language }}" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}" lang="{{ $language }}">
    <img class="unified-certificate-bg" src="{{ asset('branding/unified-certificate-background.png') }}" alt="">
    @foreach ($config as $field)
        @php
            $type = $field['type'] ?? 'text';
            $value = $type === 'text' ? ($isEnglish ? ($field['label_en'] ?? $field['label'] ?? '') : ($field['label_ar'] ?? $field['label'] ?? '')) : $valueFor($type);
            $style = 'top:'.number_format(($field['y_mm'] ?? 0) / 210 * 100, 4).'%;';
            $style .= 'left:'.number_format(($field['x_mm'] ?? 0) / 297 * 100, 4).'%;';
            $style .= 'width:'.number_format(($field['width_mm'] ?? 50) / 297 * 100, 4).'%;';
            $style .= 'height:'.number_format(($field['height_mm'] ?? 10) / 210 * 100, 4).'%;';
            $style .= 'font-size:'.($field['font_size'] ?? 16).'pt;';
            $style .= 'font-weight:'.($field['font_weight'] ?? 500).';';
            $style .= 'color:'.($field['color'] ?? '#202020').';';
            $style .= 'text-align:'.($field['align'] ?? 'center').';';
        @endphp
        @if ($type === 'logo')
            <div class="field field-logo" style="{{ $style }}">
                <img src="{{ asset('branding/logo.png') }}" alt="مؤسسة الرواد للتعاون والتنمية">
            </div>
        @elseif ($type === 'barcode')
            <div class="field qr-field" style="{{ $style }}">
                <canvas id="qr-{{ $pageKey }}-{{ $field['id'] ?? $loop->index }}"
                        data-qr="{{ isset($previewToken) ? 'PREVIEW:'.$certificate->certificate_number : url('/verify-certificate/'.$certificate->barcode_hash) }}"></canvas>
            </div>
        @elseif ($value !== null && $value !== '')
            <div class="field fit-text" style="{{ $style }}"><span>{{ $value }}</span></div>
        @endif
    @endforeach

    @foreach ($certificate->snapshotValue('signatures_config', $certificate->design?->signatures_config ?? []) as $sig)
        @php
            $sigPath = !empty($sig['dynamic']) ? $certificate->signaturePath($sig['dynamic']) : ($sig['image_path'] ?? '');
        @endphp
        @if ($sigPath)
            <img class="signature-image" src="{{ asset('storage/'.$sigPath) }}" alt=""
                 style="top:{{ number_format(($sig['y_mm'] ?? 0) / 210 * 100, 4) }}%;left:{{ number_format(($sig['x_mm'] ?? 0) / 297 * 100, 4) }}%;width:{{ number_format(($sig['width_mm'] ?? 40) / 297 * 100, 4) }}%;height:{{ number_format(($sig['height_mm'] ?? 20) / 210 * 100, 4) }}%;">
        @endif
    @endforeach
</div>
