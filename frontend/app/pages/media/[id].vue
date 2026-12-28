<script setup lang="ts">
import { isSafeEmbedUrl } from '~/utils/externalMedia'

const route = useRoute()
const id = computed(() => String(route.params.id || ''))

definePageMeta({
  validate: route => /^\d+$/.test(String(route.params.id || ''))
})

const seo = usePageSeo({ type: 'media-item', slug: id.value })
const { data: item, pending, failed } = await useExternalMediaItem(id.value)
const { data: settings } = useSettings()
await seo

if ((!item.value || !item.value.watch_path) && !pending.value && !failed.value) {
  throw createError({ statusCode: 404, statusMessage: 'Video not found' })
}

const canEmbed = computed(() => item.value?.mode === 'embed' && isSafeEmbedUrl(item.value.embed_url))

const breadcrumbs = computed(() => [
  { label: 'Home', to: '/' },
  { label: 'Media', to: '/media' },
  { label: item.value?.title || 'Video' }
])
</script>

<template>
  <div class="page relative bg-white text-[#333333] max-md:pt-0 md:pt-[121px]">
    <a
      href="#main-content"
      class="absolute left-[-10000px] top-auto z-[10001] h-px w-px overflow-hidden focus:left-2 focus:top-2 focus:h-auto focus:w-auto focus:overflow-visible focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:text-navy-500 focus:outline focus:outline-2 focus:outline-brand-500"
    >
      Skip to main content
    </a>
    <LayoutAppHeader />
    <main id="main-content">
      <SharedPageHeader
        :title="item?.title || 'Wedding Video'"
        :breadcrumbs="breadcrumbs"
      />
      <section class="py-12">
        <UContainer class="mx-auto max-w-[960px]">
          <p
            v-if="pending"
            class="text-center text-sm text-[#666]"
            role="status"
          >
            Loading video…
          </p>
          <p
            v-else-if="failed || !item"
            class="text-center text-sm text-[#666]"
          >
            Unable to load this video right now.
          </p>
          <article v-else>
            <div
              v-if="canEmbed && item.embed_url"
              class="relative aspect-video overflow-hidden rounded-[8px] bg-black"
            >
              <iframe
                :src="item.embed_url"
                :title="item.title"
                class="absolute inset-0 h-full w-full"
                loading="eager"
                referrerpolicy="strict-origin-when-cross-origin"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                allowfullscreen
              />
            </div>
            <img
              v-else-if="item.thumbnail"
              :src="item.thumbnail"
              :alt="item.title"
              class="mx-auto max-h-[520px] w-full object-contain"
              width="1200"
              height="675"
            >
            <p
              v-if="item.description"
              class="mt-6 mb-0 whitespace-pre-line text-base leading-7 text-[#555]"
            >
              {{ item.description }}
            </p>
            <NuxtLink
              to="/media"
              class="mt-8 inline-block text-sm text-brand-500 underline hover:text-brand-600"
            >
              Back to Media
            </NuxtLink>
          </article>
        </UContainer>
      </section>
    </main>
    <HomeFooter :settings="settings" />
  </div>
</template>
