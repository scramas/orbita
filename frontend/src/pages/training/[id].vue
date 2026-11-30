<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <NuxtLink :to="cycle.parent_id ? '/training/' + cycle.parent_id : '/training'">
        &larr; {{ cycle.parent_id ? 'Назад к циклу' : 'Все тренинги' }}
      </NuxtLink>
      <BButton v-if="$scope('topics/put')" variant="primary" size="sm" :to="'/training/new?cycle=' + route.params.id">
        <VespFa icon="plus" class="fa-fw" />
        Добавить тренировку
      </BButton>
    </div>

    <div class="cycle-header">
      <h1>
        {{ cycle.title }}
        <span v-if="!cycle.active" class="inactive-badge">Неактивен</span>
      </h1>
      <div v-if="cycle.description" class="cycle-desc">
        {{ cycle.description }}
      </div>
    </div>

    <template v-if="cycle.access">
      <div v-if="user && progressTotal" class="progress-card mb-4">
        <span class="pc-label">Пройдено</span>
        <div class="progress-track">
          <div class="progress-fill" :style="{width: progressPct + '%'}" />
        </div>
        <span class="pc-value">{{ progressViewed }} / {{ progressTotal }}</span>
      </div>

      <div v-if="children.length" class="children-grid mb-4">
        <NuxtLink v-for="child in children" :key="child.id" :to="'/training/' + child.id" class="child-card">
          <div class="child-cover">
            <BImg
              v-if="child.cover?.id"
              :src="$image(child.cover, {w: 400, h: 200, fit: 'crop'})"
              :srcset="$image(child.cover, {w: 400, h: 200, fit: 'crop', dpr: 2}) + ' 2x'"
              class="child-img"
            />
            <div v-else class="child-icon">
              <VespFa :icon="child.access ? 'play' : 'lock'" size="2x" />
            </div>
            <span v-if="!child.active" class="inactive-badge child-badge">Неактивен</span>
          </div>
          <div class="child-body">
            <div class="child-title">{{ child.title }}</div>
            <div v-if="child.topics_count" class="child-meta">
              {{ plural(child.topics_count, 'тренировка|тренировки|тренировок') }}
            </div>
          </div>
        </NuxtLink>
      </div>

      <BOverlay :show="loading" opacity="0.5" class="topics">
        <template v-if="topics.length">
          <TopicIntro v-for="topic in topics" :key="topic.id" :topic="topic" />
        </template>
        <div v-else-if="!children.length && !scheduledTopics.length" class="alert alert-info">
          В этом цикле пока нет тренировок
        </div>
      </BOverlay>

      <div v-if="scheduledTopics.length" class="scheduled-list">
        <div v-for="item in scheduledTopics" :key="'sch-' + item.id" class="scheduled-card">
          <div class="sch-cover">
            <BImg
              v-if="item.cover?.id"
              :src="$image(item.cover, {w: 160, h: 120, fit: 'crop'})"
              class="sch-img"
              alt=""
            />
            <VespFa v-else icon="clock" size="2x" />
          </div>
          <div class="sch-body">
            <div class="sch-title">{{ item.title }}</div>
            <div class="sch-date">
              <VespFa icon="calendar" class="fa-fw" />
              Откроется {{ formatOpening(item.publish_at) }}
            </div>
          </div>
        </div>
      </div>

      <div v-if="canFetch" class="text-center mt-5">
        <BButton @click="loadMore">
          {{ $t('actions.load_more') }}
        </BButton>
      </div>
    </template>

    <div v-else class="cycle-locked">
      <VespFa icon="lock" size="3x" class="mb-3" />
      <div class="locked-title">Этот цикл пока вам закрыт</div>
      <div class="locked-text">
        Получите доступ, чтобы видеть все тренировки цикла
      </div>
      <div class="locked-actions">
        <BButton v-if="cycle.price" variant="primary" @click="onBuy">
          <VespFa icon="wallet" class="fa-fw" />
          Купить за {{ $price(cycle.price) }}
        </BButton>
        <BButton v-if="levelRequired" variant="light" @click="onSubscribe">
          <VespFa icon="lock-open" class="fa-fw" />
          Оформить подписку «{{ levelRequired.title }}»
        </BButton>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
const {$settings, $payment, $levels} = useNuxtApp()
const {user} = useAuth()
const {data: cycle, error} = await useCustomFetch('web/cycles/' + route.params.id)
if (error.value) {
  showError({statusCode: error.value.statusCode || 500, statusMessage: error.value.statusMessage || 'Server Error'})
}

const topics = ref<VespTopic[]>([])
const total = ref(0)
const loading = ref(false)
const page = ref(1)
const limit = 12

// Подциклы текущего цикла
const children = ref<any[]>([])
try {
  const {data: childrenData} = await useCustomFetch('web/cycles', {
    key: 'cycle-children-' + route.params.id,
    query: {parent_id: route.params.id},
  })
  if (childrenData.value?.rows) {
    children.value = childrenData.value.rows
  }
} catch (e) {
}

function plural(n: number, forms: string) {
  const [one, few, many] = forms.split('|')
  const mod10 = n % 10
  const mod100 = n % 100
  if (mod10 === 1 && mod100 !== 11) return n + ' ' + one
  if (mod10 >= 2 && mod10 <= 4 && (mod100 < 10 || mod100 >= 20)) return n + ' ' + few
  return n + ' ' + many
}

// Запланированные тренировки цикла (приходят вместе с циклом)
const scheduledTopics = computed(() => {
  // Администраторы и так видят неактивные тренировки в списке — не дублируем
  if (hasScope('topics/patch')) {
    return []
  }
  return cycle.value?.scheduled || []
})

function formatOpening(value: string) {
  if (!value) {
    return ''
  }
  const d = new Date(String(value).replace(' ', 'T'))
  if (isNaN(d.getTime())) {
    return ''
  }
  const date = d.toLocaleDateString('ru-RU', {day: 'numeric', month: 'long'})
  const time = d.toLocaleTimeString('ru-RU', {hour: '2-digit', minute: '2-digit'})
  return date + ' в ' + time
}

const canFetch = computed(() => total.value > page.value * limit)
const levelRequired = computed(() => {
  if (cycle.value?.level_id) {
    return $levels.value.find((i: VespLevel) => i.id === cycle.value.level_id)
  }
  return undefined
})

async function fetchTopics() {
  loading.value = true
  try {
    const data = await useGet('web/topics', {cycle_id: route.params.id, page: page.value, limit})
    total.value = data.total
    if (page.value === 1) {
      topics.value = data.rows
    } else {
      data.rows.forEach((i: VespTopic) => topics.value.push(i))
    }
  } catch (e) {
  } finally {
    loading.value = false
  }
}

async function loadMore() {
  page.value++
  await fetchTopics()
}

function onBuy() {
  $payment.value = {...cycle.value, is_cycle: true}
}

function onSubscribe() {
  if (levelRequired.value) {
    $payment.value = levelRequired.value
  }
}

// После успешной оплаты доступ открывается — подгружаем ленту
watch(
  () => cycle.value?.access,
  (value) => {
    if (value && !topics.value.length) {
      fetchTopics()
    }
  },
)

// Прогресс прохождения: тренировка засчитывается после просмотра
const progressViewed = ref(0)
const progressTotal = ref(0)
const progressPct = computed(() => {
  return progressTotal.value ? Math.round((progressViewed.value / progressTotal.value) * 100) : 0
})

const progressRows = ref<Record<string, any>[]>([])

async function fetchProgress() {
  try {
    const data = await useGet('web/topics', {cycle_id: route.params.id, limit: 0})
    progressRows.value = data.rows
    progressTotal.value = data.total || data.rows.length
  } catch (e) {
  }
}

// Тренировка засчитывается после просмотра её видео (флаг ставит страница тренировки)
onMounted(() => {
  progressViewed.value = progressRows.value.filter((i) => localStorage.getItem('workout-watched-' + i.uuid)).length
})

if (cycle.value?.access) {
  await fetchTopics()
  if (user.value) {
    await fetchProgress()
  }
}

useHead({
  title: () => [cycle.value?.title, 'Тренинги', $settings.value.title].filter(Boolean).join(' / '),
})
</script>

<style scoped>
.cycle-header {
  margin-bottom: 24px;
}

.inactive-badge {
  display: inline-block;
  padding: 3px 12px;
  font-size: 12px;
  font-weight: 700;
  vertical-align: middle;
  color: #fff;
  background: #8a8a8c;
  border-radius: 999px;
}

.cycle-desc {
  margin-top: 8px;
  font-size: 16px;
  color: #8a8a8c;
}

.progress-card {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 20px 28px;
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
}

.pc-label {
  font-size: 14px;
  font-weight: 700;
  color: #8a8a8c;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.progress-track {
  overflow: hidden;
  height: 10px;
  background: #faf8f6;
  border-radius: 999px;
  flex: 1;
}

.progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #f8abad, #f1918d);
  border-radius: 999px;
  transition: width 0.3s ease;
}

.pc-value {
  min-width: 44px;
  font-size: 16px;
  font-weight: 800;
  text-align: right;
  color: #4d4d4f;
}

.children-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 16px;
}

.child-card {
  display: block;
  overflow: hidden;
  color: inherit;
  text-decoration: none;
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.child-card:hover {
  color: inherit;
  box-shadow: 0 4px 12px rgb(77 77 79 / 10%), 0 16px 40px rgb(77 77 79 / 10%);
  transform: translateY(-2px);
}

.child-cover {
  position: relative;
  aspect-ratio: 2 / 1;
  background: linear-gradient(135deg, #f8abad 0%, #f1918d 100%);
}

.child-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.child-icon {
  display: flex;
  width: 100%;
  height: 100%;
  align-items: center;
  justify-content: center;
  color: #fff;
}

.child-badge {
  position: absolute;
  top: 10px;
  left: 10px;
}

.child-body {
  padding: 14px 18px 16px;
}

.child-title {
  font-weight: 700;
  line-height: 1.35;
}

.child-meta {
  margin-top: 4px;
  font-size: 13px;
  color: #8a8a8c;
}

.cycle-locked {
  padding: 60px 24px;
  text-align: center;
  color: #4d4d4f;
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
}

.locked-title {
  margin-bottom: 8px;
  font-size: 20px;
  font-weight: 700;
}

.locked-text {
  margin-bottom: 24px;
  color: #8a8a8c;
}

.locked-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  justify-content: center;
}

.scheduled-list {
  margin-top: 8px;
}

.scheduled-card {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 14px 20px;
  margin-bottom: 12px;
  background: #fff;
  border: 1.5px dashed rgb(77 77 79 / 15%);
  border-radius: 16px;
  opacity: 0.85;
}

.sch-cover {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 64px;
  height: 64px;
  flex-shrink: 0;
  overflow: hidden;
  color: #f8abad;
  background: #fef5ee;
  border-radius: 12px;
}

.sch-img {
  width: 64px;
  height: 64px;
  object-fit: cover;
}

.sch-title {
  font-weight: 700;
  color: #4d4d4f;
}

.sch-date {
  margin-top: 4px;
  font-size: 14px;
  color: #8a8a8c;
}

@media (width <= 576px) {
  .scheduled-card {
    padding: 12px 14px;
  }
}
</style>
