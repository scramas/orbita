<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <NuxtLink :to="cycleId ? '/training/' + cycleId : '/training'" class="back-link">
        &larr; {{ cycle?.title || 'К тренировкам' }}
      </NuxtLink>
      <BButton
        v-if="$scope('topics/patch') && topic"
        variant="light"
        size="sm"
        :to="'/training/edit/' + topic.id"
      >
        <VespFa icon="edit" class="fa-fw" />
        Редактировать
      </BButton>
    </div>

    <template v-if="topic && topic.access">
      <div class="workout-hero">
        <span v-if="cycle" class="hero-label">{{ cycle.title }}</span>
        <h1>{{ topic.title }}</h1>
      </div>

      <div v-if="topic.cover?.id" class="cover-card">
        <BImg
          :src="$image(topic.cover, {w: 1200, h: 480, fit: 'crop'})"
          :srcset="$image(topic.cover, {w: 1200, h: 480, fit: 'crop', dpr: 2}) + ' 2x'"
          class="cover-img"
          alt=""
        />
      </div>

      <div v-if="topic.teaser" class="desc-card">{{ topic.teaser }}</div>

      <TopicWorkoutContent :topic="topic" />

      <div v-if="prevTopic || nextTopic" class="workout-nav">
        <NuxtLink v-if="prevTopic" :to="topicLink(prevTopic)" class="wn-btn wn-prev">
          <span class="wn-dir">&larr; Предыдущая</span>
          <span class="wn-title">{{ prevTopic.title }}</span>
        </NuxtLink>
        <span v-else />
        <NuxtLink v-if="nextTopic" :to="topicLink(nextTopic)" class="wn-btn wn-next">
          <span class="wn-dir">Следующая &rarr;</span>
          <span class="wn-title">{{ nextTopic.title }}</span>
        </NuxtLink>
      </div>

      <CommentsTree v-if="!topic.hide_comments" :topic="topic" class="mt-4" @comment-view="onCommentView" />
    </template>
    <TopicIntro v-else-if="topic" :topic="topic" />
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
const {$settings, $image} = useNuxtApp()
const {t} = useI18n()
const {user} = useAuth()
const {data, error} = await useCustomFetch('web/topics/' + route.params.uuid)
const topic = computed<VespTopic | undefined>(() => data.value || undefined)
const topics = useCookie<string[] | undefined>('topics')
if (!topics.value) {
  topics.value = []
}
const timeout = ref()

if (error.value) {
  showError({statusCode: error.value.statusCode || 500, statusMessage: error.value.statusMessage || 'Server Error'})
}

// Цикл тренировки + соседние тренировки для навигации
const cycleId = computed(() => topic.value?.cycle_id || null)
const cycle = ref<Record<string, any> | undefined>()
const prevTopic = ref<Record<string, any> | undefined>()
const nextTopic = ref<Record<string, any> | undefined>()

if (cycleId.value) {
  try {
    const {data: cycleData} = await useCustomFetch('web/cycles/' + cycleId.value, {
      key: 'workout-cycle-' + cycleId.value,
    })
    cycle.value = cycleData.value || undefined
  } catch (e) {
  }

  try {
    const {data: siblingsData} = await useCustomFetch('web/topics', {
      key: 'workout-siblings-' + cycleId.value,
      query: {cycle_id: cycleId.value, limit: 0},
    })
    const rows: Record<string, any>[] = siblingsData.value?.rows || []
    const idx = rows.findIndex((i) => i.uuid === topic.value?.uuid)
    if (idx > 0) {
      prevTopic.value = rows[idx - 1]
    }
    if (idx > -1 && idx < rows.length - 1) {
      nextTopic.value = rows[idx + 1]
    }
  } catch (e) {
  }
}

function topicLink(item: Record<string, any>) {
  return {
    name: 'topics-uuid',
    params: {topics: item.category?.uri || 'topics', uuid: item.uuid},
  }
}

async function saveView(updateView: boolean) {
  if (!topic.value || !topic.value.uuid || !topic.value.access) {
    return
  }
  if (!user.value && topics.value && topics.value.includes(topic.value.uuid)) {
    return
  }
  try {
    const data = await usePost('web/topics/' + topic.value.uuid + '/view')
    if (topic.value) {
      if (data.views_count) {
        topic.value.views_count = data.views_count
      }
      if (data.viewed_at && (updateView || !topic.value.viewed_at)) {
        topic.value.viewed_at = data.viewed_at
      }
    }
    if (!user.value && topics.value) {
      topics.value.push(topic.value.uuid)
    }
  } catch (e) {}
}

function onCommentView(comment: VespComment) {
  if (!topic.value || !topic.value.viewed_at || !comment.created_at || topic.value.viewed_at >= comment.created_at) {
    return
  }
  if (timeout.value) {
    clearTimeout(timeout.value)
  }
  timeout.value = setTimeout(() => saveView(true), 5000)
}

watch(
  () => topic.value?.access,
  () => saveView(false),
)

onMounted(() => {
  if (error.value) {
    clearError()
  } else {
    timeout.value = setTimeout(() => saveView(false), 2500)
  }

  if (!document.location.hash) {
    window.scrollTo({
      top: 0,
      behavior: 'instant',
    })
  }
})

onUnmounted(() => {
  if (timeout.value) {
    clearTimeout(timeout.value)
  }
})

const pageTitle = computed(() => {
  return [topic.value?.title, cycle.value?.title || t('pages.topics'), $settings.value.title].join(' / ')
})

useHead({
  title: () => pageTitle.value,
})

if (topic.value) {
  useSeoMeta({
    title: pageTitle.value,
    ogTitle: pageTitle.value,
    description: topic.value.teaser,
    ogDescription: topic.value.teaser,
    ogImage: topic.value.cover ? $image(topic.value.cover) : undefined,
    twitterCard: 'summary_large_image',
  })
}

// Check for redirect
if (topic.value?.category) {
  if (route.params.topics !== topic.value.category.uri) {
    sendRedirect()
  }
} else if (route.params.topics !== 'topics') {
  sendRedirect()
}

function sendRedirect() {
  navigateTo(
    {name: 'topics-uuid', params: {topics: topic.value?.category?.uri || 'topics', uuid: topic.value?.uuid}},
    {redirectCode: 302, replace: true},
  )
}
</script>

<style scoped>
.back-link {
  font-weight: 600;
  color: #8a8a8c;
  text-decoration: none;
}

.back-link:hover {
  color: #f8abad;
}

.workout-hero {
  padding: 36px 40px;
  margin-bottom: 20px;
  background: linear-gradient(135deg, #fef5ee 0%, #fff 60%);
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
}

.hero-label {
  display: inline-block;
  padding: 4px 14px;
  margin-bottom: 12px;
  font-size: 13px;
  font-weight: 700;
  color: #4d4d4f;
  background: #f8abad;
  border-radius: 999px;
}

.workout-hero h1 {
  margin: 0;
  font-size: 32px;
  font-weight: 800;
  color: #4d4d4f;
}

.cover-card {
  margin-bottom: 20px;
  overflow: hidden;
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
}

.cover-img {
  display: block;
  width: 100%;
  max-height: 420px;
  object-fit: cover;
}

@media (width <= 576px) {
  .cover-img {
    max-height: 220px;
  }
}

.desc-card {
  padding: 24px 32px;
  margin-bottom: 20px;
  font-size: 16px;
  line-height: 1.7;
  color: #4d4d4f;
  white-space: pre-line;
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
}

@media (width <= 576px) {
  .desc-card {
    padding: 20px 16px;
  }
}

.workout-nav {
  display: flex;
  gap: 12px;
  justify-content: space-between;
  margin-top: 20px;
}

.wn-btn {
  display: flex;
  max-width: 48%;
  padding: 14px 20px;
  flex-direction: column;
  color: #4d4d4f;
  text-decoration: none;
  background: #fff;
  border: 1.5px solid rgb(77 77 79 / 8%);
  border-radius: 14px;
  transition: all 0.2s ease;
}

.wn-btn:hover {
  color: #4d4d4f;
  border-color: #f8abad;
  transform: translateY(-2px);
}

.wn-next {
  align-items: flex-end;
  text-align: right;
}

.wn-dir {
  font-size: 13px;
  font-weight: 700;
  color: #f1918d;
}

.wn-title {
  font-weight: 700;
}

@media (width <= 576px) {
  .workout-hero {
    padding: 24px 20px;
  }

  .workout-nav {
    flex-direction: column;
  }

  .wn-btn {
    max-width: 100%;
  }

  .wn-next {
    align-items: flex-start;
    text-align: left;
  }
}
</style>
