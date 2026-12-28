<script setup lang="ts">
const seo = usePageSeo({
  type: 'static',
  path: '/invite',
  title: 'Invite Friends',
  description: 'Invite friends and family to plan their celebration with Balaji Royal Events.'
})
const { data: settings } = useSettings()
await seo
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
        title="Invite Friends"
        :breadcrumbs="[{ label: 'Home', to: '/' }, { label: 'Invite Friends' }]"
      />
      <section class="py-16">
        <UContainer class="mx-auto max-w-[800px] text-center">
          <p class="m-0 text-base leading-7 text-[#555]">
            Know someone planning a wedding, reception, or corporate celebration in Rajasthan?
            Introduce them to Balaji Royal Events and help them start with a complimentary consultation.
          </p>
          <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            <NuxtLink
              to="/contact"
              class="inline-block rounded-[3px] border border-solid border-brand-500 bg-brand-500 px-5 py-3 text-white no-underline hover:bg-brand-600"
            >
              Share an Enquiry
            </NuxtLink>
            <a
              v-if="settings?.contact?.phone"
              :href="`tel:${settings.contact.phone.replace(/[^\d+]/g, '')}`"
              class="inline-block rounded-[3px] border border-solid border-navy-500 px-5 py-3 text-navy-500 no-underline hover:bg-navy-500 hover:text-white"
            >
              Call {{ settings.contact.phone }}
            </a>
            <a
              v-if="settings?.contact?.whatsapp"
              :href="`https://wa.me/${settings.contact.whatsapp.replace(/\D/g, '')}`"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-block rounded-[3px] bg-[#25D366] px-5 py-3 text-white no-underline hover:bg-[#1ebe5d]"
            >
              WhatsApp
            </a>
          </div>
        </UContainer>
      </section>
    </main>
    <HomeFooter :settings="settings" />
  </div>
</template>
