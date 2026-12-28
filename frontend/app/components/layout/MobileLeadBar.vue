<script setup lang="ts">
import { whatsappHref } from '~/utils/content'

const { data: settings } = useSettings()
const phone = computed(() => settings.value?.contact?.phone || '')
const phoneHref = computed(() => phone.value ? `tel:${phone.value.replace(/[^\d+]/g, '')}` : '')
const whatsapp = computed(() => settings.value?.contact?.whatsapp || '')
const chatHref = computed(() => whatsapp.value
  ? whatsappHref(whatsapp.value, 'Hello Balaji Royal Events, I would like to enquire about your wedding and event services.')
  : '')
</script>

<template>
  <div
    v-if="phoneHref || chatHref"
    class="fixed inset-x-0 bottom-0 z-[95] border-t border-[#e6e6e6] bg-white/95 px-3 py-2 shadow-[0_-4px_16px_rgba(0,0,0,0.08)] backdrop-blur md:hidden"
    style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom))"
  >
    <div class="mx-auto flex max-w-[1170px] gap-2">
      <a
        v-if="phoneHref"
        :href="phoneHref"
        class="flex h-11 flex-1 items-center justify-center rounded-[3px] bg-navy-500 text-sm font-semibold text-white no-underline"
      >
        Call
      </a>
      <a
        v-if="chatHref"
        :href="chatHref"
        target="_blank"
        rel="noopener noreferrer"
        class="flex h-11 flex-1 items-center justify-center rounded-[3px] bg-[#25D366] text-sm font-semibold text-white no-underline"
      >
        WhatsApp
      </a>
      <NuxtLink
        to="/contact"
        class="flex h-11 flex-1 items-center justify-center rounded-[3px] bg-brand-500 text-sm font-semibold text-white no-underline"
      >
        Enquire
      </NuxtLink>
    </div>
  </div>
</template>
