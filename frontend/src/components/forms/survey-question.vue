<template>
  <div>
    <BFormGroup label="Текст вопроса">
      <BFormInput v-model.trim="record.title" required autofocus />
    </BFormGroup>

    <BFormGroup label="Подсказка" description="Необязательная строка под полем ответа, курсивом">
      <BFormInput v-model.trim="record.description" />
    </BFormGroup>

    <BFormGroup label="Формат ответа">
      <BFormSelect v-model="record.type" :options="typeOptions" />
    </BFormGroup>

    <BFormGroup>
      <BFormCheckbox v-model="record.required">
        Обязательный вопрос
      </BFormCheckbox>
    </BFormGroup>

    <BFormGroup>
      <BFormCheckbox v-model="record.active">
        Активен (показывается в анкете)
      </BFormCheckbox>
    </BFormGroup>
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

const typeOptions = [
  {value: 'text', text: 'Одна строка'},
  {value: 'textarea', text: 'Развёрнутый ответ'},
  {value: 'date', text: 'Дата'},
]
</script>
