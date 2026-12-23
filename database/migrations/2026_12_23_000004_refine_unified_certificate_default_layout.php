<?php

use App\Support\Certificates\UnifiedCertificateTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $oldFields = $this->oldFields();
        $newFields = UnifiedCertificateTemplate::fields();
        $newByIdentity = collect($newFields)->keyBy(fn (array $field): string => $this->identity($field));

        DB::table('certificate_designs')->where('engine', 'unified')->orderBy('id')->each(
            function (object $design) use ($oldFields, $newByIdentity): void {
                $fields = json_decode($design->fields_config ?: '[]', true) ?: [];
                $signatures = json_decode($design->signatures_config ?: '[]', true) ?: [];

                foreach ($fields as &$field) {
                    $identity = $this->identity($field);
                    $old = $oldFields[$identity] ?? null;
                    $new = $newByIdentity->get($identity);

                    if ($old && $new && $this->matchesLayout($field, $old)) {
                        $field = array_merge($field, array_intersect_key($new, array_flip([
                            'x_mm', 'y_mm', 'width_mm', 'height_mm', 'font_size', 'font_weight',
                        ])));
                    }
                }
                unset($field);

                foreach ($signatures as &$signature) {
                    if (($signature['y_mm'] ?? null) == 173 && ($signature['height_mm'] ?? null) == 19) {
                        $signature['y_mm'] = 170;
                        $signature['height_mm'] = 18;
                    }
                }
                unset($signature);

                DB::table('certificate_designs')->where('id', $design->id)->update([
                    'fields_config' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                    'signatures_config' => json_encode($signatures, JSON_UNESCAPED_UNICODE),
                ]);
            }
        );
    }

    public function down(): void
    {
        // Visual preset refinement is intentionally not reversed to avoid overwriting later designer edits.
    }

    private function identity(array $field): string
    {
        return ($field['type'] ?? '') === 'text'
            ? 'text:'.($field['key'] ?? '')
            : 'type:'.($field['type'] ?? '');
    }

    private function matchesLayout(array $field, array $old): bool
    {
        foreach (['x_mm', 'y_mm', 'width_mm', 'height_mm'] as $key) {
            if (! isset($field[$key], $old[$key]) || abs((float) $field[$key] - (float) $old[$key]) > 0.01) {
                return false;
            }
        }

        return true;
    }

    private function oldFields(): array
    {
        $fields = [
            ['type' => 'certificate_number', 'x_mm' => 229, 'y_mm' => 18, 'width_mm' => 39, 'height_mm' => 10],
            ['type' => 'student_name', 'x_mm' => 65, 'y_mm' => 67, 'width_mm' => 167, 'height_mm' => 14],
            ['type' => 'course_name', 'x_mm' => 96, 'y_mm' => 95, 'width_mm' => 105, 'height_mm' => 13],
            ['type' => 'project_name', 'x_mm' => 61, 'y_mm' => 113, 'width_mm' => 175, 'height_mm' => 11],
            ['type' => 'course_dates', 'x_mm' => 72, 'y_mm' => 129, 'width_mm' => 153, 'height_mm' => 10],
            ['type' => 'center_sentence', 'x_mm' => 61, 'y_mm' => 141, 'width_mm' => 175, 'height_mm' => 11],
            ['type' => 'center_manager_name', 'x_mm' => 56, 'y_mm' => 163, 'width_mm' => 52, 'height_mm' => 10],
            ['type' => 'project_manager_name', 'x_mm' => 119, 'y_mm' => 163, 'width_mm' => 58, 'height_mm' => 10],
            ['type' => 'instructor_name', 'x_mm' => 185, 'y_mm' => 163, 'width_mm' => 52, 'height_mm' => 10],
            ['type' => 'barcode', 'x_mm' => 4, 'y_mm' => 159, 'width_mm' => 31, 'height_mm' => 31],
            ['type' => 'evaluation', 'x_mm' => 94, 'y_mm' => 151, 'width_mm' => 52, 'height_mm' => 8],
            ['type' => 'course_hours', 'x_mm' => 151, 'y_mm' => 151, 'width_mm' => 52, 'height_mm' => 8],
            ['type' => 'logo', 'x_mm' => 31, 'y_mm' => 8, 'width_mm' => 39, 'height_mm' => 24],
            ['type' => 'text', 'key' => 'certificate_number_label', 'x_mm' => 229, 'y_mm' => 10, 'width_mm' => 39, 'height_mm' => 7],
            ['type' => 'text', 'key' => 'certificate_intro', 'x_mm' => 55, 'y_mm' => 52, 'width_mm' => 187, 'height_mm' => 10],
            ['type' => 'text', 'key' => 'attendance_intro', 'x_mm' => 73, 'y_mm' => 82, 'width_mm' => 151, 'height_mm' => 10],
            ['type' => 'text', 'key' => 'office_manager_label', 'x_mm' => 56, 'y_mm' => 155, 'width_mm' => 52, 'height_mm' => 8],
            ['type' => 'text', 'key' => 'project_manager_label', 'x_mm' => 122, 'y_mm' => 155, 'width_mm' => 52, 'height_mm' => 8],
            ['type' => 'text', 'key' => 'instructor_label', 'x_mm' => 185, 'y_mm' => 155, 'width_mm' => 52, 'height_mm' => 8],
        ];

        return collect($fields)->keyBy(fn (array $field): string => $this->identity($field))->all();
    }
};
