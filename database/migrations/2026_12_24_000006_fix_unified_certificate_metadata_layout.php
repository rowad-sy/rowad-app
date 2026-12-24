<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('certificate_designs')->where('engine', 'unified')->orderBy('id')->each(
            function (object $design): void {
                $fields = json_decode($design->fields_config ?: '[]', true) ?: [];

                if ($this->refineFields($fields)) {
                    DB::table('certificate_designs')->where('id', $design->id)->update([
                        'fields_config' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                    ]);
                }
            }
        );

        DB::table('certificates')->whereNotNull('snapshot')->orderBy('id')->each(
            function (object $certificate): void {
                $snapshot = json_decode($certificate->snapshot ?: '[]', true) ?: [];

                if (($snapshot['template_engine'] ?? null) !== 'unified' || ! is_array($snapshot['fields_config'] ?? null)) {
                    return;
                }

                if ($this->refineFields($snapshot['fields_config'])) {
                    DB::table('certificates')->where('id', $certificate->id)->update([
                        'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                    ]);
                }
            }
        );
    }

    public function down(): void
    {
        // Keep later designer edits and already-corrected certificate snapshots intact.
    }

    private function refineFields(array &$fields): bool
    {
        $changed = false;

        foreach ($fields as &$field) {
            $type = $field['type'] ?? null;

            if ($type === 'barcode' && $this->hasDefaultBarcodeSize($field)) {
                $oldWidth = (float) $field['width_mm'];
                $oldHeight = (float) $field['height_mm'];
                $field['x_mm'] = (float) ($field['x_mm'] ?? 0) + (($oldWidth - 22) / 2);
                $field['y_mm'] = (float) ($field['y_mm'] ?? 0) + (($oldHeight - 22) / 2);
                $field['width_mm'] = 22;
                $field['height_mm'] = 22;
                $changed = true;
            }

            if ($type === 'evaluation' && $this->matchesAnyLayout($field, [
                [94, 151, 52, 8],
                [91, 141, 55, 7],
            ])) {
                $changed = $this->setLayout($field, 151, 141, 55, 7) || $changed;
            }

            if ($type === 'course_hours' && $this->matchesAnyLayout($field, [
                [151, 151, 52, 8],
                [151, 141, 55, 7],
            ])) {
                $changed = $this->setLayout($field, 91, 141, 55, 7) || $changed;
            }
        }
        unset($field);

        return $changed;
    }

    private function matchesAnyLayout(array $field, array $layouts): bool
    {
        foreach ($layouts as [$x, $y, $width, $height]) {
            if ($this->matches($field, $x, $y, $width, $height)) {
                return true;
            }
        }

        return false;
    }

    private function hasDefaultBarcodeSize(array $field): bool
    {
        $width = (float) ($field['width_mm'] ?? 0);
        $height = (float) ($field['height_mm'] ?? 0);

        return (abs($width - 29) < 0.01 && abs($height - 29) < 0.01)
            || (abs($width - 31) < 0.01 && abs($height - 31) < 0.01);
    }

    private function matches(array $field, float $x, float $y, float $width, float $height): bool
    {
        return abs((float) ($field['x_mm'] ?? -1) - $x) < 0.01
            && abs((float) ($field['y_mm'] ?? -1) - $y) < 0.01
            && abs((float) ($field['width_mm'] ?? -1) - $width) < 0.01
            && abs((float) ($field['height_mm'] ?? -1) - $height) < 0.01;
    }

    private function setLayout(array &$field, float $x, float $y, float $width, float $height): bool
    {
        $field['x_mm'] = $x;
        $field['y_mm'] = $y;
        $field['width_mm'] = $width;
        $field['height_mm'] = $height;

        return true;
    }
};
