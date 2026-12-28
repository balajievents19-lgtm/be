<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Swiper, SwiperSlide } from 'swiper/vue'
import { A11y, Autoplay, EffectFade, Keyboard, Navigation } from 'swiper/modules'
import HeroSearch from '~/components/home/HeroSearch.vue'
import type { HeroSlide } from '~/types/home'

import 'swiper/css'
import 'swiper/css/effect-fade'
import 'swiper/css/navigation'

const props = withDefaults(defineProps<{
  slides?: HeroSlide[]
  pending?: boolean
  failed?: boolean
}>(), {
  slides: () => [],
  pending: false,
  failed: false
})

const { data: settings } = useSettings()
const heroSearchEnabled = computed(() => settings.value?.hero_search?.enabled !== false)
const heroPhone = computed(() => settings.value?.contact?.phone || '')
const heroPhoneHref = computed(() => heroPhone.value ? `tel:${heroPhone.value.replace(/[^\d+]/g, '')}` : '')
const heroWhatsappHref = computed(() => {
  const digits = (settings.value?.contact?.whatsapp || '').replace(/\D/g, '')
  return digits ? `https://wa.me/${digits}` : ''
})

const heroSrcWithWidth = (slide: HeroSlide, width: 800 | 1280): string => {
  const url = slide.mobile_image || slide.desktop_image
  if (!url || !url.includes('/protected-media/')) {
    return url
  }

  return `${url}${url.includes('?') ? '&' : '?'}w=${width}`
}

const heroPhoneSrc = (slide: HeroSlide): string => heroSrcWithWidth(slide, 800)
const heroTabletSrc = (slide: HeroSlide): string => heroSrcWithWidth(slide, 1280)

const lcpPreloadLinks = computed(() => {
  const slide = props.slides[0]
  if (!slide || slide.video_url) {
    return [] as Array<{
      rel: 'preload'
      as: 'image'
      href: string
      media: string
      fetchpriority: 'high'
    }>
  }

  const links: Array<{
    rel: 'preload'
    as: 'image'
    href: string
    media: string
    fetchpriority: 'high'
  }> = []
  const phoneSrc = heroPhoneSrc(slide)
  const tabletSrc = heroTabletSrc(slide)
  if (phoneSrc) {
    links.push({
      rel: 'preload',
      as: 'image',
      href: phoneSrc,
      media: '(max-width: 767px)',
      fetchpriority: 'high'
    })
  }
  if (tabletSrc) {
    links.push({
      rel: 'preload',
      as: 'image',
      href: tabletSrc,
      media: '(min-width: 768px) and (max-width: 991px)',
      fetchpriority: 'high'
    })
  }
  if (slide.desktop_image) {
    links.push({
      rel: 'preload',
      as: 'image',
      href: slide.desktop_image,
      media: phoneSrc || tabletSrc ? '(min-width: 992px)' : 'all',
      fetchpriority: 'high'
    })
  }

  return links
})

useHead(() => ({
  link: lcpPreloadLinks.value
}))

const modules = [A11y, Autoplay, EffectFade, Keyboard, Navigation]
const prefersReducedMotion = ref(false)
const swiperActive = useSwiperAfterHydrate()
const swiperRef = ref<{ slideNext: () => void, slidePrev: () => void } | null>(null)
const firstSlide = computed(() => props.slides[0] ?? null)

const overlayStyleFor = (opacity: number | null | undefined) => {
  const value = Math.min(100, Math.max(0, Number(opacity ?? 35))) / 100
  return { backgroundColor: `rgba(0, 0, 0, ${value})` }
}

let mediaQuery: MediaQueryList | undefined

const updateReducedMotionPreference = () => {
  prefersReducedMotion.value = mediaQuery?.matches ?? false
}

const onSwiper = (swiper: { slideNext: () => void, slidePrev: () => void }) => {
  swiperRef.value = swiper
}

const goNext = () => {
  swiperRef.value?.slideNext()
}

const goPrev = () => {
  swiperRef.value?.slidePrev()
}

onMounted(() => {
  mediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)')
  updateReducedMotionPreference()
  mediaQuery.addEventListener('change', updateReducedMotionPreference)
})

onUnmounted(() => {
  mediaQuery?.removeEventListener('change', updateReducedMotionPreference)
})
</script>

<template>
  <section
    class="banner relative isolate block w-full overflow-hidden bg-[#1a1a2e]"
    aria-label="Featured events"
  >
    <div
      class="pointer-events-none absolute inset-0 z-0"
      aria-hidden="true"
    >
      <p
        v-if="pending && !slides.length"
        class="flex h-full items-center justify-center text-sm text-white/70"
        role="status"
      >
        Loading…
      </p>

      <p
        v-else-if="failed && !slides.length"
        class="flex h-full items-center justify-center text-sm text-white/70"
        role="alert"
      >
        Unable to load slides.
      </p>

      <div
        v-else-if="slides.length && !swiperActive && firstSlide"
        class="h-full w-full"
      >
        <div class="relative h-full min-h-full w-full overflow-hidden">
          <video
            v-if="firstSlide.video_url"
            :src="firstSlide.video_url"
            class="absolute inset-0 block h-full w-full object-cover"
            autoplay
            muted
            loop
            playsinline
            :aria-label="firstSlide.title || 'Balaji Royal Events'"
          />
          <picture v-else>
            <source
              v-if="heroPhoneSrc(firstSlide)"
              :srcset="heroPhoneSrc(firstSlide)"
              media="(max-width: 767px)"
            >
            <source
              v-if="heroTabletSrc(firstSlide)"
              :srcset="heroTabletSrc(firstSlide)"
              media="(max-width: 991px)"
            >
            <img
              :src="firstSlide.desktop_image"
              :alt="firstSlide.title || 'Balaji Royal Events'"
              fetchpriority="high"
              loading="eager"
              decoding="async"
              width="1600"
              height="700"
              class="absolute inset-0 block h-full w-full object-cover"
              draggable="false"
            >
          </picture>
          <div
            class="pointer-events-none absolute inset-0"
            :style="overlayStyleFor(firstSlide.overlay_opacity)"
          />
        </div>
      </div>

      <Swiper
        v-else-if="slides.length && swiperActive"
        :modules="modules"
        :slides-per-view="1"
        :loop="false"
        :rewind="slides.length > 1"
        effect="fade"
        :speed="600"
        :keyboard="{ enabled: true, onlyInViewport: true }"
        :a11y="{
          prevSlideMessage: 'Previous slide',
          nextSlideMessage: 'Next slide'
        }"
        :autoplay="prefersReducedMotion
          ? false
          : {
            delay: 5000,
            disableOnInteraction: false,
            pauseOnMouseEnter: true
          }"
        class="h-full w-full"
        @swiper="onSwiper"
      >
        <SwiperSlide
          v-for="(slide, index) in slides"
          :key="slide.id"
          class="!h-full"
        >
          <div class="relative h-full min-h-full w-full overflow-hidden">
            <video
              v-if="slide.video_url"
              :src="slide.video_url"
              class="absolute inset-0 block h-full w-full object-cover"
              autoplay
              muted
              loop
              playsinline
              :aria-label="slide.title || 'Balaji Royal Events'"
            />
            <picture v-else>
              <source
                v-if="heroPhoneSrc(slide)"
                :srcset="heroPhoneSrc(slide)"
                media="(max-width: 767px)"
              >
              <source
                v-if="heroTabletSrc(slide)"
                :srcset="heroTabletSrc(slide)"
                media="(max-width: 991px)"
              >
              <img
                :src="slide.desktop_image"
                :alt="slide.title || 'Balaji Royal Events'"
                :fetchpriority="index === 0 ? 'high' : 'auto'"
                :loading="index === 0 ? 'eager' : 'lazy'"
                decoding="async"
                width="1600"
                height="700"
                class="absolute inset-0 block h-full w-full object-cover"
                draggable="false"
              >
            </picture>
            <div
              class="pointer-events-none absolute inset-0"
              :style="overlayStyleFor(slide.overlay_opacity)"
            />
          </div>
        </SwiperSlide>
      </Swiper>
    </div>

    <button
      v-if="slides.length > 1"
      type="button"
      class="absolute top-1/2 left-[2%] z-[9] mt-[-23px] hidden h-[47px] w-[47px] items-center justify-center rounded-full border-2 border-[rgba(255,255,255,0.2)] text-xl text-[rgba(255,255,255,0.2)] transition-colors hover:border-white hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white min-[992px]:flex"
      aria-label="Previous slide"
      @click="goPrev"
    >
      <span
        class="icon icon-arrow-left inline-block w-10 text-center leading-[49px]"
        aria-hidden="true"
      />
    </button>
    <button
      v-if="slides.length > 1"
      type="button"
      class="absolute top-1/2 right-[2%] z-[9] mt-[-23px] hidden h-[47px] w-[47px] items-center justify-center rounded-full border-2 border-[rgba(255,255,255,0.2)] text-xl text-[rgba(255,255,255,0.2)] transition-colors hover:border-white hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white min-[992px]:flex"
      aria-label="Next slide"
      @click="goNext"
    >
      <span
        class="icon icon-arrow-right inline-block w-11 text-center leading-[49px]"
        aria-hidden="true"
      />
    </button>

    <div class="banner-text relative z-[5] w-full">
      <UContainer class="mx-auto max-w-[1170px] px-4 pt-8 pb-10 max-[991px]:pt-6 max-[991px]:pb-8 min-[992px]:pt-12 min-[992px]:pb-12 min-[1400px]:pt-16 min-[1400px]:pb-14">
        <div class="search-title w-full text-center">
          <h1
            class="m-0 font-light text-white drop-shadow-[0_2px_8px_rgba(0,0,0,0.35)] max-[639px]:text-[30px] max-[639px]:leading-10 max-[991px]:text-[36px] max-[991px]:leading-[48px] min-[992px]:text-[40px] min-[992px]:leading-[56px] min-[1400px]:text-[48px] min-[1400px]:leading-[70px]"
          >
            Wedding Planning in Jhunjhunu
          </h1>
          <p
            class="m-0 mt-3 text-base leading-6 text-white/90 drop-shadow-[0_1px_4px_rgba(0,0,0,0.35)] min-[992px]:text-lg min-[992px]:leading-7"
          >
            Decor, catering, entertainment — all under one roof
          </p>
        </div>

        <HeroSearch
          v-if="heroSearchEnabled"
        />
        <div
          v-if="heroPhoneHref || heroWhatsappHref"
          class="mt-4 flex flex-wrap items-center justify-center gap-3"
        >
          <a
            v-if="heroPhoneHref"
            :href="heroPhoneHref"
            class="inline-flex h-10 items-center rounded-sm border border-white/70 px-4 text-sm text-white transition-colors hover:bg-white hover:text-navy-500"
          >
            Call {{ heroPhone }}
          </a>
          <a
            v-if="heroWhatsappHref"
            :href="heroWhatsappHref"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex h-10 items-center rounded-sm bg-[#25D366] px-4 text-sm text-white transition-colors hover:bg-[#1ebe5d]"
          >
            WhatsApp
          </a>
        </div>
      </UContainer>
    </div>
  </section>
</template>

<style scoped>
.banner :deep(.swiper) {
  height: 100%;
  width: 100%;
}
</style>
