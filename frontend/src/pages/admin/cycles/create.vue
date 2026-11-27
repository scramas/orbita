<template>
  <VespModal v-model="record" url="admin/cycles" method="put" :title="$t('models.cycle.title_one')">
    <template #form-fields>
      <FormsCycle v-model="record" />
    </template>
  </VespModal>
</template>

<script setup lang="ts">
const record = ref({
  id: 0,
  title: '',
  description: '',
  price: 0,
  level_id: 0,
  active: true,
  show_on_main: false,
})
</script>
