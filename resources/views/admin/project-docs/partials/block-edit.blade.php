@php $value = $block?->json_value; @endphp

@if ($section['type'] === 'fields')
    @foreach (($section['fields'] ?? []) as $field)
        <div class="mb-2">
            <label class="form-label small fw-semibold mb-1">{{ $field }}</label>
            <input type="text" name="blocks[{{ $section['key'] }}][fields][{{ $field }}]"
                   class="form-control form-control-sm"
                   value="{{ old('blocks.'.$section['key'].'.fields.'.$field, $value[$field] ?? '') }}">
        </div>
    @endforeach
@elseif ($section['type'] === 'table')
    <div class="table-responsive">
        <table class="table table-bordered table-sm table-edit align-middle">
            <thead>
                <tr>
                    @foreach (($section['columns'] ?? []) as $column)
                        <th>{{ $column }}</th>
                    @endforeach
                    <th style="width: 40px;"></th>
                </tr>
            </thead>
            @php
                $rawRows = !empty($value) ? (array) $value : (array) ($section['default_rows'] ?? []);
                $rows = array_values($rawRows);
                // An empty table still renders a placeholder row at index 0.
                $nextRowIndex = max(1, count($rows));
            @endphp
            <tbody class="table-edit-rows" data-next-row-index="{{ $nextRowIndex }}">
                @forelse ($rows as $r => $row)
                    <tr class="table-edit-row">
                        @foreach (($section['columns'] ?? []) as $c => $column)
                            <td><input type="text" name="blocks[{{ $section['key'] }}][rows][{{ $r }}][{{ $c }}]"
                                       class="form-control form-control-sm" value="{{ $row[$c] ?? '' }}"></td>
                        @endforeach
                        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger table-edit-remove"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                @empty
                    <tr class="table-edit-row">
                        @foreach (($section['columns'] ?? []) as $c => $column)
                            <td><input type="text" name="blocks[{{ $section['key'] }}][rows][0][{{ $c }}]"
                                       class="form-control form-control-sm"></td>
                        @endforeach
                        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger table-edit-remove"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary table-edit-add"
            data-key="{{ $section['key'] }}" data-cols="{{ count($section['columns'] ?? []) }}">
        <i class="bi bi-plus-lg"></i> إضافة صف
    </button>
@elseif ($section['type'] === 'list')
    <div class="list-edit-items">
        @php $items = (array) ($value ?? []); @endphp
        @forelse ($items as $item)
            <div class="input-group mb-1 list-edit-item">
                <input type="text" name="blocks[{{ $section['key'] }}][items][]" class="form-control form-control-sm" value="{{ $item }}">
                <button type="button" class="btn btn-outline-danger btn-sm list-edit-remove"><i class="bi bi-x-lg"></i></button>
            </div>
        @empty
            <div class="input-group mb-1 list-edit-item">
                <input type="text" name="blocks[{{ $section['key'] }}][items][]" class="form-control form-control-sm">
                <button type="button" class="btn btn-outline-danger btn-sm list-edit-remove"><i class="bi bi-x-lg"></i></button>
            </div>
        @endforelse
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary list-edit-add" data-key="{{ $section['key'] }}">
        <i class="bi bi-plus-lg"></i> إضافة بند
    </button>
@elseif ($section['type'] === 'key_value_table')
    @php $fields = $section['fields'] ?? []; @endphp
    <div class="table-responsive">
        <table class="table table-bordered table-sm align-middle mb-0">
            <tbody>
                @foreach ($fields as $field)
                    <tr>
                        <th style="width: 25%; background: #f8f9fa;" class="align-top py-2">{{ $field }}</th>
                        <td class="p-1">
                            <textarea name="blocks[{{ $section['key'] }}][fields][{{ $field }}]"
                                      rows="3"
                                      class="form-control form-control-sm"
                                      placeholder="اكتب هنا...">{{ old('blocks.'.$section['key'].'.fields.'.$field, $value[$field] ?? '') }}</textarea>
                        </td>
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
                    <th style="width: 45%;">الملحق المطلوب مع التقرير الشهري</th>
                    <th style="width: 25%;">الملف الحالي المرفوع</th>
                    <th style="width: 30%;">رفع / استبدال الملف</th>
                </tr>
            </thead>
            <tbody>
                @foreach (($section['items'] ?? []) as $idx => $item)
                    @php $annexData = $value[$idx] ?? null; @endphp
                    <tr>
                        <td class="fw-semibold">
                            <i class="bi bi-paperclip text-primary me-1"></i> {{ $item }}
                        </td>
                        <td>
                            @if (!empty($annexData['file_path']))
                                <a href="{{ asset('storage/' . $annexData['file_path']) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-file-earmark-check"></i> {{ $annexData['file_name'] ?? 'عرض الملف' }}
                                </a>
                                <label class="d-block small text-danger mt-1">
                                    <input type="checkbox" name="blocks[{{ $section['key'] }}][remove][{{ $idx }}]" value="1"> حذف الملف
                                </label>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">لم يُرفع بعد</span>
                            @endif
                        </td>
                        <td>
                            <input type="file" name="annex_upload_{{ $section['key'] }}_{{ $idx }}" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.rar,.png,.jpg">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <textarea name="blocks[{{ $section['key'] }}][paragraph]" rows="5"
              class="form-control" placeholder="اكتب محتوى القسم هنا...">{{ old('blocks.'.$section['key'].'.paragraph', $value ?? '') }}</textarea>
@endif
