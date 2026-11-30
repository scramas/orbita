<template>
  <div>
    <BFormGroup :label="t('models.cycle.title')">
      <BFormInput v-model="record.title" required autofocus />
    </BFormGroup>

    <BFormGroup :label="t('models.cycle.description')">
      <BFormTextarea v-model="record.description" rows="3" />
    </BFormGroup>

    <BFormGroup :label="t('models.cycle.cover')">
      <FileUpload v-model="record.new_cover" :placeholder="record.cover" :height="200" />
    </BFormGroup>

    <BFormGroup label="Родительский цикл" description="Если выбран — это будет подцикл внутри указанного цикла. Подцикл наследует доступ родителя.">
      <BFormSelect v-model="record.parent_id" :options="parentOptions" />
    </BFormGroup>

    <BRow>
      <BCol md="6">
        <BFormGroup :label="t('models.topic.access.title')">
          <BFormRadioGroup v-model="accessLevel" :options="accessOptions" stacked />
        </BFormGroup>
      </BCol>
      <BCol md="6">
        <BFormGroup v-if="['subscribers', 'sub_payments'].includes(accessLevel)" :label="t('models.topic.level')">
          <BFormSelect v-model="record.level_id" :options="levelOptions" required />
        </BFormGroup>
        <BFormGroup v-if="['payments', 'sub_payments'].includes(accessLevel)" :label="t('models.cycle.price')">
          <BInputGroup>
            <template #prepend>
              <BInputGroupText>{{ $price(1).replace('1', '').trim() }}</BInputGroupText>
            </template>
            <BFormInput v-model="record.price" type="number" min="1" required />
          </BInputGroup>
        </BFormGroup>
      </BCol>
    </BRow>

    <BRow>
      <BCol md="6">
        <BFormGroup>
          <BFormCheckbox v-model="record.active">
            {{ t('models.cycle.active') }}
          </BFormCheckbox>
        </BFormGroup>
      </BCol>
      <BCol md="6">
        <BFormGroup>
          <BFormCheckbox v-model="record.show_on_main">
            {{ t('models.cycle.show_on_main') }}
          </BFormCheckbox>
        </BFormGroup>
      </BCol>
    </BRow>
  </div>
</template>

<script setup lang="ts">
const props = defineProps({
  modelValue: {
    type: Object,
    required: true,
  },
})
const emit = defineEmits(['update:modelValue'])
const record = computed({
  get() {
    return props.modelValue
  },
  set(newValue) {
    emit('update:modelValue', newValue)
  },
})

const {t} = useI18n()
const {$price, $levels} = useNuxtApp()
const levelOptions = computed(() => {
  const options: Record<string, any>[] = []
  $levels.value.forEach((i: VespLevel) => {
    options.push({value: i.id, text: i.title + ', ' + $price(i.price)})
  })
  return options
})
const accessOptions = computed(() => {
  return [
    {value: 'free', text: t('models.topic.access.free')},
    {value: 'subscribers', text: t('models.topic.access.subscribers')},
    {value: 'sub_payments', text: t('models.topic.access.sub_payments')},
    {value: 'payments', text: t('models.topic.access.payments')},
  ]
})

const parentOptions = computed(() => {
  const options: Record<string, any>[] = [{value: 0, text: '— нет, цикл верхнего уровня —'}]
  allCycles.value.forEach((i: any) => {
    // Показываем только циклы верхнего уровня и не даём выбрать самого себя
    if (!i.parent_id && i.id !== props.modelValue.id) {
      options.push({value: i.id, text: i.title})
    }
  })
  return options
})
const allCycles = ref<Record<string, any>[]>([])
onMounted(async () => {
  try {
    const data = await useGet('admin/cycles', {combo: true, sort: 'rank', limit: 0})
    allCycles.value = data.rows
  } catch (e) {
  }
})

const accessLevel = ref('free')
if (record.value.id) {
  if (record.value.level_id && record.value.price) {
    accessLevel.value = 'sub_payments'
  } else if (record.value.level_id) {
    accessLevel.value = 'subscribers'
  } else if (record.value.price) {
    accessLevel.value = 'payments'
  }
}

watch(accessLevel, (value: string) => {
  if (value === 'free') {
    record.value.level_id = 0
    record.value.price = 0
  } else if (value === 'subscribers') {
    record.value.price = 0
    if ($levels.value.length) {
      record.value.level_id = $levels.value[0].id
    }
  } else if (value === 'payments') {
    record.value.level_id = 0
    record.value.price = 0
  } else if (value === 'sub_payments' && $levels.value.length) {
    record.value.level_id = $levels.value[0].id
    record.value.price = 0
  }
})
</script>
