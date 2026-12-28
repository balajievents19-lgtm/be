<script setup lang="ts">
import { aboutBreadcrumbs, aboutPageHeader } from '~/data/about'
import { contactBoxesFromSettings } from '~/utils/content'

const seo = usePageSeo({ type: 'about' })
const { data: settings } = useSettings()
const { data: home } = await useHome()
await seo

const about = computed(() => settings.value?.about ?? null)
const contactBoxes = computed(() => contactBoxesFromSettings(settings.value))
const teamMembers = computed(() => home.value?.team_members ?? [])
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
        :title="aboutPageHeader.title"
        :breadcrumbs="aboutBreadcrumbs"
      />

      <HomeAbout
        :description="about?.description"
        :image="about?.image"
        :show-cta="false"
      />

      <AboutVisionGoals
        :vision="about?.vision"
        :mission="about?.mission"
        :journey="about?.journey"
      />

      <section
        v-if="teamMembers.length"
        class="bg-[#fbf7f2] py-16"
        aria-labelledby="team-heading"
      >
        <UContainer class="mx-auto max-w-[1170px]">
          <h2
            id="team-heading"
            class="m-0 text-center font-['Domine',Georgia,serif] text-3xl text-[#333]"
          >
            Our Team
          </h2>
          <div class="mt-10 grid grid-cols-1 gap-6 min-[768px]:grid-cols-2 min-[992px]:grid-cols-3">
            <article
              v-for="member in teamMembers"
              :key="member.id"
              class="rounded-[10px] border border-[#ececec] bg-white p-6 text-center"
            >
              <img
                v-if="member.photo"
                :src="member.photo"
                :alt="member.name"
                class="mx-auto mb-4 size-28 rounded-full object-cover"
                width="112"
                height="112"
                loading="lazy"
              >
              <div
                v-else
                class="mx-auto mb-4 flex size-28 items-center justify-center rounded-full bg-brand-500/10 font-['Domine',Georgia,serif] text-3xl font-bold text-brand-500"
                aria-hidden="true"
              >
                {{ (member.name || 'T').charAt(0).toUpperCase() }}
              </div>
              <h3 class="m-0 font-['Domine',Georgia,serif] text-xl text-[#333]">
                {{ member.name }}
              </h3>
              <p
                v-if="member.role"
                class="mt-2 text-sm text-brand-500"
              >
                {{ member.role }}
              </p>
              <p
                v-if="member.bio"
                class="mt-3 text-sm leading-6 text-[#555]"
              >
                {{ member.bio }}
              </p>
            </article>
          </div>
        </UContainer>
      </section>

      <AboutContactSection :boxes="contactBoxes" />
      <UContainer class="mx-auto max-w-[1170px] pb-12">
        <SharedLeadCta />
      </UContainer>
    </main>

    <HomeFooter :settings="settings" />
  </div>
</template>
