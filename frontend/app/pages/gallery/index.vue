<script setup lang="ts">
import { galleryBreadcrumbs, galleryPageHeader } from '~/data/gallery'

const seo = usePageSeo({ type: 'gallery' })
const { data: settings } = useSettings()
await seo
</script>

<template>
  <div class="page relative bg-white text-[#333333] max-md:pt-0 md:pt-[121px]">
    <a
      href="#main-content"
      class="absolute left-[-10000px] top-auto z-[10001] h-px w-px overflow-hidden focus:left-2 focus:top-2 focus:h-auto focus:w-auto focus:overflow-visible focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:text-navy-500 focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-brand-500"
    >
      Skip to main content
    </a>

    <LayoutAppHeader />

    <main id="main-content">
      <SharedPageHeader
        :title="galleryPageHeader.title"
        :breadcrumbs="galleryBreadcrumbs"
      />

      <GalleryCategories />
      <UContainer class="mx-auto max-w-[1170px] pb-12">
        <SharedLeadCta
          heading="Like this wedding work?"
          whatsapp-message="Hello Balaji Royal Events, I saw your gallery and would like to enquire about wedding décor and planning."
        />
      </UContainer>
    </main>

    <HomeFooter :settings="settings" />
  </div>
</template>
