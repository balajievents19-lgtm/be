<x-filament-panels::page>
    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        @foreach ($this->getShortcuts() as $shortcut)
            <a href="{{ $shortcut['url'] }}" class="rounded-xl border border-gray-200 p-4 text-sm font-medium text-primary-600 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">
                {{ $shortcut['label'] }}
            </a>
        @endforeach
    </div>

    <p class="mb-4 text-sm text-gray-500">
        Mark who came and who left, then settle daily or monthly salary from the Salary page.
    </p>
    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($this->getStats() as $label => $value)
            <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                <div class="text-sm text-gray-500">{{ $label }}</div>
                <div class="text-2xl font-semibold">{{ $value }}</div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
