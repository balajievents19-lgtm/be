<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import FormsAppDatePicker from '~/components/forms/AppDatePicker.vue'
import { isExactTenDigitMobile, sanitizeIndianMobileDigits } from '~/utils/formFields'
import { trackGenerateLead } from '~/utils/googleAnalytics'

const props = defineProps<{
  serviceTitle: string
}>()

const { submitContact } = usePublicForms()
const captcha = ref<{ payload: () => Record<string, string>, validate: () => string, reload: () => Promise<void> } | null>(null)
const route = useRoute()
const { customer, loaded } = useCustomerAuth()
const { data: settings } = useSettings()
const settingsPhoneHref = computed(() => {
  const phone = settings.value?.contact?.phone || ''
  return phone ? `tel:${phone.replace(/[^\d+]/g, '')}` : ''
})
const settingsWhatsappHref = computed(() => {
  const digits = (settings.value?.contact?.whatsapp || '').replace(/\D/g, '')
  return digits
    ? `https://wa.me/${digits}?text=${encodeURIComponent(`Hello Balaji Royal Events, I would like to enquire about ${props.serviceTitle}.`)}`
    : ''
})

const form = reactive({
  name: '',
  email: '',
  phone: '',
  date: '',
  message: '',
  website: ''
})

const sent = ref(false)
const submitting = ref(false)
const apiError = ref('')

const identityLocked = computed(() => Boolean(customer.value))

const applyCustomer = () => {
  const current = customer.value
  if (!current) {
    return
  }
  form.name = current.name || ''
  form.email = current.email || ''
  form.phone = current.phone || ''
}

watch([customer, loaded], applyCustomer, { immediate: true })

const canSubmitInquiry = computed(() => {
  if (!customer.value) {
    return true
  }
  return Boolean(
    (customer.value.verified_for_enquiry || customer.value.email_verified)
    && isExactTenDigitMobile(customer.value.phone || '')
  )
})

const onPhoneInput = (event: Event) => {
  const el = event.target as HTMLInputElement
  form.phone = sanitizeIndianMobileDigits(el.value)
}

const onSubmit = async (event: Event) => {
  event.preventDefault()
  sent.value = false
  apiError.value = ''

  if (form.website.trim()) {
    return
  }

  if (customer.value && !(customer.value.verified_for_enquiry || customer.value.email_verified)) {
    apiError.value = 'Please verify your account before submitting an enquiry.'
    return
  }

  if (customer.value && !isExactTenDigitMobile(customer.value.phone || '')) {
    apiError.value = 'Add a registered 10-digit mobile number on your account before sending an inquiry.'
    return
  }

  const enquiryName = (customer.value?.name || form.name).trim()
  const enquiryEmail = (customer.value?.email || form.email).trim()
  const enquiryPhone = sanitizeIndianMobileDigits(customer.value?.phone || form.phone)

  if (!enquiryName) {
    apiError.value = 'Name is required so we can contact you.'
    return
  }
  if (enquiryEmail && !enquiryEmail.includes('@')) {
    apiError.value = 'Enter a valid email address, or leave email blank.'
    return
  }
  if (!isExactTenDigitMobile(enquiryPhone)) {
    apiError.value = 'Enter a valid 10-digit Indian mobile number.'
    return
  }

  const captchaError = captcha.value?.validate() || ''
  if (captchaError) {
    apiError.value = captchaError
    return
  }

  submitting.value = true
  try {
    const response = await submitContact({
      name: enquiryName,
      mobile: enquiryPhone,
      email: enquiryEmail,
      subject: `Service inquiry: ${props.serviceTitle}`,
      message: form.message.trim() || `Inquiry for ${props.serviceTitle}`,
      service_interested: props.serviceTitle,
      event_date: form.date.trim() || null,
      source: 'service_inquiry',
      website: '',
      ...captcha.value?.payload()
    })
    sent.value = true
    trackGenerateLead({
      leadId: response?.data?.id,
      formType: 'service_inquiry',
      pagePath: route.path,
      serviceCategory: props.serviceTitle
    })
    form.date = ''
    form.message = ''
    form.website = ''
    if (!customer.value) {
      form.name = ''
      form.email = ''
      form.phone = ''
    }
    await captcha.value?.reload()
  } catch (error: unknown) {
    await captcha.value?.reload()
    const err = error as { data?: { message?: string }, message?: string }
    apiError.value = err?.data?.message || err?.message || 'Unable to send inquiry. Please try again.'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="filter-block booking-form bg-white pb-5">
    <div class="title border-b border-solid border-[#e0e0e0] px-5 pb-0">
      <h2 class="m-0 pb-2.5 font-['Domine',Georgia,'Times_New_Roman',serif] text-lg font-normal leading-[26px] text-[#333]">
        Inquiry — {{ serviceTitle }}
      </h2>
    </div>

    <form
      class="form-filde block px-5 pt-[5px]"
      @submit="onSubmit"
    >
      <input
        v-model="form.website"
        type="text"
        name="website"
        tabindex="-1"
        autocomplete="off"
        class="absolute left-[-10000px] h-px w-px overflow-hidden"
        aria-hidden="true"
      >

      <p
        v-if="loaded && customer && !(customer.verified_for_enquiry || customer.email_verified)"
        class="mb-2.5 text-[13px] leading-[20px] text-[#555]"
        role="status"
      >
        Verify your account before sending an inquiry.
      </p>
      <p
        v-else-if="customer && !isExactTenDigitMobile(customer.phone || '')"
        class="mb-2.5 text-[13px] leading-[20px] text-[#555]"
        role="status"
      >
        Add a 10-digit mobile number on your account before sending an inquiry.
      </p>

      <div class="input-box mb-2.5 block w-full">
        <label
          class="sr-only"
          for="inquiry-name"
        >Name</label>
        <input
          id="inquiry-name"
          v-model="form.name"
          type="text"
          placeholder="Your Name"
          required
          :readonly="identityLocked"
          class="box-border h-[38px] w-full rounded-[3px] border border-solid border-[#cccccc] px-2.5 py-[5px] text-[13px] leading-[26px] text-[#333] outline-none read-only:bg-[#fafafa] read-only:italic"
        >
      </div>
      <div class="input-box mb-2.5 block w-full">
        <label
          class="sr-only"
          for="inquiry-email"
        >Email</label>
        <input
          id="inquiry-email"
          v-model="form.email"
          type="email"
          placeholder="Email (optional)"
          :readonly="identityLocked"
          class="box-border h-[38px] w-full rounded-[3px] border border-solid border-[#cccccc] px-2.5 py-[5px] text-[13px] leading-[26px] text-[#333] outline-none read-only:bg-[#fafafa] read-only:italic"
        >
      </div>
      <div class="input-box mb-2.5 block w-full">
        <label
          class="sr-only"
          for="inquiry-phone"
        >Phone</label>
        <input
          id="inquiry-phone"
          :value="form.phone"
          type="text"
          placeholder="Phone"
          required
          :readonly="identityLocked"
          maxlength="10"
          inputmode="numeric"
          class="box-border h-[38px] w-full rounded-[3px] border border-solid border-[#cccccc] px-2.5 py-[5px] text-[13px] leading-[26px] text-[#333] outline-none read-only:bg-[#fafafa] read-only:italic"
          @input="onPhoneInput"
        >
      </div>
      <div class="input-box relative mb-2.5 block w-full">
        <label
          class="sr-only"
          for="inquiry-date"
        >Event Date</label>
        <FormsAppDatePicker
          id="inquiry-date"
          v-model="form.date"
          compact
          placeholder="Select Date"
        />
      </div>
      <div class="input-box mb-2.5 block w-full">
        <label
          class="sr-only"
          for="inquiry-message"
        >Message</label>
        <input
          id="inquiry-message"
          v-model="form.message"
          type="text"
          placeholder="Message"
          class="box-border h-[38px] w-full rounded-[3px] border border-solid border-[#cccccc] px-2.5 py-[5px] text-[13px] leading-[26px] text-[#333] italic outline-none"
        >
      </div>
      <FormsInquiryCaptcha
        ref="captcha"
        compact
      />
      <div class="submit-box mt-0.5 block">
        <button
          type="submit"
          :disabled="submitting || (loaded && !canSubmitInquiry)"
          class="h-[38px] w-full cursor-pointer rounded-[3px] border border-solid border-brand-500 bg-brand-500 text-sm text-white transition-colors hover:bg-brand-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:opacity-60"
        >
          Send Inquiry
        </button>
      </div>
      <p
        v-if="apiError"
        class="mt-2 text-xs text-[#ff0000]"
        role="alert"
      >
        {{ apiError }}
      </p>
      <p
        v-if="sent"
        class="mt-2 text-xs text-[#6a6767]"
        role="status"
      >
        Inquiry recorded.
      </p>
    </form>
    <div class="mt-4 flex flex-wrap gap-2 px-5">
      <a
        v-if="settingsPhoneHref"
        :href="settingsPhoneHref"
        class="inline-flex h-9 items-center rounded-[3px] bg-navy-500 px-3 text-xs text-white no-underline"
      >
        Call
      </a>
      <a
        v-if="settingsWhatsappHref"
        :href="settingsWhatsappHref"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex h-9 items-center rounded-[3px] bg-[#25D366] px-3 text-xs text-white no-underline"
      >
        WhatsApp
      </a>
    </div>
  </div>
</template>
