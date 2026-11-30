<template>
  <div>
    <h1 class="mb-4">Тренинги</h1>

    <div v-if="cycles.length" class="cycles-grid">
      <NuxtLink
        v-for="cycle in cycles"
        :key="cycle.id"
        :to="'/training/' + cycle.id"
        :class="['cycle-card', {'cycle-inactive': !cycle.active}]"
      >
        <div class="cycle-cover">
          <BImg v-if="coverProps(cycle)" v-bind="coverProps(cycle)" lazy />
          <div v-if="!cycle.access" class="lock">
            <VespFa icon="lock" size="2x" />
          </div>
        </div>
        <div class="cycle-body">
          <div class="cycle-title">
            {{ cycle.title }}
          </div>
          <div v-if="cycle.description" class="cycle-desc">
            {{ cycle.description }}
          </div>
          <div class="cycle-meta">
            <span>Тренировок: {{ cycle.topics_count || 0 }}</span>
            <span v-if="cycle.access" class="access-ok">Доступ открыт</span>
            <span v-else-if="cycle.price">{{ $price(cycle.price) }}</span>
            <span v-else-if="cycle.level">По подписке</span>
            <span v-else>Бесплатно</span>
            <span v-if="!cycle.active" class="inactive-badge">Неактивен</span>
          </div>
        </div>
      </NuxtLink>
    </div>
    <div v-else class="alert alert-info">
      Пока нет доступных циклов
    </div>
  </div>
</template>

<script setup lang="ts">
const {$image, $settings} = useNuxtApp()
const {data} = await useCustomFetch('web/cycles', {key: 'training-cycles'})
const cycles = computed(() => data.value?.rows || [])

function coverProps(cycle: Record<string, any>) {
  if (!cycle.cover) {
    return undefined
  }
  return {
    src: $image(cycle.cover, {h: 300, fit: 'crop'}),
    srcset: $image(cycle.cover, {h: 300, dpr: 2, fit: 'crop'}) + ' 2x',
  }
}

useHead({
  title: () => ['Тренинги', $settings.value.title].join(' / '),
})
</script>

<style scoped>
.cycles-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 24px;
}

.cycle-card {
  overflow: hidden;
  text-decoration: none;
  background: #fff;
  border: 1px solid transparent;
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
  transition: all 0.3s;
}

.cycle-card:hover {
  border-color: #f8abad;
  box-shadow: 0 4px 12px rgb(248 171 173 / 25%), 0 16px 40px rgb(77 77 79 / 10%);
  transform: translateY(-4px);
}

.cycle-cover {
  position: relative;
  height: 180px;
  background: linear-gradient(135deg, #f8abad 0%, #fef5ee 100%);
}

.cycle-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.lock {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  background: rgb(77 77 79 / 45%);
}

.cycle-body {
  padding: 20px 24px 24px;
}

.cycle-title {
  margin-bottom: 8px;
  font-size: 18px;
  font-weight: 700;
  line-height: 1.25;
  color: #4d4d4f;
}

.cycle-desc {
  display: -webkit-box;
  margin-bottom: 12px;
  overflow: hidden;
  font-size: 14px;
  line-height: 1.5;
  color: #8a8a8c;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

.cycle-meta {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
  font-size: 13px;
  font-weight: 600;
  color: #8a8a8c;
}

.access-ok {
  color: #2e7d32;
}

.cycle-card.cycle-inactive {
  opacity: 0.55;
}

.cycle-card.cycle-inactive:hover {
  opacity: 0.85;
}

.cycle-card.cycle-inactive .cycle-cover img {
  filter: grayscale(0.7);
}

.inactive-badge {
  padding: 2px 10px;
  font-size: 12px;
  font-weight: 700;
  color: #fff;
  background: #8a8a8c;
  border-radius: 999px;
}

@media (width <= 968px) {
  .cycles-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (width <= 640px) {
  .cycles-grid {
    grid-template-columns: 1fr;
  }
}
</style>
