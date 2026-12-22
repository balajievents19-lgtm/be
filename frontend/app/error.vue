<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{
  error: NuxtError
}>()

const { data: settings } = useSettings()

const statusCode = computed(() => Number(props.error?.statusCode || 500))
const title = computed(() => statusCode.value === 404 ? 'Page not found' : 'Something went wrong')
const message = computed(() => {
  if (statusCode.value === 404) {
    return 'The page you requested is not available. Use the links below to continue browsing Balaji Royal Events.'
  }

  return 'This page could not be loaded right now. Please try again or return to the homepage.'
})

useSeoMeta({
  title: `${title.value} | Balaji Royal Events`,
  robots: 'noindex, nofollow'
})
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
    <main
      id="main-content"
      class="py-16"
    >
      <UContainer class="mx-auto max-w-[800px] text-center">
        <p class="m-0 text-sm font-semibold tracking-[0.2em] text-brand-500 uppercase">
          {{ statusCode }}
        </p>
        <h1 class="mt-3 font-['Domine',Georgia,serif] text-3xl text-[#333]">
          {{ title }}
        </h1>
        <p class="mt-4 text-base leading-7 text-[#555]">
          {{ message }}
        </p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
          <NuxtLink
            to="/"
            class="inline-block rounded-[3px] border border-solid border-brand-500 bg-brand-500 px-5 py-3 text-white no-underline hover:bg-brand-600"
          >
            Go to homepage
          </NuxtLink>
          <NuxtLink
            to="/services"
            class="inline-block rounded-[3px] border border-solid border-brand-500 px-5 py-3 text-brand-500 no-underline hover:bg-brand-500 hover:text-white"
          >
            View services
          </NuxtLink>
          <NuxtLink
            to="/contact"
            class="inline-block rounded-[3px] border border-solid border-brand-500 px-5 py-3 text-brand-500 no-underline hover:bg-brand-500 hover:text-white"
          >
            Contact us
          </NuxtLink>
        </div>
      </UContainer>
    </main>
    <HomeFooter :settings="settings" />
  </div>
</template>
