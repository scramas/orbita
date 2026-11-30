<template>
  <div class="workout-editor">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <NuxtLink :to="cycleId ? '/training/' + cycleId : '/training'" class="back-link">
        &larr; Назад к циклу
      </NuxtLink>
    </div>

    <div class="editor-card">
      <h1 class="editor-title">{{ isNew ? 'Новая тренировка' : 'Редактировать тренировку' }}</h1>

      <BOverlay :show="loading" opacity="0.5">
        <BForm @submit.prevent="onSubmit">
          <BFormGroup label="Название тренировки">
            <BFormInput v-model.trim="record.title" required autofocus placeholder="Например: Тренировка 1" />
          </BFormGroup>

          <BFormGroup label="Описание" description="Короткий текст — показывается на странице тренировки сразу под названием">
            <BFormTextarea v-model="record.teaser" rows="3" placeholder="Пара предложений о том, что будет на тренировке" />
          </BFormGroup>

          <BFormGroup
            label="Обложка"
            description="Картинка тренировки — показывается на странице тренировки и в списках. Нажмите на рамку, чтобы выбрать файл"
          >
            <FileUpload v-model="record.new_cover" :placeholder="record.cover" :height="200" />
          </BFormGroup>

          <BFormGroup label="Текст тренировки" description="Заголовок начинает новую секцию, список превращается в чек-лист упражнений, видео вставляется кнопкой">
            <EditorJs v-model="record.content" :blocks="editorBlocks" />
          </BFormGroup>

          <BFormGroup v-if="!scheduled">
            <BFormCheckbox v-model="record.active">
              Активна (неактивную тренировку видят только администраторы)
            </BFormCheckbox>
          </BFormGroup>

          <BFormGroup>
            <BFormCheckbox v-model="scheduled">
              Открыть по расписанию — тренировка появится у пользователей в указанную дату и время
            </BFormCheckbox>
          </BFormGroup>

          <BFormGroup v-if="scheduled" label="Дата и время открытия" description="По московскому времени. До этой даты тренировка видна в цикле с пометкой, когда она откроется">
            <BFormInput v-model="publishAt" type="datetime-local" required style="max-width: 320px" />
          </BFormGroup>

          <div v-if="error" class="alert alert-danger">{{ error }}</div>

          <div class="editor-buttons">
            <BButton variant="light" :disabled="saving" @click="onCancel">
              Отмена
            </BButton>
            <BButton variant="primary" type="submit" :disabled="saving">
              <BSpinner v-if="saving" small />
              {{ isNew ? 'Создать тренировку' : 'Сохранить' }}
            </BButton>
          </div>
        </BForm>
      </BOverlay>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps({
  topicId: {
    type: Number,
    default: 0,
  },
  cycleId: {
    type: Number as PropType<number | null>,
    default: null,
  },
})

const {user} = useAuth()
if (!user.value) {
  showError({statusCode: 401, statusMessage: 'Unauthorized'})
} else if (!hasScope('topics/put')) {
  showError({statusCode: 403, statusMessage: 'Access Denied'})
}

const router = useRouter()
const {$variables, $settings} = useNuxtApp()
const {t, te} = useI18n()

const isNew = computed(() => !props.topicId)
const cycleId = ref<number | null>(props.cycleId)
const loading = ref(false)
const saving = ref(false)
const error = ref('')

const editorBlocks = $variables.value.EDITOR_TOPIC_BLOCKS || false

const scheduled = ref(false)
const publishAt = ref('')

const record = ref<Record<string, any>>({
  id: 0,
  title: '',
  teaser: '',
  content: {blocks: []},
  cycle_id: props.cycleId,
  category_id: null,
  type: null,
  price: 0,
  level_id: 0,
  active: true,
  closed: false,
  hide_comments: false,
  hide_views: false,
  hide_reactions: false,
  user_id: user.value?.id,
  tags: [],
  publish_at: null,
  published_at: null,
  cover: null,
  new_cover: {file: undefined, metadata: undefined},
})

if (!isNew.value) {
  loading.value = true
  try {
    record.value = await useGet('admin/topics/' + props.topicId)
    if (!record.value.new_cover) {
      record.value.new_cover = {file: undefined, metadata: undefined}
    }
    if (record.value.publish_at) {
      scheduled.value = true
      publishAt.value = String(record.value.publish_at).replace(' ', 'T').slice(0, 16)
    }
    if (record.value.cycle_id) {
      cycleId.value = record.value.cycle_id
    }
  } catch (e: any) {
    showError({statusCode: e?.statusCode || 500, statusMessage: e?.statusMessage || 'Server Error'})
  } finally {
    loading.value = false
  }
}

function errorText(e: any): string {
  const data = e?.data
  let msg = ''
  if (typeof data === 'string') {
    msg = data
  } else if (data?.error) {
    msg = String(data.error)
  } else if (data?.errors) {
    msg = Object.values(data.errors).flat().join('; ')
  } else if (typeof data?.message === 'string') {
    msg = data.message
  }
  if (msg && te(msg)) {
    return t(msg)
  }
  return msg || e?.statusMessage || 'Не удалось сохранить. Проверьте поля и попробуйте ещё раз.'
}

async function onSubmit() {
  saving.value = true
  error.value = ''
  try {
    const payload = {...record.value}
    if (scheduled.value) {
      if (!publishAt.value) {
        error.value = 'Укажите дату и время открытия тренировки'
        saving.value = false
        window.scrollTo({top: 0, behavior: 'smooth'})
        return
      }
      payload.active = false
      payload.publish_at = publishAt.value.replace('T', ' ') + ':00'
    } else {
      payload.publish_at = null
    }
    if (isNew.value) {
      await usePut('admin/topics', payload)
    } else {
      await usePatch('admin/topics/' + props.topicId, payload)
    }
    await router.replace(cycleId.value ? '/training/' + cycleId.value : '/training')
  } catch (e: any) {
    error.value = errorText(e)
    window.scrollTo({top: 0, behavior: 'smooth'})
  } finally {
    saving.value = false
  }
}

function onCancel() {
  router.replace(cycleId.value ? '/training/' + cycleId.value : '/training')
}

useHead({
  title: () => [isNew.value ? 'Новая тренировка' : 'Редактировать тренировку', $settings.value.title].join(' / '),
})
</script>

<style scoped>
.workout-editor {
  max-width: 900px;
  margin: 0 auto;
}

.back-link {
  font-weight: 600;
  color: #8a8a8c;
  text-decoration: none;
}

.back-link:hover {
  color: #f8abad;
}

.editor-card {
  padding: 32px 36px;
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
}

.editor-title {
  margin-bottom: 24px;
  font-size: 26px;
  font-weight: 800;
  color: #4d4d4f;
}

.editor-buttons {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  margin-top: 24px;
}

@media (width <= 576px) {
  .editor-card {
    padding: 20px 16px;
  }
}
</style>
