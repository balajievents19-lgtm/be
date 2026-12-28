<x-filament-panels::page>
    <p class="mb-4 text-sm text-gray-500">
        Simple accounts view of money received, money paid, customer dues, vendor dues, and this month’s unpaid wages.
    </p>
    <div class="grid gap-4 md:grid-cols-4">
        @foreach ($this->getSheet() as $label => $value)
            <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                <div class="text-sm text-gray-500">{{ $label }}</div>
                <div class="text-2xl font-semibold">{{ $value }}</div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
