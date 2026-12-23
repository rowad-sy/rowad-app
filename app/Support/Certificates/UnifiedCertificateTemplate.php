<?php

namespace App\Support\Certificates;

final class UnifiedCertificateTemplate
{
    public static function fields(): array
    {
        return [
            self::field(1, 'certificate_number', 229, 27, 39, 7, 9, 700),
            self::field(2, 'student_name', 65, 69, 167, 12, 22, 700, '#ff762f'),
            self::field(3, 'course_name', 91, 94, 115, 11, 18, 700),
            self::field(4, 'project_name', 61, 107, 175, 9, 13, 700),
            self::field(5, 'course_dates', 72, 119, 153, 8, 12, 700),
            self::field(6, 'center_sentence', 61, 130, 175, 9, 13, 700),
            self::field(7, 'center_manager_name', 56, 161, 52, 9, 13, 400),
            self::field(8, 'project_manager_name', 119, 161, 58, 9, 13, 400),
            self::field(9, 'instructor_name', 185, 161, 52, 9, 13, 400),
            self::field(10, 'barcode', 6, 163, 29, 29, 10, 400),
            self::field(11, 'evaluation', 91, 141, 55, 7, 10, 500),
            self::field(12, 'course_hours', 151, 141, 55, 7, 10, 500),
            self::field(13, 'logo', 31, 14, 42, 22, 10, 400),
            self::textField(14, 'certificate_number_label', 229, 20, 39, 6, 11, 'رقم الشهادة', 'Certificate No.'),
            self::textField(15, 'certificate_intro', 55, 56, 187, 9, 17, 'تشهد مؤسسة الرواد للتعاون والتنمية بأن المتدرّب/ة', 'Al-Rowad Foundation for Cooperation and Development certifies that'),
            self::textField(16, 'attendance_intro', 73, 83, 151, 8, 15, 'قد أتمّ/ت حضور دورة تدريبية في مجال', 'has successfully attended a training course in'),
            self::textField(17, 'office_manager_label', 56, 153, 52, 7, 12, 'مدير المكتب', 'Office Manager', 400),
            self::textField(18, 'project_manager_label', 122, 153, 52, 7, 12, 'مدير المشروع', 'Project Manager', 400),
            self::textField(19, 'instructor_label', 185, 153, 52, 7, 12, 'المدرب', 'Instructor', 400),
        ];
    }

    public static function signatures(): array
    {
        return [
            ['id' => 1, 'dynamic' => 'center_manager', 'x_mm' => 51, 'y_mm' => 170, 'width_mm' => 61, 'height_mm' => 18],
            ['id' => 2, 'dynamic' => 'project_manager', 'x_mm' => 118, 'y_mm' => 170, 'width_mm' => 61, 'height_mm' => 18],
            ['id' => 3, 'dynamic' => 'instructor', 'x_mm' => 184, 'y_mm' => 170, 'width_mm' => 61, 'height_mm' => 18],
        ];
    }

    private static function field(
        int $id,
        string $type,
        float $x,
        float $y,
        float $width,
        float $height,
        float $fontSize,
        int $fontWeight,
        string $color = '#202020',
    ): array {
        return [
            'id' => $id,
            'type' => $type,
            'label' => '',
            'x_mm' => $x,
            'y_mm' => $y,
            'width_mm' => $width,
            'height_mm' => $height,
            'font_size' => $fontSize,
            'font_weight' => $fontWeight,
            'color' => $color,
            'align' => 'center',
        ];
    }

    private static function textField(
        int $id,
        string $key,
        float $x,
        float $y,
        float $width,
        float $height,
        float $fontSize,
        string $labelAr,
        string $labelEn,
        int $fontWeight = 700,
    ): array {
        return array_merge(self::field($id, 'text', $x, $y, $width, $height, $fontSize, $fontWeight), [
            'key' => $key,
            'label' => $labelAr,
            'label_ar' => $labelAr,
            'label_en' => $labelEn,
        ]);
    }
}
