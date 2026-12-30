<script setup lang="ts">
const props = defineProps<{
  embed?: string | null
  address?: string | null
  name?: string | null
}>()

const mapQuery = computed(() => {
  const address = props.address?.trim() || ''
  if (!address) {
    return ''
  }
  const name = props.name?.trim() || 'Balaji Royal Events'
  return `${name}, ${address}`
})

const mapHtml = computed(() => {
  const embed = props.embed?.trim() || ''
  const usesPlaceId = /place_id:/i.test(embed)
  if (embed && !usesPlaceId) {
    return embed
  }
  if (!mapQuery.value) {
    return embed
  }
  return `https://maps.google.com/maps?q=${encodeURIComponent(mapQuery.value)}&z=16&output=embed`
})

const hasEmbed = computed(() => Boolean(mapHtml.value))
</script>

<template>
  <section
    v-if="hasEmbed"
    class="pb-[60px]"
    aria-label="Office location map"
  >
    <UContainer class="mx-auto max-w-[1170px]">
      <SharedSafeHtml
        :html="mapHtml"
        profile="map"
        class="contact-map overflow-hidden [&_iframe]:block [&_iframe]:h-[360px] [&_iframe]:w-full md:[&_iframe]:h-[450px]"
      />
    </UContainer>
  </section>
</template>
