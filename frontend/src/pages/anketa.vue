<template>
  <div class="anketa-page">
    <h1 class="anketa-title">Заполни анкету</h1>

    <div v-if="sent" class="anketa-card anketa-success">
      <VespFa icon="check-circle" size="3x" class="mb-3" style="color: #f8abad" />
      <div class="success-title">Анкета отправлена!</div>
      <div class="success-text">Спасибо! Я получила твои ответы и скоро с тобой свяжусь.</div>
      <BButton variant="light" class="mt-3" @click="sent = false">Изменить ответы</BButton>
    </div>

    <BForm v-else class="anketa-card" @submit.prevent="onSubmit">
      <div class="anketa-field">
        <label>Эл. адрес</label>
        <BFormInput :value="user?.email || user?.username" disabled />
      </div>

      <div v-for="q in questions" :key="q.id" class="anketa-field">
        <label :for="'q' + q.id">
          {{ q.title }} <span v-if="q.required" class="req">*</span>
        </label>
        <BFormTextarea
          v-if="q.type === 'textarea'"
          :id="'q' + q.id"
          v-model="form[q.id]"
          rows="4"
          :required="q.required"
        />
        <BFormInput v-else :id="'q' + q.id" v-model="form[q.id]" :type="q.type === 'date' ? 'date' : 'text'" :required="q.required" />
        <div v-if="q.description" class="hint">{{ q.description }}</div>
      </div>

      <div v-if="error" class="alert alert-danger">{{ error }}</div>

      <div class="text-center">
        <BButton type="submit" variant="primary" size="lg" class="anketa-submit" :disabled="loading">
          <BSpinner v-if="loading" small />
          Отправить анкету
        </BButton>
      </div>
    </BForm>
  </div>
</template>

<script setup lang="ts">
const {user} = useAuth()
const {$settings, $login} = useNuxtApp()

if (!user.value) {
  showError({statusCode: 401, statusMessage: 'Unauthorized'})
  nextTick(() => {
    $login.value = true
  })
}

const questions = ref<Record<string, any>[]>([])
const form = ref<Record<string, string>>({})
const loading = ref(false)
const sent = ref(false)
const error = ref('')

const {data} = await useCustomFetch('user/survey', {key: 'user-survey'})
if (data.value) {
  questions.value = data.value.questions || []
  const answers = data.value.answers || {}
  const filled: Record<string, string> = {}
  questions.value.forEach((q) => {
    filled[q.id] = answers[q.id] || ''
  })
  form.value = filled
}

async function onSubmit() {
  loading.value = true
  error.value = ''
  try {
    await usePost('user/survey', {answers: form.value})
    sent.value = true
    window.scrollTo({top: 0, behavior: 'smooth'})
  } catch (e: any) {
    error.value = e?.data?.message || e?.message || 'Не удалось отправить анкету, попробуйте ещё раз'
  } finally {
    loading.value = false
  }
}

useHead({
  title: () => ['Анкета', $settings.value.title].filter(Boolean).join(' / '),
})
</script>

<style scoped>
.anketa-page {
  max-width: 720px;
  margin: 0 auto;
}

.anketa-title {
  margin-bottom: 32px;
  font-size: 32px;
  font-weight: 800;
  text-align: center;
  color: #4d4d4f;
}

.anketa-card {
  padding: 40px;
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
}

.anketa-field {
  margin-bottom: 24px;
}

.anketa-field label {
  display: block;
  margin-bottom: 8px;
  font-weight: 700;
  color: #4d4d4f;
}

.anketa-field .req {
  color: #e11d48;
}

.anketa-field .hint {
  margin-top: 6px;
  font-size: 14px;
  font-style: italic;
  color: #8a8a8c;
}

.anketa-submit {
  min-width: 240px;
  padding: 12px 32px;
  font-weight: 700;
  border-radius: 12px;
}

.anketa-success {
  padding: 60px 40px;
  text-align: center;
  color: #4d4d4f;
}

.success-title {
  margin-bottom: 8px;
  font-size: 22px;
  font-weight: 700;
}

.success-text {
  color: #8a8a8c;
}

@media (width <= 576px) {
  .anketa-card {
    padding: 24px 16px;
  }
}
</style>
