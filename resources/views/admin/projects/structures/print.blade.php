<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>هيكلية {{ $project->name }} - طباعة</title>
    @vite(['resources/js/app.js'])
    <style>
        @page { size: A4 portrait; margin: 0; }
        @font-face { font-family: 'Tajawal Local'; src: url('/fonts/Tajawal-Regular.ttf') format('truetype'); font-weight: 400; }
        @font-face { font-family: 'Tajawal Local'; src: url('/fonts/Tajawal-Bold.ttf') format('truetype'); font-weight: 700; }
        :root { --accent: #ff8427; --accent-strong: #d96a10; --shape: #e97132; --line: #9a9a9a; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eef0f2; color: #1f1f1f; font-family: 'Sakkal Majalla', 'Tajawal Local', sans-serif; }
        .print-actions { width: 210mm; max-width: calc(100% - 2rem); margin: 1rem auto; display: flex; gap: .5rem; align-items: center; }
        .print-sheet { position: relative; width: 210mm; height: 297mm; margin: 0 auto 10mm; padding: 12mm 13mm 14mm; overflow: hidden; background: #fff; }
        .print-sheet { page-break-after: always; }
        .print-sheet:last-of-type { page-break-after: auto; }
        .print-sheet--canvas { padding: 0; }
        .canvas-print-viewport { position: absolute; inset: 0; overflow: hidden; background: #fff; }
        .canvas-print-scale { position: absolute; top: 0; left: 0; transform-origin: top left; }
        .canvas-print-offset { position: relative; transform-origin: top left; }
        .sheet-head { height: 23mm; display: flex; align-items: center; justify-content: space-between; gap: 10mm; border-top: 3px solid var(--accent); border-bottom: 2px solid var(--accent); padding: 2mm 1mm; }
        .sheet-head img { width: auto; height: 14mm; }
        .sheet-head__department { color: var(--accent-strong); font-size: 13pt; font-weight: 700; }
        .sheet-head__title { font-size: 16pt; font-weight: 700; }
        .sheet-meta { min-height: 13mm; display: flex; justify-content: space-between; gap: 6mm; align-items: center; color: #555; font-size: 8.5pt; }
        .sheet-meta strong { color: #222; }
        .chart-title { width: 76%; margin: 2mm auto 4mm; padding: 2mm 6mm; border-radius: 5mm; background: var(--accent); color: #fff; font-size: 15pt; font-weight: 700; text-align: center; }
        .chart-ancestors { margin: -1mm auto 3mm; color: #666; font-size: 8pt; text-align: center; }
        .print-chart-frame { display: flex; align-items: flex-start; justify-content: center; width: 184mm; height: 210mm; overflow: hidden; }
        .structure-chart-canvas { width: max-content; min-width: max-content; transform-origin: top center; }
        .structure-chart-level { position: relative; display: flex; justify-content: center; gap: 8mm; margin: 0; padding: 13mm 0 0; list-style: none; }
        .structure-chart-canvas > .structure-chart-level { padding-top: 0; }
        .structure-chart-branch { position: relative; display: flex; flex-direction: column; align-items: center; padding: 0 1mm; }
        .structure-chart-branch::before, .structure-chart-branch::after { content: ''; position: absolute; top: -6.5mm; width: 50%; height: 6.5mm; border-top: 1.2px solid var(--line); }
        .structure-chart-branch::before { right: 50%; border-right: 1.2px solid var(--line); }
        .structure-chart-branch::after { left: 50%; border-left: 1.2px solid var(--line); }
        .structure-chart-branch:only-child::before, .structure-chart-branch:only-child::after { display: none; }
        .structure-chart-branch:first-child::before, .structure-chart-branch:last-child::after { border-top-color: transparent; }
        .structure-chart-branch > .structure-chart-level::before { content: ''; position: absolute; top: 0; left: 50%; height: 6.5mm; border-left: 1.2px solid var(--line); }
        .structure-chart-node { position: relative; z-index: 1; width: 48mm; min-height: 13mm; padding: 2.2mm 3mm; display: flex; flex-direction: column; justify-content: center; border: 1.2px solid var(--shape); border-radius: 4mm; background: #fff; box-shadow: 1.5mm 1.5mm 2mm rgba(0,0,0,.18); text-align: center; }
        .structure-chart-node__title { font-size: 11pt; font-weight: 700; line-height: 1.2; }
        .structure-chart-node__meta { display: flex; justify-content: center; gap: 3mm; margin-top: 1mm; color: #666; font-size: 7.5pt; }
        .structure-chart-node__meta > span:first-child:not(.structure-chart-node__count) { display: none; }
        .structure-chart-node__count { color: var(--shape); font-size: 10pt; font-weight: 700; }
        .structure-chart-node__external { margin-top: 1mm; color: #805019; font-size: 7pt; }
        .document-structure-chart { --document-orange:#f36b21; --document-blue:#176985; position:relative; direction:rtl; width:174mm; height:222mm; padding:0 5mm 13mm; background:#fff; color:#181818; }
        .document-structure-chart__relations { position:absolute; z-index:1; inset:0; width:100%; height:100%; overflow:visible; pointer-events:none; }
        .document-structure-chart__relation-line { fill:none; stroke:var(--document-orange); stroke-width:.3mm; stroke-linecap:round; stroke-linejoin:round; opacity:.72; }
        .document-structure-chart__project,.document-structure-chart__leadership,.document-structure-chart__columns,.document-structure-chart__locations { position:relative; z-index:2; }
        .document-structure-chart__project { height:11mm; display:flex; align-items:center; justify-content:center; margin:0 4mm 3mm; background:var(--document-blue); color:#fff; font-size:11pt; font-weight:700; }
        .document-structure-chart__leadership { display:flex; flex-direction:column; align-items:center; }
        .document-structure-chart__top-node { position:relative; z-index:2; height:12mm; display:flex; align-items:center; justify-content:center; margin-bottom:3.5mm; border-radius:3mm; box-shadow:.6mm .8mm 1.2mm rgba(0,0,0,.3); font-size:13pt; font-weight:700; }
        .document-structure-chart__top-node:not(:last-child)::after { content:''; position:absolute; top:100%; left:50%; width:.3mm; height:4mm; background:var(--document-orange); }
        .document-structure-chart__top-node.is-manager { width:72%; background:var(--document-orange); color:#fff; }
        .document-structure-chart__top-node.is-manager:nth-child(2) { width:58%; }
        .document-structure-chart__top-node.is-officer { width:47%; height:11mm; justify-content:space-between; padding:0 6mm; border:.3mm solid #ffb568; background:#fff; font-size:11pt; }
        .document-structure-chart__top-node.is-officer b { color:var(--document-orange); font-size:9pt; }
        .document-structure-chart__columns { position:relative; display:grid; grid-template-columns:repeat(3,1fr); direction:rtl; gap:13mm; margin-top:2mm; padding-top:4mm; }
        .document-structure-chart__columns[data-layout="center-wide"] { grid-template-columns:1fr 1.35fr 1fr; }
        .document-structure-chart__columns[data-layout="sides-wide"] { grid-template-columns:1.2fr .8fr 1.2fr; }
        .document-structure-chart__columns::before { content:''; position:absolute; top:-6mm; right:11%; left:11%; height:10mm; border-top:.3mm solid var(--document-orange); border-right:.3mm solid var(--document-orange); border-left:.3mm solid var(--document-orange); }
        .document-structure-chart__column { position:relative; z-index:1; display:flex; flex-direction:column; align-items:center; gap:var(--document-gap,2.5mm); direction:rtl; }
        .document-structure-chart__column::before { content:''; position:absolute; top:-4mm; right:50%; height:4mm; border-right:.3mm solid var(--document-orange); }
        .document-structure-chart__node { width:100%; min-height:9mm; display:flex; align-items:center; justify-content:space-between; gap:2mm; padding:1mm 2.5mm; border:.3mm solid #ffad55; border-radius:2mm; background:#fff; box-shadow:.5mm .7mm 1mm rgba(0,0,0,.24); font-size:8.5pt; line-height:1.2; }
        .document-structure-chart__node b { color:var(--document-orange); font-size:8pt; font-weight:400; white-space:nowrap; }
        .document-structure-chart__note { padding:1mm 2mm; color:#176985; font-size:7pt; line-height:1.65; text-align:right; }
        .document-structure-chart__locations { position:absolute; right:8mm; bottom:2mm; left:8mm; padding:1.5mm 3mm; background:#ef6c2d; color:#fff; font-size:7.5pt; text-align:center; }
        .document-structure-chart__top-node::after,.document-structure-chart__columns::before,.document-structure-chart__column::before { display:none !important; }
        .page-number { position: absolute; right: 13mm; bottom: 6mm; left: 13mm; padding-top: 1.5mm; border-top: 1px solid var(--accent); color: var(--accent-strong); text-align: center; font-size: 8pt; }
        @media print {
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            body { background: #fff; }
            .print-actions { display: none; }
            .print-sheet { margin: 0; }
        }
    </style>
</head>
<body>
    @php($hasDocumentLayout = $version->nodes->contains(fn ($node) => filled($node->display_column)))
    <div class="print-actions">
        <button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-file-earmark-pdf"></i> حفظ PDF / طباعة</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.projects.structure.show', [$project, 'version' => $version->id]) }}">رجوع</a>
        @if ($version->editor_type !== 'canvas')
            <a class="btn {{ $printLayout === 'single' ? 'btn-secondary' : 'btn-outline-secondary' }}" href="{{ route('admin.projects.structure.print', [$project, $version, 'layout' => 'single']) }}">صفحة واحدة</a>
            <a class="btn {{ $printLayout === 'branches' ? 'btn-secondary' : 'btn-outline-secondary' }}" href="{{ route('admin.projects.structure.print', [$project, $version, 'layout' => 'branches']) }}">تقسيم الفروع</a>
        @endif
    </div>

    @foreach ($printPages as $pageIndex => $printPage)
    <main class="print-sheet {{ $version->editor_type === 'canvas' ? 'print-sheet--canvas' : '' }}">
        @if ($version->editor_type === 'canvas')
            <div class="canvas-print-viewport" data-canvas-print-page data-page-height="1123">
                <div class="canvas-print-scale">
                    <div class="canvas-print-offset" style="transform:translateY(-{{ $printPage['canvas_offset'] }}px)">
                        @include('admin.projects.structures._canvas_scene')
                    </div>
                </div>
            </div>
        @else
        <header class="sheet-head">
            <div>
                <div class="sheet-head__department">إدارة المشاريع</div>
                <div class="sheet-head__title">الهيكلية التنظيمية</div>
            </div>
            <img src="{{ asset('branding/logo.png') }}" alt="شعار مؤسسة الرواد">
        </header>

        <div class="sheet-meta">
            <span><strong>المشروع:</strong> {{ $project->name }}</span>
            <span><strong>الإصدار:</strong> {{ $version->version_number }} - {{ ['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف'][$version->status] ?? $version->status }}</span>
            <span><strong>المراكز:</strong> {{ $version->centers->pluck('name')->join('، ') ?: 'غير محددة' }}</span>
        </div>

        <div class="print-chart-frame">
            <div class="structure-chart-canvas">
                @if ($hasDocumentLayout && $printLayout === 'single')
                    @include('admin.projects.structures._document_chart')
                @else
                    <div class="chart-title">هيكلية مشروع {{ $project->name }}</div>
                    @if ($printPage['ancestors']->isNotEmpty())
                        <div class="chart-ancestors">{{ $printPage['ancestors']->pluck('title')->join(' ← ') }}</div>
                    @endif
                    @include('admin.projects.structures._chart', ['nodes' => $printPage['nodes']])
                @endif
            </div>
        </div>

        <footer class="page-number">مؤسسة الرواد للتعاون والتنمية · صفحة {{ $pageIndex + 1 }} من {{ count($printPages) }}</footer>
        @endif
    </main>
    @endforeach

    <script>
        @include('admin.projects.structures._document_relations_script')
        function fitStructureChart() {
            document.querySelectorAll('.print-chart-frame').forEach(frame => {
                const chart = frame.querySelector('.structure-chart-canvas');
                if (!chart) return;
                chart.style.zoom = 1;
                const scale = Math.min(1, frame.clientWidth / chart.scrollWidth, frame.clientHeight / chart.scrollHeight);
                chart.style.zoom = Math.max(.1, scale);
            });
            document.querySelectorAll('[data-canvas-print-page]').forEach(viewport => {
                const scene = viewport.querySelector('.canvas-scene');
                const scaleTarget = viewport.querySelector('.canvas-print-scale');
                if (!scene || !scaleTarget) return;
                const pageHeight = Number(viewport.dataset.pageHeight);
                const scale = Math.min(viewport.clientWidth / scene.offsetWidth, viewport.clientHeight / pageHeight);
                scaleTarget.style.transform = `scale(${scale})`;
            });
            requestAnimationFrame(() => drawDocumentStructureRelations());
        }
        window.addEventListener('load', fitStructureChart);
        window.addEventListener('beforeprint', fitStructureChart);
        window.addEventListener('resize', fitStructureChart);
    </script>
</body>
</html>
