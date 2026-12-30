<x-filament-panels::page>
    <div style="display: grid; gap: 1.5rem; max-width: 48rem;">
        <x-filament::section
            heading="Smart Internship Recommender Weights"
            description="All 6 weights must be non-negative and sum strictly to 100%. Saving flushes cached Fit Scores immediately."
        >
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 1rem;">
                @foreach([
                    ['programme', 'Programme (%)'],
                    ['skills_exact', 'Exact Skills (%)'],
                    ['cgpa', 'CGPA (%)'],
                    ['semantic', 'Semantic AI (%)'],
                    ['alumni', 'Alumni Signal (%)'],
                    ['location_mode', 'Location / Mode (%)'],
                ] as [$field, $label])
                    <div style="display: flex; flex-direction: column; gap: 0.375rem;">
                        <label for="weight-{{ $field }}" style="font-size: 0.875rem; font-weight: 500;">
                            {{ $label }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                id="weight-{{ $field }}"
                                type="number"
                                min="0"
                                max="100"
                                wire:model.live="{{ $field }}"
                            />
                        </x-filament::input.wrapper>
                    </div>
                @endforeach
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-top: 1.25rem;">
                <span style="font-size: 0.875rem; font-weight: 600;">
                    Current Sum: {{ (int)$programme + (int)$skills_exact + (int)$cgpa + (int)$semantic + (int)$alumni + (int)$location_mode }}%
                </span>
                <x-filament::button wire:click="saveWeights" color="primary">
                    Save Weights &amp; Flush Cache
                </x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section
            heading="Application PIC Reminder Cooldown"
            description="Controls how frequently students can click Notify PIC on pending applications to prevent email spam."
        >
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem;">
                <div style="display: flex; flex-direction: column; gap: 0.375rem;">
                    <label for="pic-cooldown-hours" style="font-size: 0.875rem; font-weight: 500;">
                        Cooldown Between Reminders (Hours)
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input
                            id="pic-cooldown-hours"
                            type="number"
                            min="1"
                            max="720"
                            wire:model="pic_cooldown_hours"
                        />
                    </x-filament::input.wrapper>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.375rem;">
                    <label for="pic-max-reminders" style="font-size: 0.875rem; font-weight: 500;">
                        Max Reminders per Application
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input
                            id="pic-max-reminders"
                            type="number"
                            min="1"
                            max="20"
                            wire:model="pic_max_reminders"
                        />
                    </x-filament::input.wrapper>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; margin-top: 1.25rem;">
                <x-filament::button wire:click="savePicNotifyPolicy" color="warning">
                    Save Reminder Policy
                </x-filament::button>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
