<template>
  <div>
    <VespTable ref="table" v-bind="{url, fields, filters, sort, dir}">
      <template #cell(user)="{item}">
        <BLink :to="{name: 'admin-users-id-edit', params: {id: item.user.id}}" class="fw-bold">
          {{ item.user.fullname || item.user.username }}
        </BLink>
        <div class="small text-secondary">{{ item.user.email || item.user.username }}</div>
      </template>
      <template #cell(value)="{value}">
        <span class="answer-value">{{ value }}</span>
      </template>
    </VespTable>
  </div>
</template>

<script setup lang="ts">
const table = ref()
const url = 'admin/survey-answers'
const filters = ref({query: ''})
const sort = 'updated_at'
const dir = 'desc'
const fields = computed(() => [
  {key: 'user', label: 'Пользователь'},
  {key: 'question.title', label: 'Вопрос'},
  {key: 'value', label: 'Ответ'},
  {key: 'updated_at', label: 'Дата', formatter: formatDate},
])
</script>

<style scoped>
.answer-value {
  white-space: pre-line;
}
</style>
