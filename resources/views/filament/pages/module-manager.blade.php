<x-filament-panels::page>
    @php
        $groups = $this->groups;
    @endphp

    <div class="space-y-6">
        {{-- Group Tabs --}}
        <div class="flex flex-wrap gap-2 border-b border-gray-200 dark:border-gray-700 pb-3">
            @foreach ($groups as $groupKey => $groupData)
                <button
                    type="button"
                    wire:click="setTab('{{ $groupKey }}')"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $activeTab === $groupKey ? 'bg-primary-600 text-white shadow-sm' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-50' }}"
                >
                    {{ $groupData['label'] }}
                    <span class="ml-1.5 text-xs opacity-80">({{ count($groupData['items']) }})</span>
                </button>
            @endforeach
        </div>

        {{-- Module Cards Grid --}}
        @php
            $items = $groups[$activeTab]['items'] ?? [];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($items as $item)
                <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-5 flex flex-col justify-between shadow-sm">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-gray-950 dark:text-white">
                                    {{ $item['name'] }}
                                </h3>
                                <p class="text-xs font-mono text-gray-500 dark:text-gray-400">
                                    key: {{ $item['key'] }}
                                </p>
                            </div>

                            <button
                                type="button"
                                wire:click="toggleModule('{{ $item['key'] }}')"
                                @class([
                                    'px-3 py-1 rounded-full text-xs font-bold tracking-wide transition',
                                    'bg-emerald-600 text-white hover:bg-emerald-700' => $item['is_enabled'],
                                    'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300' => ! $item['is_enabled'],
                                ])
                            >
                                {{ $item['is_enabled'] ? 'ON' : 'OFF' }}
                            </button>
                        </div>

                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                            {{ $item['description'] }}
                        </p>

                        @if (! empty($item['fallback_note']))
                            <p class="text-xs rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 px-3 py-2 border border-amber-200/70 dark:border-amber-800/50">
                                <strong>Fallback when OFF:</strong> {{ $item['fallback_note'] }}
                            </p>
                        @endif

                        <div class="flex flex-wrap gap-2 text-xs">
                            @if ($item['has_mode'])
                                <span class="px-2 py-0.5 rounded bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 font-medium">
                                    Mode: {{ strtoupper($item['mode']) }}
                                </span>
                            @endif

                            @if ($item['env_locked'])
                                <span class="px-2 py-0.5 rounded bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 font-medium">
                                    .env Locked
                                </span>
                            @endif

                            @if ($item['last_test_status'])
                                <span class="px-2 py-0.5 rounded {{ $item['last_test_status'] === 'ready' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' }} font-medium">
                                    {{ ucfirst($item['last_test_status']) }} ({{ $item['last_tested_at'] }})
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                        @if (count($item['fields']) > 0 || $item['has_mode'])
                            <button
                                type="button"
                                wire:click="openConfigure('{{ $item['key'] }}')"
                                class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-gray-900 dark:bg-white text-white dark:text-gray-900 hover:opacity-90 transition"
                            >
                                Configure
                            </button>
                            <button
                                type="button"
                                wire:click="testModule('{{ $item['key'] }}')"
                                class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition"
                            >
                                Test Readiness
                            </button>
                        @else
                            <span class="text-xs text-gray-400">Toggle only — no extra keys needed</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Inline Configuration Panel Modal --}}
    @if ($editingKey)
        @php
            $def = config("zapitees_modules.modules.{$editingKey}");
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-sm p-4">
            <div class="w-full max-w-xl rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-gray-950 dark:text-white">{{ $def['name'] ?? $editingKey }}</h3>
                        <p class="text-xs text-gray-500">All secret values are encrypted at rest before saving to MySQL.</p>
                    </div>
                    <button type="button" wire:click="closeConfigure" class="text-gray-400 hover:text-gray-700 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit.prevent="saveConfiguration" class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                    <div class="flex items-center justify-between rounded-lg bg-gray-50 dark:bg-gray-800 p-3">
                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">Enable Module</span>
                        <input type="checkbox" wire:model="editingEnabled" class="h-5 w-5 rounded text-primary-600" />
                    </div>

                    @if ($def['has_mode'] ?? false)
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1">Environment Mode</label>
                            <select wire:model="editingMode" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                                <option value="sandbox">Sandbox / Test</option>
                                <option value="live">Live / Production</option>
                            </select>
                        </div>
                    @endif

                    @foreach (($def['fields'] ?? []) as $fieldKey => $meta)
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1">
                                {{ $meta['label'] }}
                                @if (($meta['secret'] ?? false) && ($secretFlags[$fieldKey] ?? false))
                                    <span class="ml-2 text-emerald-600 normal-case font-medium">(Saved & Encrypted — leave blank to keep)</span>
                                @endif
                            </label>

                            @if (($meta['type'] ?? 'text') === 'select')
                                <select wire:model="formData.{{ $fieldKey }}" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                                    @foreach (($meta['options'] ?? []) as $optVal => $optLabel)
                                        <option value="{{ $optVal }}">{{ $optLabel }}</option>
                                    @endforeach
                                </select>
                            @elseif (($meta['type'] ?? 'text') === 'toggle')
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" wire:model="formData.{{ $fieldKey }}" class="rounded text-primary-600" />
                                    <span>Enabled</span>
                                </label>
                            @elseif (($meta['type'] ?? 'text') === 'textarea')
                                <textarea wire:model="formData.{{ $fieldKey }}" rows="3" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm"></textarea>
                            @elseif (($meta['type'] ?? 'text') === 'secret')
                                <input type="password" wire:model="formData.{{ $fieldKey }}" placeholder="{{ ($secretFlags[$fieldKey] ?? false) ? '•••••••• (unchanged if blank)' : ($meta['placeholder'] ?? '') }}" autocomplete="new-password" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                            @else
                                <input type="{{ ($meta['type'] ?? 'text') === 'number' ? 'number' : 'text' }}" wire:model="formData.{{ $fieldKey }}" placeholder="{{ $meta['placeholder'] ?? '' }}" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                            @endif
                        </div>
                    @endforeach

                    <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3">
                        <button type="button" wire:click="closeConfigure" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-sm font-medium">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-primary-600 text-white text-sm font-semibold hover:bg-primary-700">Save & Validate</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
