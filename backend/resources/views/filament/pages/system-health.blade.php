<x-filament-panels::page>
    @php($health = $this->snapshot())

    <p class="mb-4 text-sm text-gray-500">
        This page shows the website application health from the server itself.
        If the public site hangs again, open this page first and read the latest Laravel log lines.
    </p>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">Checked at</div>
            <div class="text-lg font-semibold">{{ $health['checked_at'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">PHP</div>
            <div class="text-lg font-semibold">{{ $health['php'] }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">Inquiry CAPTCHA</div>
            <div class="text-lg font-semibold">{{ $health['inquiry_captcha'] ? 'On' : 'Off' }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="text-sm text-gray-500">Disk free</div>
            <div class="text-lg font-semibold">{{ $health['disk_free_mb'] !== null ? $health['disk_free_mb'].' MB' : 'Unknown' }}</div>
        </div>
    </div>

    <div class="mb-6 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <div class="text-sm text-gray-500">Last crawl check</div>
        <div class="text-lg font-semibold">{{ $health['crawl_ran_at'] ?? 'Not run yet' }}</div>
    </div>

    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <h2 class="mb-3 text-base font-semibold">Latest Laravel log</h2>
        <pre class="max-h-[28rem] overflow-auto whitespace-pre-wrap break-words rounded-lg bg-gray-950 p-4 text-xs leading-5 text-gray-100">{{ implode("\n", $health['laravel_log']) }}</pre>
    </div>
</x-filament-panels::page>
