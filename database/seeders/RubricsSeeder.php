<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EvaluationType;
use App\Models\EvaluationRubric;
use Illuminate\Database\Seeder;

class RubricsSeeder extends Seeder
{
    public function run(): void
    {
        $criteria = [
            ['A', 'Technical Competence', 'A1', 'Core Technical Skills & Domain Knowledge', 20.00, 1],
            ['A', 'Technical Competence', 'A2', 'Quality & Accuracy of Work Produced', 20.00, 2],
            ['B', 'Professionalism & Soft Skills', 'B1', 'Attendance, Punctuality & Work Ethics', 15.00, 3],
            ['B', 'Professionalism & Soft Skills', 'B2', 'Compliance with Safety & Confidentiality Policies', 15.00, 4],
            ['C', 'Initiative, Problem Solving & Communication', 'C1', 'Problem Solving & Self-Directed Learning', 15.00, 5],
            ['C', 'Initiative, Problem Solving & Communication', 'C2', 'Teamwork, Reporting & Communication', 15.00, 6],
        ];

        foreach ([EvaluationType::Eval1, EvaluationType::Eval2] as $evalType) {
            $prefix = $evalType === EvaluationType::Eval1 ? 'E1' : 'E2';
            foreach ($criteria as [$section, $sectionTitle, $code, $label, $weight, $order]) {
                EvaluationRubric::query()->updateOrCreate(
                    [
                        'semester_id' => null,
                        'eval_type' => $evalType->value,
                        'criterion_code' => "{$prefix}_{$code}",
                    ],
                    [
                        'section_code' => $section,
                        'section_title' => $sectionTitle,
                        'criterion_label' => $label,
                        'description' => '1=Poor, 2=Below Expectations, 3=Meets Expectations, 4=Good, 5=Excellent',
                        'max_score' => 5.00,
                        'weight_percent' => $weight,
                        'sort_order' => $order,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
