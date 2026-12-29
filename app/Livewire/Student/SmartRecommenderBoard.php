<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Services\Recommender\RecommendationCacheService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class SmartRecommenderBoard extends Component
{
    public string $filterType = 'ALL'; // ALL, OPENING, COMPANY_FALLBACK

    public bool $eligibleOnly = false;

    public string $search = '';

    public ?string $expandedKey = null;

    public function toggleBreakdown(string $key): void
    {
        $this->expandedKey = $this->expandedKey === $key ? null : $key;
    }

    public function render(RecommendationCacheService $recommender): View
    {
        $student = auth('web')->user()->studentProfile()
            ->with(['programme.institute', 'semester', 'skills'])
            ->firstOrFail();

        $all = $recommender->getRankedForStudent($student);

        $filtered = $all->filter(function (array $item): bool {
            if ($this->filterType !== 'ALL' && $item['target_type'] !== $this->filterType) {
                return false;
            }
            if ($this->eligibleOnly && empty($item['hard_constraints']['eligible'])) {
                return false;
            }
            if ($this->search !== '') {
                $haystack = strtolower($item['company_name'].' '.$item['title'].' '.$item['city'].' '.$item['state']);
                if (! str_contains($haystack, strtolower($this->search))) {
                    return false;
                }
            }

            return true;
        })->values();

        return view('livewire.student.smart-recommender-board', [
            'student' => $student,
            'weights' => $recommender->currentWeights(),
            'items' => $filtered,
            'totalCount' => $all->count(),
            'fallbackCount' => $all->where('target_type', 'COMPANY_FALLBACK')->count(),
            'hasDegraded' => $all->contains(fn (array $i): bool => ! empty($i['hard_constraints']['semantic_degraded'])),
        ]);
    }
}
