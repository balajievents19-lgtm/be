<script setup lang="ts">
const props = defineProps<{
  url: string
  title: string
}>()

const encodedUrl = computed(() => encodeURIComponent(props.url))
const encodedText = computed(() => encodeURIComponent(`${props.title} ${props.url}`))

const links = computed(() => [
  { label: 'WhatsApp', href: `https://wa.me/?text=${encodedText.value}` },
  { label: 'Facebook', href: `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl.value}` },
  { label: 'LinkedIn', href: `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl.value}` },
  { label: 'X', href: `https://twitter.com/intent/tweet?url=${encodedUrl.value}&text=${encodeURIComponent(props.title)}` }
])
</script>

<template>
  <div
    class="mt-8 flex flex-wrap gap-2"
    aria-label="Share this post"
  >
    <a
      v-for="link in links"
      :key="link.label"
      :href="link.href"
      target="_blank"
      rel="noopener noreferrer"
      class="inline-block rounded-[3px] border border-solid border-[#e0a97f] px-4 py-2 text-sm text-[#333] hover:bg-[#fff7f1] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500"
    >
      {{ link.label }}
    </a>
  </div>
</template>
