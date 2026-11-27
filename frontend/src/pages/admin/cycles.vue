<template>
  <div>
    <VespTable ref="table" v-bind="{url, fields, filters, headerActions, tableActions, rowClass, sort, dir}">
      <template #cell(cover)="{value}: any">
        <BImg
          v-if="value?.id"
          :src="$image(value, {w: 100, h: 50, fit: 'crop'})"
          :srcset="$image(value, {w: 100, h: 50, fit: 'crop', dpr: 2}) + ' 2x'"
          width="100"
          height="50"
          class="rounded"
        />
      </template>
      <template #cell(level)="{value}: any">
        {{ value?.title || '—' }}
      </template>
      <template #cell(price)="{value}: any">
        {{ value ? $price(value) : '—' }}
      </template>
    </VespTable>
    <NuxtPage />
  </div>
</template>

<script setup lang="ts">
import type {VespTableAction} from '@vesp/frontend'

const {t} = useI18n()
const table = ref()
const url = 'admin/cycles'
const filters = ref({query: ''})
const sort = 'rank'
const dir = 'asc'
const fields = computed(() => [
  {key: 'id', label: t('models.cycle.id'), sortable: true},
  {key: 'cover', label: t('models.cycle.cover')},
  {key: 'title', label: t('models.cycle.title')},
  {key: 'level', label: t('models.cycle.level')},
  {key: 'price', label: t('models.cycle.price')},
  {key: 'topics_count', label: t('models.cycle.topics_count')},
])
const headerActions: ComputedRef<VespTableAction[]> = computed(() => [
  {route: {name: 'admin-cycles-create'}, icon: 'plus', title: t('actions.create')},
])
const tableActions: ComputedRef<VespTableAction[]> = computed(() => [
  {route: {name: 'admin-cycles-id-edit'}, icon: 'edit', title: t('actions.edit')},
  {function: (i: any) => table.value.delete(i), icon: 'times', title: t('actions.delete'), variant: 'danger'},
])

function rowClass(item: any) {
  if (item) {
    const cls = []
    if (!item.active) {
      cls.push('inactive')
    }
    return cls
  }
}
</script>
