<script setup lang="ts">
const props = defineProps<{
  compact?: boolean
}>()

const fieldId = `inquiry-captcha-${useId()}`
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
      :for="fieldId"
    >
      Security check
      <span v-if="question">: {{ question }}</span>
    </label>
    <input
      v-if="enabled"
      :id="fieldId"
      v-model="answer"
      type="text"
      inputmode="numeric"
      autocomplete="off"
      maxlength="2"
      placeholder="Type the answer"
      :aria-label="question ? `Security check: ${question}` : 'Security check answer'"
      class="box-border h-[42px] w-full rounded border border-solid border-[#b8b8b8] bg-white px-2.5 py-2.5 text-sm text-[#333] outline-none"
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
