<x-filament-panels::page>
    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($this->getStats() as $label => $value)
            <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                <div class="text-sm text-gray-500">{{ str($label)->replace('_', ' ')->title() }}</div>
                <div class="text-2xl font-semibold">{{ $value }}</div>
            </div>
        @endforeach
    </div>
    <p class="mt-6 text-sm text-gray-600 dark:text-gray-300">
        WhatsApp messages use a manual wa.me fallback. A message is marked sent only after staff confirm it.
        ID proof files stay on private storage and are never published on the public website.
    </p>
</x-filament-panels::page>
