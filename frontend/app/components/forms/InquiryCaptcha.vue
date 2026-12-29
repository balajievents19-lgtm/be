<script setup lang="ts">
const props = defineProps<{
  compact?: boolean
}>()

const enabled = ref(false)
const question = ref('')
const challengeId = ref('')
const answer = ref('')
const loadError = ref('')

const loadChallenge = async () => {
  loadError.value = ''
  answer.value = ''
  try {
    const response = await customerFetch<{ data?: { enabled?: boolean, challenge_id?: string | null, question?: string | null } }>('/captcha')
    enabled.value = Boolean(response?.data?.enabled)
    challengeId.value = response?.data?.challenge_id || ''
    question.value = response?.data?.question || ''
  } catch {
    enabled.value = false
    loadError.value = 'Security check could not be loaded. Please refresh the page.'
  }
}

onMounted(() => {
  void loadChallenge()
})

const payload = () => {
  if (!enabled.value) {
    return {}
  }
  return {
    captcha_id: challengeId.value,
    captcha_answer: answer.value.trim()
  }
}

const validate = () => {
  if (!enabled.value) {
    return ''
  }
  if (!answer.value.trim()) {
    return 'Please complete the security check.'
  }
  return ''
}

defineExpose({
  payload,
  validate,
  reload: loadChallenge
})
</script>

<template>
  <div
    v-if="enabled || loadError"
    :class="props.compact ? 'mb-2.5' : 'mb-[22px]'"
  >
    <label
      class="mb-1.5 block font-normal text-[#666]"
      for="inquiry-captcha-answer"
    >
      Security check
      <span v-if="question">: {{ question }}</span>
    </label>
    <input
      v-if="enabled"
      id="inquiry-captcha-answer"
      v-model="answer"
      type="text"
      inputmode="numeric"
      autocomplete="off"
      maxlength="2"
      class="box-border h-[38px] w-full border border-solid border-[#e8e8e8] px-2.5 py-2.5 text-sm text-[#333] outline-none"
    >
    <p
      v-if="loadError"
      class="mt-1 text-xs text-[#ff0000]"
      role="alert"
    >
      {{ loadError }}
    </p>
  </div>
</template>
