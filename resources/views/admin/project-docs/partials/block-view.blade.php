@php
    $value = $block?->json_value;
    $filled = $block && $document->isBlockComplete($block);
@endphp

<div class="block-body">
    @if ($section['type'] === 'fields')
        @php $fields = $section['fields'] ?? []; @endphp
        @forelse ($fields as $field)
            <div class="row mb-2">
                <label class="col-sm-4 text-muted">{{ $field }}</label>
                <div class="col-sm-8">{{ $value[$field] ?? '—' }}</div>
            </div>
        @empty
            <span class="text-muted">لا حقول</span>
        @endforelse
    @elseif ($section['type'] === 'table')
        @php $columns = $section['columns'] ?? []; @endphp
        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th>{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse (($value ?? []) as $row)
                        <tr>
                            @foreach ($columns as $i => $column)
                                <td>{{ $row[$i] ?? '' }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) }}" class="text-muted text-center">لا صفوف بعد</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif ($section['type'] === 'list')
        <ul class="mb-0">
            @forelse (($value ?? []) as $item)
                <li>{{ $item }}</li>
            @empty
                <li class="text-muted">لا بنود بعد</li>
            @endforelse
        </ul>
    @elseif ($section['type'] === 'key_value_table')
        @php $fields = $section['fields'] ?? []; @endphp
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <tbody>
                    @foreach ($fields as $field)
                        <tr>
                            <th style="width: 25%; background: #f8f9fa;" class="align-top py-2">{{ $field }}</th>
                            <td class="py-2" style="white-space: pre-line;">{{ $value[$field] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif ($section['type'] === 'annex_uploads')
        <div class="alert alert-info py-2 small mb-3 no-print">
            <i class="bi bi-info-circle-fill me-1"></i>
            <strong>دليل صيغة تسمية الملفات المرفقة (للمدير):</strong>
            <span>YYYY-MM_اسم المشروع_نوع الملحق_النسخة (مثال: <code>2026-11_مشروع-الرواد_خطة-حركة_V1.pdf</code>)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 65%;">الملحق المطلوب مع التقرير الشهري</th>
                        <th style="width: 35%;">الحالة / الملف</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (($section['items'] ?? []) as $idx => $item)
                        @php $annexData = $value[$idx] ?? null; @endphp
                        <tr>
                            <td class="fw-semibold">
                                <i class="bi bi-paperclip text-primary me-1 no-print"></i> {{ $item }}
                            </td>
                            <td>
                                @if (!empty($annexData['file_path']))
                                    <span class="no-print">
                                        <a href="{{ asset('storage/' . $annexData['file_path']) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-download"></i> {{ $annexData['file_name'] ?? 'تنزيل الملف' }}
                                        </a>
                                    </span>
                                    <span class="d-none d-print-inline badge bg-success-subtle text-success border border-success">
                                        مرفق ({{ $annexData['file_name'] ?? 'ملف' }})
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">غير مرفق</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div>{{ $value ?: '—' }}</div>
    @endif
</div>