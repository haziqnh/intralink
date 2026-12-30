<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Services\AI\PolicyRagService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class PolicyChatbotWidget extends Component
{
    public bool $isFullPage = false;

    public bool $isOpen = false;

    public string $question = '';

    /** @var list<array{role: string, text: string, citations?: list<array<string, string>>, mode?: string, refused?: bool}> */
    public array $messages = [];

    public function mount(bool $isFullPage = false): void
    {
        $this->isFullPage = $isFullPage;
        $this->isOpen = $isFullPage;
    }

    public function ask(PolicyRagService $rag): void
    {
        $trimmed = trim($this->question);
        if ($trimmed === '') {
            return;
        }

        $key = 'policy-chat:'.auth('web')->id();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->messages[] = [
                'role' => 'assistant',
                'text' => 'Rate limit reached (20 questions per 10 minutes). Please try again shortly.',
                'refused' => true,
            ];

            return;
        }
        RateLimiter::hit($key, 600);

        $this->messages[] = ['role' => 'user', 'text' => $trimmed];
        $this->question = '';

        $result = $rag->answer($trimmed);

        $this->messages[] = [
            'role' => 'assistant',
            'text' => $result['answer'],
            'citations' => $result['citations'],
            'mode' => $result['mode'],
            'refused' => $result['refused'],
        ];
    }

    public function render(): View
    {
        return view('livewire.student.policy-chatbot-widget');
    }
}
