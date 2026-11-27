<?php

namespace Database\Seeders;

use App\Models\Admin\MonthlyReports\MonthlyReportTemplate;
use Illuminate\Database\Seeder;

class MonthlyReportTemplatesSeeder extends Seeder
{
    /*
    * Seeder قالب التقارير الشهرية المستقل — من ملف "نموذج تقرير مشروع.docx".
    * يُشغَّل بأمر: php artisan db:seed --class=MonthlyReportTemplatesSeeder
    * إعادة التشغيل تحدّث القالب (updateOrCreate) دون حذف التقارير الموجودة.
    */
    public function run(): void
    {
        $templates = $this->templates();

        foreach ($templates as $data) {
            $key = $data['key'];

            if (isset(self::DEFAULT_PAGES[$key])) {
                $data['default_page_count'] = self::DEFAULT_PAGES[$key];
            }

            if (isset(self::SECTION_PAGES[$key])) {
                $mapping = self::SECTION_PAGES[$key];
                $maxPage = $data['default_page_count'] ?? 1;

                foreach ($data['json_definition']['sections'] as $i => $section) {
                    $section['page'] = $mapping[$section['key']] ?? 1;
                    $section['page'] = max(1, min((int) $section['page'], $maxPage));
                    $data['json_definition']['sections'][$i] = $section;
                }
            }

            MonthlyReportTemplate::updateOrCreate(
                ['key' => $data['key']],
                $data
            );
            fwrite(STDOUT, "Monthly report template: {$data['key']} ({$data['title_ar']}) — ready.\n");
        }
    }

    /*
     * عدد الصفحات الافتراضي للتقرير الشهري (9).
     */
    private const DEFAULT_PAGES = [
        'monthly-project-report' => 9,
    ];

    /*
     * توزيع الأقسام على الصفحات مطابِقاً للنموذج المحدث.
     */
    private const SECTION_PAGES = [
        'monthly-project-report' => [
            'exec_summary' => 1, 'target_groups' => 1,
            'achievements' => 2, 'challenges' => 2, 'admin_support' => 2,
            'locations' => 3,
            'activities' => 4, 'activities_summary' => 4,
            'kpis' => 5,
            'risks' => 6,
            'general_challenges' => 7,
            'lessons' => 8,
            'annexes' => 9,
        ],
    ];

    private function templates(): array
    {
        return [
            [
                'key' => 'monthly-project-report',
                'title_ar' => 'نموذج تقرير المشروع الشهري',
                'slug' => 'monthly-project-report',
                'version' => 1,
                'is_active' => true,
                'json_definition' => [
                    'header_meta' => [
                        'تقرير شهري — يُعدّه مدير المشروع ويُراجع من إدارة المشاريع قبل الاعتماد.',
                    ],
                    'sections' => [
                        [
                            'key' => 'exec_summary',
                            'title' => '1 - الملخص التنفيذي والمؤشرات الشهرية',
                            'type' => 'table',
                            'assignee_role' => 'مدير المشروع',
                            'columns' => ['المؤشر', 'الرقم', 'اسم المكتب', 'تعريف مختصر / ملاحظة'],
                            'default_rows' => [
                                ['عدد المستفيدين الفعليين', 'جديد', 'جديد', 'نكتب جنس المستفيدين - ملاحظات'],
                                ['عدد وأسماء الأنشطة الفاعلة', '', '', 'أسماء الأنشطة الفاعلة'],
                                ['عدد وأسماء الأنشطة المجمدة', '', '', 'أسماء الأنشطة الغير فاعلة'],
                                ['عدد الموظفين ضمن المشروع', '', '', 'توصيف الموظفين الموجودين'],
                            ],
                        ],
                        [
                            'key' => 'target_groups',
                            'title' => 'الفئات المستهدفة',
                            'type' => 'table',
                            'columns' => ['الفئة المستهدفة', 'ملاحظات وتفاصيل'],
                            'default_rows' => [
                                ['الطلاب / المستفيدون الأساسيون', ''],
                                ['الكوادر التعليمية / الإدارية', ''],
                            ],
                        ],
                        [
                            'key' => 'achievements',
                            'title' => '2 - أبرز الإنجازات الشهرية',
                            'type' => 'table',
                            'columns' => ['أبرز الإنجازات الشهرية'],
                        ],
                        [
                            'key' => 'challenges',
                            'title' => 'أبرز التحديات',
                            'type' => 'table',
                            'columns' => ['أبرز التحديات'],
                        ],
                        [
                            'key' => 'admin_support',
                            'title' => 'الدعم المطلوب من الإدارة',
                            'type' => 'table',
                            'columns' => ['الدعم المطلوب من الإدارة'],
                        ],
                        [
                            'key' => 'locations',
                            'title' => '3 - مواقع التنفيذ',
                            'type' => 'table',
                            'columns' => ['الموقع / المجتمع', 'نوع الخدمة', 'عدد المستفيدين', 'مخاطر الوصول', 'ملاحظات'],
                        ],
                        [
                            'key' => 'activities',
                            'title' => '4 - عملية التقدم في إنجاز الأنشطة',
                            'type' => 'table',
                            'columns' => ['اسم المكتب', 'اسم النشاط', 'حالة النشاط', 'الفعاليات الموجودة ضمن النشاط', 'نسبة الإنجاز', 'ملاحظات'],
                        ],
                        [
                            'key' => 'activities_summary',
                            'title' => 'ملخص نشاطات الشهر',
                            'type' => 'paragraph',
                        ],
                        [
                            'key' => 'kpis',
                            'title' => '5 - مؤشرات الأداء KPIs',
                            'type' => 'table',
                            'columns' => ['مؤشر المخرجات', 'مؤشر النتائج', 'نسبة تحقيق المستهدف', 'مقارنة بالفترة السابقة', 'تحليل الأداء'],
                        ],
                        [
                            'key' => 'risks',
                            'title' => '6 - إدارة المخاطر',
                            'type' => 'table',
                            'columns' => ['المخاطر الحالية', 'مستوى الخطورة', 'أثرها على التنفيذ', 'إجراءات التخفيف', 'المخاطر الجديدة'],
                        ],
                        [
                            'key' => 'general_challenges',
                            'title' => '7 - التحديات العامة',
                            'type' => 'table',
                            'columns' => ['تحديات التنفيذ', 'تحديات الأمن والوصول', 'تحديات الموارد البشرية', 'تحديات المشتريات'],
                        ],
                        [
                            'key' => 'lessons',
                            'title' => '8 - الدروس المستفادة وقصص النجاح والتوصيات والقرارات المطلوبة',
                            'type' => 'key_value_table',
                            'fields' => ['الدروس المستفادة', 'قصص النجاح', 'التوصيات', 'القرارات المطلوبة'],
                        ],
                        [
                            'key' => 'annexes',
                            'title' => '9 - الملاحق المطلوبة مع التقرير الشهري',
                            'type' => 'annex_uploads',
                            'items' => [
                                'قائمة المستفيدين أو أرقامها المرجعية حسب سياسة الخصوصية - IT',
                                'محاضر اجتماعات المجتمع أو الشركاء – لجين و مدير المكتب',
                                'كشوف الحضور والتدريبات للكادر – موارد بشرية',
                                'سجل الشكاوى الشهري بصيغة مجمعة دون بيانات شخصية – اماني',
                                'سجل الأصول والمشتريات الجديدة – مصطفى',
                                'خطة الشهر القادم وخطة الحركة – مدير المشروع',
                                'خطة الشهر الاعلامية – مدير المشروع',
                                'أي تقييم احتياج أو مسح رضا منفذ خلال الشهر خاص بالمشروع – اماني',
                                'موافقات أو تراخيص أو مراسلات رسمية مهمة – نجيب – مدير المكتب – لجين',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
