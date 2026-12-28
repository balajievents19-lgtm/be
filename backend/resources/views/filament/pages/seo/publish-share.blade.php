<x-filament-panels::page>
    <p class="mb-4 text-sm text-gray-500">
        Write a blog post once. After it is published, share the same website URL on WhatsApp, Facebook, LinkedIn, and X.
        Search engines also pick up new posts from the sitemap and RSS feed.
        Facebook, Instagram, and Google Business are signed in on the official websites, but automatic posting from this admin is not connected yet. That needs a Meta app and a Google Business API login. This page does not store those passwords.
    </p>

    <div class="mb-6 flex flex-wrap gap-3">
        <a href="{{ $this->createPostUrl() }}" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-500">
            Write a new post
        </a>
        <a href="{{ $this->rssUrl() }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200">
            Open RSS feed
        </a>
    </div>

    <div class="space-y-4">
        @forelse ($this->getPosts() as $post)
            <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <a href="{{ $post['url'] }}" target="_blank" rel="noopener noreferrer" class="font-medium text-primary-600 hover:underline">
                        {{ $post['title'] }}
                    </a>
                    <a href="{{ $post['edit'] }}" class="text-sm text-gray-500 hover:underline">Edit post</a>
                </div>
                <p class="mb-3 break-all text-xs text-gray-500">{{ $post['url'] }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($post['links'] as $label => $href)
                        <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" class="rounded-md border border-gray-300 px-3 py-1 text-sm hover:bg-gray-50 dark:border-gray-600">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">No published posts yet. Write a post, publish it, then share it from here.</p>
        @endforelse
    </div>
</x-filament-panels::page>
