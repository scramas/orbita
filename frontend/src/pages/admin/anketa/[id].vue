<template>
  <VespModal v-model="record" v-bind="params">
    <template #form-fields>
      <FormsSurveyQuestion v-model="record" />
    </template>
  </VespModal>
</template>

<script setup lang="ts">
const id = Number(useRoute().params.id)

const params = computed(() => {
  return {
    url: 'admin/survey-questions' + (id ? `/${id}` : ''),
    method: id ? 'patch' : 'put',
    title: 'Вопрос анкеты',
    updateKey: 'admin-survey-questions',
  }
})

const record = ref({
  id: 0,
  title: '',
  description: '',
  type: 'text',
  required: true,
  active: true,
})

if (id) {
  try {
    record.value = await useGet(params.value.url)
  } catch (e: any) {
    showError({statusCode: e.statusCode, statusMessage: e.message})
  }
}
</script>
