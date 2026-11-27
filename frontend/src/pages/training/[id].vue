<template>
  <div>
    <NuxtLink to="/training" class="d-inline-block mb-3">
      &larr; Все тренинги
    </NuxtLink>

    <div class="cycle-header">
      <h1>{{ cycle.title }}</h1>
      <div v-if="cycle.description" class="cycle-desc">
        {{ cycle.description }}
      </div>
    </div>

    <template v-if="cycle.access">
      <BOverlay :show="loading" opacity="0.5" class="topics">
        <template v-if="topics.length">
          <TopicIntro v-for="topic in topics" :key="topic.id" :topic="topic" />
        </template>
        <div v-else class="alert alert-info">
          В этом цикле пока нет тренировок
        </div>
      </BOverlay>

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
const {data: cycle, error} = await useCustomFetch('web/cycles/' + route.params.id)
if (error.value) {
  showError({statusCode: error.value.statusCode || 500, statusMessage: error.value.statusMessage || 'Server Error'})
}

const topics = ref<VespTopic[]>([])
const total = ref(0)
const loading = ref(false)
const page = ref(1)
const limit = 12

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

if (cycle.value?.access) {
  await fetchTopics()
}

useHead({
  title: () => [cycle.value?.title, 'Тренинги', $settings.value.title].filter(Boolean).join(' / '),
})
</script>

<style scoped>
.cycle-header {
  margin-bottom: 24px;
}

.cycle-desc {
  margin-top: 8px;
  font-size: 16px;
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
</style>
