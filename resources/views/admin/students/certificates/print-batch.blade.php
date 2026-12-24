<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طباعة الشهادات</title>
    <link href="https://fonts.bunny.net/css?family=tajawal:400,500,700&display=swap" rel="stylesheet">
    @vite('resources/js/app.js')
    <style>
        @font-face { font-family: 'Tajawal Local'; src: url('/fonts/Tajawal-Regular.ttf') format('truetype'); font-weight: 400; }
        @font-face { font-family: 'Tajawal Local'; src: url('/fonts/Tajawal-Medium.ttf') format('truetype'); font-weight: 500; }
        @font-face { font-family: 'Tajawal Local'; src: url('/fonts/Tajawal-Bold.ttf') format('truetype'); font-weight: 700; }
        @page { size: A4 landscape; margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: '{{ $certificates->first()?->snapshotValue('font_family', $certificates->first()?->design?->font_family) ?? 'Tajawal' }}', 'Tajawal', sans-serif;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
        .certificate-page {
            width: 297mm;
            height: 210mm;
            position: relative;
            overflow: hidden;
            background: #fff;
            page-break-after: always;
        }
        .certificate-page:last-child { page-break-after: auto; }
        .no-print {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 9999;
            background: #1e293b;
            color: #fff;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-family: 'Tajawal', sans-serif;
        }
        .no-print .btn { padding: 8px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-family: inherit; }
        .no-print .btn-success { background: #198754; color: #fff; }
        .no-print .btn-primary { background: #0d6efd; color: #fff; }
        .field { position: absolute; z-index: 2; }
        .unified-certificate-bg { position:absolute;inset:0;width:100%;height:100%;z-index:0;object-fit:fill;display:block; }
        .field-logo img { width:100%;height:100%;object-fit:contain;display:block; }
        .fit-text { display:flex;align-items:center;justify-content:center;overflow:hidden;white-space:nowrap;line-height:1.15; }
        .fit-text span { display:inline-block;max-width:100%; }
        .qr-field { display:flex;align-items:center;justify-content:center; }
        .qr-field canvas { width:100% !important;height:100% !important;max-width:100%;max-height:100%;display:block; }
        .signature-image { position:absolute;z-index:3;object-fit:contain; }
        @media print {
            html, body { margin:0 !important; padding:0 !important; }
            .certificate-page, .certificate-page * { visibility:visible !important; }
            .no-print, .no-print * { display:none !important;visibility:hidden !important; }
            body.print-ar .unified-page[data-language="en"], body.print-en .unified-page[data-language="ar"] { display:none !important; }
            .certificate-page { margin:0 !important; break-after:page; page-break-after:always; }
            .certificate-page:last-child { break-after:auto; page-break-after:auto; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <span style="font-weight:500;">{{ isset($previewToken) ? 'معاينة' : 'طباعة' }} {{ $certificates->count() }} شهادة — {{ $certificates->pluck('certificate_number')->join('، ') }}</span>
        <div style="display:flex;gap:8px;">
            @php
                $hasUnifiedCertificates = $certificates->contains(fn ($certificate) => $certificate->design?->isUnified() || $certificate->snapshotValue('template_engine') === 'unified');
                $hasArabicOutput = $certificates->contains(fn ($certificate) => in_array('ar', $certificate->outputLanguages(), true));
                $hasEnglishOutput = $certificates->contains(fn ($certificate) => in_array('en', $certificate->outputLanguages(), true));
                $englishOmittedCodes = $certificates
                    ->filter(fn ($certificate) => $certificate->snapshotValue('english_output_omitted', false))
                    ->map(fn ($certificate) => $certificate->snapshotValue('student_code'))
                    ->filter()
                    ->values();
            @endphp
            @if ($englishOmittedCodes->isNotEmpty())
                <span style="color:#fde68a;font-size:13px;" title="بياناتهم الإنجليزية غير مكتملة">
                    أُصدرت العربية فقط لـ: {{ $englishOmittedCodes->join('، ') }}
                </span>
            @endif
            @if (isset($previewToken))
                <form method="POST" action="{{ route('admin.students.certificates.confirm') }}">@csrf<input type="hidden" name="preview_token" value="{{ $previewToken }}"><button class="btn btn-success" onclick="return confirm('سيتم حجز الأرقام الظاهرة وتثبيت الشهادات. هل تريد المتابعة؟')">تثبيت وحجز الأرقام</button></form>
                <a class="btn btn-primary" href="{{ route('admin.students.certificates.issue') }}">رجوع دون حجز</a>
            @else
                <button class="btn btn-primary" onclick="window.close()">إغلاق</button>
            @endif
            @if ($hasUnifiedCertificates)
                @if ($hasArabicOutput)<button class="btn btn-success" onclick="printCertificates('ar')">طباعة العربية</button>@endif
                @if ($hasEnglishOutput)<button class="btn btn-success" onclick="printCertificates('en')">Print English</button>@endif
                @if ($hasArabicOutput && $hasEnglishOutput)<button class="btn btn-success" onclick="printCertificates('all')">طباعة اللغتين</button>@endif
            @else
                <button class="btn btn-success" onclick="printCertificates('all')">طباعة الكل</button>
            @endif
        </div>
    </div>

    @php $pageIndex = 0; @endphp
    @foreach ($certificates as $certificate)
        @if ($certificate->design?->isUnified() || $certificate->snapshotValue('template_engine') === 'unified')
            @php
                $availableLanguages = $certificate->outputLanguages();
                $languages = isset($requestedLanguages) && is_array($requestedLanguages)
                    ? array_values(array_intersect($availableLanguages, $requestedLanguages))
                    : $availableLanguages;
            @endphp
            @foreach ($languages as $language)
                @include('admin.students.certificates.partials.unified-page', ['pageIndex' => $pageIndex++])
            @endforeach
            @continue
        @endif
        <div class="certificate-page">
            @if ($templateImage = $certificate->snapshotValue('template_image', $certificate->design?->template_image))
                <img src="{{ asset('storage/' . $templateImage) }}" style="position:absolute;top:0;left:0;width:297mm;height:210mm;object-fit:fill;z-index:1;">
            @endif

            @php $config = $certificate->snapshotValue('fields_config', $certificate->design?->fields_config ?? []); @endphp
            @foreach ($config as $field)
                @php
                    $style = '';
                    $style .= 'top: ' . number_format(($field['y_mm'] ?? 0) / 210 * 100, 4) . '%; ';
                    $style .= 'left: ' . number_format(($field['x_mm'] ?? 0) / 297 * 100, 4) . '%; ';
                    $style .= 'width: ' . number_format(($field['width_mm'] ?? 50) / 297 * 100, 4) . '%; ';
                    $style .= 'height: ' . number_format(($field['height_mm'] ?? 10) / 210 * 100, 4) . '%; ';
                    $style .= 'font-size: ' . ($field['font_size'] ?? 16) . 'pt; ';
                    $style .= 'color: ' . ($field['color'] ?? '#000') . '; ';
                    $style .= 'text-align: ' . ($field['align'] ?? 'center') . '; ';
                    $style .= 'font-weight: ' . ($field['font_weight'] ?? '500') . '; ';
                    $align = $field['align'] ?? 'center';
                    $style .= 'display: flex; align-items: center; justify-content: ' . ($align === 'right' ? 'flex-end' : ($align === 'left' ? 'flex-start' : 'center')) . '; ';
                @endphp
                <div class="field" style="{{ $style }}">
                    @switch($field['type'] ?? 'text')
                        @case('student_name')
                            {{ $certificate->studentName() }}
                            @break
                        @case('student_code')
                            {{ $certificate->snapshotValue('student_code', $certificate->student?->student_code) }}
                            @break
                        @case('course_name')
                            {{ $certificate->resolvedCourseName() }}
                            @break
                        @case('period_name')
                            {{ $certificate->snapshotValue('period_name', $certificate->enrollment?->period?->name_ar ?? '') }}
                            @break
                        @case('center_name')
                            {{ $certificate->snapshotValue('center_name', $certificate->student?->center?->name ?? $certificate->signatorySet?->center?->name ?? '') }}
                            @break
                        @case('certificate_number')
                            {{ $certificate->certificate_number }}
                            @break
                        @case('issue_date')
                            {{ $certificate->issue_date?->format('Y-m-d') }}
                            @break
                        @case('instructor_name')
                            {{ $certificate->signerName('instructor') }}
                            @break
                        @case('center_manager_name')
                            {{ $certificate->signerName('center_manager') }}
                            @break
                        @case('project_manager_name')
                            {{ $certificate->signerName('project_manager') }}
                            @break
                        @case('evaluation')
                            {{ $certificate->snapshotValue('evaluation') }}
                            @break
                        @case('course_hours')
                            {{ $certificate->snapshotValue('course_hours') }}
                            @break
                        @case('barcode')
                            <canvas id="qr-{{ md5($certificate->certificate_number) }}-{{ $field['id'] ?? $loop->index }}" style="width:100%;height:100%;"></canvas>
                            @break
                        @default
                            {{ $field['label'] ?? '' }}
                    @endswitch
                </div>
            @endforeach
            @php $sigs = $certificate->snapshotValue('signatures_config', $certificate->design?->signatures_config ?? []); @endphp
            @foreach ($sigs as $sig)
                @php
                    $sigPath = '';
                    if (!empty($sig['dynamic'])) {
                        $sigPath = $certificate->signaturePath($sig['dynamic']);
                    } elseif (!empty($sig['image_path'])) {
                        $sigPath = $sig['image_path'];
                    }
                @endphp
                @if ($sigPath)
                    <img src="{{ asset('storage/' . $sigPath) }}"
                         style="position:absolute;
                                z-index:3;
                                top: {{ number_format(($sig['y_mm'] ?? 0) / 210 * 100, 4) }}%;
                                left: {{ number_format(($sig['x_mm'] ?? 0) / 297 * 100, 4) }}%;
                                width: {{ number_format(($sig['width_mm'] ?? 40) / 297 * 100, 4) }}%;
                                height: {{ number_format(($sig['height_mm'] ?? 20) / 210 * 100, 4) }}%;
                                object-fit: contain;">
                @endif
            @endforeach
        </div>
    @endforeach

    <script>
    async function printCertificates(language) {
        document.body.classList.remove('print-ar', 'print-en');
        if (language === 'ar' || language === 'en') {
            document.body.classList.add('print-' + language);
        }

        var images = Array.from(document.images).filter(function (image) { return !image.complete; });
        await Promise.all(images.map(function (image) {
            return new Promise(function (resolve) {
                image.addEventListener('load', resolve, { once: true });
                image.addEventListener('error', resolve, { once: true });
            });
        }));
        if (document.fonts && document.fonts.ready) {
            await document.fonts.ready;
        }
        await new Promise(function (resolve) { requestAnimationFrame(function () { requestAnimationFrame(resolve); }); });
        window.print();
    }

    window.addEventListener('afterprint', function () {
        document.body.classList.remove('print-ar', 'print-en');
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.fit-text').forEach(function (box) {
            var span = box.querySelector('span');
            var minimum = 9;
            while (span && span.scrollWidth > box.clientWidth && parseFloat(getComputedStyle(box).fontSize) > minimum) {
                box.style.fontSize = (parseFloat(getComputedStyle(box).fontSize) - 0.5) + 'px';
            }
        });
        document.querySelectorAll('canvas[data-qr]').forEach(function (canvas) {
            if (!window.QRCode) return;
            var px = Math.min(canvas.clientWidth || 0, canvas.clientHeight || 0);
            if (!px) return;
            window.QRCode.toCanvas(canvas, canvas.dataset.qr, { errorCorrectionLevel: 'M', margin: 1, width: px * 2 }, function () {
                canvas.style.width = '100%';
                canvas.style.height = '100%';
            });
        });
        @foreach ($certificates as $certificate)
            @continue($certificate->design?->isUnified() || $certificate->snapshotValue('template_engine') === 'unified')
            @php $cfg = $certificate->snapshotValue('fields_config', $certificate->design?->fields_config ?? []); @endphp
            @foreach ($cfg as $field)
                @if (($field['type'] ?? '') === 'barcode')
                    (function() {
                        var canvas = document.getElementById('qr-{{ md5($certificate->certificate_number) }}-{{ $field['id'] ?? $loop->index }}');
                        if (!canvas || !window.QRCode) return;
                        var url = @json(isset($previewToken) ? 'PREVIEW:'.$certificate->certificate_number : url('/verify-certificate/' . $certificate->barcode_hash));
                        var color = '{{ $field['color'] ?? '#000000' }}';
                        var px = Math.min(canvas.clientWidth || 0, canvas.clientHeight || 0) || {{ ($field['width_mm'] ?? 50) * 3.78 }};
                        window.QRCode.toCanvas(canvas, url, { errorCorrectionLevel: 'M', margin: 1, width: px * 2, color: { dark: color, light: '#ffffff' } });
                    })();
                @endif
            @endforeach
        @endforeach
    });
    </script>
</body>
</html>
