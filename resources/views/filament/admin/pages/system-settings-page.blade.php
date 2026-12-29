<x-filament-panels::page>
    <div class="max-w-2xl bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
        <div>
            <h2 class="text-base font-semibold">Smart Internship Recommender Weights</h2>
            <p class="text-xs text-gray-500">All 6 weights must be non-negative and sum strictly to <strong>100%</strong>. Saving flushes cached Fit Scores immediately.</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
            @foreach([
                ['programme', 'Programme (%)'],
                ['skills_exact', 'Exact Skills (%)'],
                ['cgpa', 'CGPA (%)'],
                ['semantic', 'Semantic AI (%)'],
                ['alumni', 'Alumni Signal (%)'],
                ['location_mode', 'Location / Mode (%)'],
            ] as [$field, $label])
                <label class="block">
                    <span class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $label }}</span>
                    <input type="number" min="0" max="100" wire:model="{{ $field }}"
                           class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-700 px-3 py-2 text-sm">
                </label>
            @endforeach
        </div>

        <div class="flex items-center justify-between pt-2">
            <span class="text-xs font-semibold">
                Current Sum: {{ (int)$programme + (int)$skills_exact + (int)$cgpa + (int)$semantic + (int)$alumni + (int)$location_mode }}%
            </span>
            <button wire:click="saveWeights" type="button"
                    class="rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2">
                Save Weights &amp; Flush Cache
            </button>
        </div>
    </div>

    <div class="max-w-2xl bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4 mt-6">
        <div>
            <h2 class="text-base font-semibold">Application PIC Reminder Cooldown</h2>
            <p class="text-xs text-gray-500">Controls how frequently students can click <strong>Notify PIC</strong> on pending applications to prevent email spam.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <label class="block">
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Cooldown Between Reminders (Hours)</span>
                <input type="number" min="1" max="720" wire:model="pic_cooldown_hours"
                       class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-700 px-3 py-2 text-sm">
            </label>
            <label class="block">
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Max Reminders per Application</span>
                <input type="number" min="1" max="20" wire:model="pic_max_reminders"
                       class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-700 px-3 py-2 text-sm">
            </label>
        </div>

        <div class="flex justify-end pt-2">
            <button wire:click="savePicNotifyPolicy" type="button"
                    class="rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold px-4 py-2">
                Save Reminder Policy
            </button>
        </div>
    </div>
</x-filament-panels::page>
