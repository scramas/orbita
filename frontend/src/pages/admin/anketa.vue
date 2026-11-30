<template>
  <div>
    <VespTable ref="table" v-bind="{url, fields, filters, headerActions, sort, dir, rowClass, onLoad}">
      <template #cell(title)="{item}">
        {{ item.title }}
        <div v-if="item.description" class="small text-secondary">{{ item.description }}</div>
      </template>
      <template #cell(type)="{value}">
        {{ value === 'textarea' ? 'Развёрнутый ответ' : value === 'date' ? 'Дата' : 'Одна строка' }}
      </template>
      <template #cell(required)="{value}">
        <BBadge :variant="value ? 'primary' : 'secondary'">{{ value ? 'Да' : 'Нет' }}</BBadge>
      </template>
      <template #cell(actions)="{item}">
        <BButton :to="{name: 'admin-anketa-id', params: {id: item.id}}" size="sm">
          <VespFa icon="edit" />
        </BButton>
        <template v-if="table?.sort === 'rank'">
          <BButton v-if="item.rank > 1" size="sm" variant="outline-secondary" @click="moveUp(item)">
            <VespFa :icon="table?.dir === 'asc' ? 'arrow-up' : 'arrow-down'" />
          </BButton>
          <BButton v-if="item.rank < total" size="sm" variant="outline-secondary" @click="moveDown(item)">
            <VespFa :icon="table?.dir === 'asc' ? 'arrow-down' : 'arrow-up'" />
          </BButton>
        </template>
        <BButton size="sm" variant="danger" @click="table.delete(item)">
          <VespFa icon="times" />
        </BButton>
      </template>

      <NuxtPage />
    </VespTable>

    <div class="mt-3">
      <BButton :to="{name: 'admin-anketa-answers'}" variant="outline-primary">
        <VespFa icon="list" fixed-width /> Ответы на анкету
      </BButton>
      <BButton href="/anketa" target="_blank" variant="outline-secondary" class="ms-2">
        <VespFa icon="link" fixed-width /> Открыть анкету
      </BButton>
    </div>
  </div>
</template>

<script setup lang="ts">
import type {VespTableAction} from '@vesp/frontend'

const table = ref()
const url = 'admin/survey-questions'
const filters = ref({query: ''})
const sort = 'rank'
const dir = 'asc'
const fields = computed(() => [
  {key: 'id', label: 'ID', sortable: true},
  {key: 'title', label: 'Вопрос', sortable: true},
  {key: 'type', label: 'Формат'},
  {key: 'required', label: 'Обязательный'},
  {key: 'answers_count', label: 'Ответов', sortable: true},
  {key: 'rank', label: 'Порядок', sortable: true},
  {key: 'actions', label: '', class: 'actions'},
])
const headerActions = computed<VespTableAction[]>(() => [
  {route: {name: 'admin-anketa-id', params: {id: 0}}, icon: 'plus', title: 'Добавить вопрос'},
])

function rowClass(item: any) {
  return !item?.active ? 'inactive' : ''
}

const total = ref(0)
function onLoad(data: Record<string, any>) {
  total.value = data.total || 0
  return data
}

async function moveUp(item: any) {
  try {
    await usePost(url + '/' + item.id, {action: 'moveUp'})
    table.value.refresh()
  } catch (e) {}
}

async function moveDown(item: any) {
  try {
    await usePost(url + '/' + item.id, {action: 'moveDown'})
    table.value.refresh()
  } catch (e) {}
}
</script>
