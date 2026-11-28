@php $selectedCenters = $selectedCenters ?? old('centers', []); $centerInputIdPrefix = $centerInputIdPrefix ?? 'structure'; @endphp
<div class="mb-3">
    <div class="form-label">مراكز عمل الهيكلية</div>
    @forelse ($project->centers as $center)
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="centers[]" value="{{ $center->id }}" id="{{ $centerInputIdPrefix }}-center-{{ $center->id }}" {{ in_array($center->id, $selectedCenters) ? 'checked' : '' }}>
            <label class="form-check-label" for="{{ $centerInputIdPrefix }}-center-{{ $center->id }}">{{ $center->name }}</label>
        </div>
    @empty
        <p class="text-muted small">لا توجد مراكز مرتبطة بالمشروع. أضف المراكز من نموذج تعديل المشروع أولاً.</p>
    @endforelse
</div>
