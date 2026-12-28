<script setup lang="ts">
import { whatsappHref } from '~/utils/content'

const props = withDefaults(defineProps<{
  heading?: string
  text?: string
  whatsappMessage?: string
}>(), {
  heading: 'Plan your wedding with Balaji Royal Events',
  text: 'Call or WhatsApp for wedding planning, décor, tent, catering and entertainment in Jhunjhunu, Mandawa, Alsisar and nearby Rajasthan.',
  whatsappMessage: 'Hello Balaji Royal Events, I would like to enquire about your wedding and event services.'
})

const { data: settings } = useSettings()
const phone = computed(() => settings.value?.contact?.phone || '')
const phoneHref = computed(() => phone.value ? `tel:${phone.value.replace(/[^\d+]/g, '')}` : '')
const whatsapp = computed(() => settings.value?.contact?.whatsapp || '')
const chatHref = computed(() => whatsapp.value ? whatsappHref(whatsapp.value, props.whatsappMessage) : '')
</script>

<template>
  <section
    class="mt-10 rounded-[3px] border border-solid border-[#ececec] bg-[#fbf7f2] px-5 py-6"
    aria-label="Wedding enquiry"
  >
    <h2 class="m-0 font-['Domine',Georgia,serif] text-xl text-[#333]">
      {{ heading }}
    </h2>
    <p class="mt-3 mb-0 text-sm leading-6 text-[#555]">
      {{ text }}
    </p>
    <div class="mt-5 flex flex-wrap gap-3">
      <a
        v-if="phoneHref"
        :href="phoneHref"
        class="inline-flex min-h-11 items-center rounded-[3px] bg-navy-500 px-4 text-sm text-white no-underline hover:bg-[#1a1f38]"
      >
        Call {{ phone }}
      </a>
      <a
        v-if="chatHref"
        :href="chatHref"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex min-h-11 items-center rounded-[3px] bg-[#25D366] px-4 text-sm text-white no-underline hover:bg-[#1ebe5d]"
      >
        WhatsApp
      </a>
      <NuxtLink
        to="/contact"
        class="inline-flex min-h-11 items-center rounded-[3px] border border-solid border-brand-500 bg-brand-500 px-4 text-sm text-white no-underline hover:bg-brand-600"
      >
        Send enquiry
      </NuxtLink>
    </div>
  </section>
</template>
