<script setup lang="ts">
const { data: settings } = useSettings()
const phone = computed(() => settings.value?.contact?.phone || '')
const phoneHref = computed(() => phone.value ? `tel:${phone.value.replace(/[^\d+]/g, '')}` : '')
const whatsapp = computed(() => settings.value?.contact?.whatsapp || '')
const whatsappHref = computed(() => whatsapp.value ? `https://wa.me/${whatsapp.value.replace(/\D/g, '')}` : '')
</script>

<template>
  <section
    class="bg-white py-12 pb-16 text-center"
    aria-label="Services contact"
  >
    <UContainer class="mx-auto max-w-[1170px]">
      <div class="flex flex-wrap items-center justify-center gap-3">
        <NuxtLink
          to="/contact"
          class="inline-block rounded-[3px] border border-solid border-brand-500 bg-brand-500 px-10 py-[14px] text-center text-lg leading-5 text-white shadow-[inset_0_1px_0_#e0a97f] transition-colors duration-1000 hover:border-brand-600 hover:bg-brand-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500"
        >
          Contact Us
        </NuxtLink>
        <a
          v-if="phoneHref"
          :href="phoneHref"
          class="inline-block rounded-[3px] border border-solid border-navy-500 px-8 py-[14px] text-lg leading-5 text-navy-500 no-underline hover:bg-navy-500 hover:text-white"
        >
          Call {{ phone }}
        </a>
        <a
          v-if="whatsappHref"
          :href="whatsappHref"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-block rounded-[3px] bg-[#25D366] px-8 py-[14px] text-lg leading-5 text-white no-underline hover:bg-[#1ebe5d]"
        >
          WhatsApp
        </a>
      </div>
    </UContainer>
  </section>
</template>
