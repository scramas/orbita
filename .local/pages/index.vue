<template>
  <div class="home">
    <!-- Приветственный блок -->
    <section class="hero">
      <div class="hero-content">
        <span class="hero-label">Онлайн-пространство</span>
        <h1>Время выбирать себя</h1>
        <p>Твой путь к себе — без диет и срывов. Практики, питание и поддержка каждый день.</p>
        <div class="hero-actions">
          <NuxtLink to="/user/subscription" class="btn btn-accent">
            Начать
          </NuxtLink>
          <NuxtLink to="/user/profile" class="btn btn-outline">
            Мой путь
          </NuxtLink>
        </div>
      </div>
    </section>

    <!-- Быстрые действия -->
    <div class="chips">
      <NuxtLink v-for="chip in chips" :key="chip.title" :to="chip.to" class="chip">
        {{ chip.title }}
      </NuxtLink>
    </div>

    <!-- Анонс недели -->
    <NuxtLink to="/blog" class="live-card">
      <div class="live-info">
        <div class="live-badge">
          <div class="live-dot" />
          Прямое включение
        </div>
        <div>
          <div class="live-title">Новости и анонсы недели</div>
          <div class="live-subtitle">Смотреть сейчас &rarr;</div>
        </div>
      </div>
      <svg class="live-arrow" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M5 12h14M12 5l7 7-7 7" />
      </svg>
    </NuxtLink>

    <!-- Карточки: циклы (show_on_main) + страницы (position = main) -->
    <div v-if="cycles.length || pageBlocks.length" class="cards-grid page-cards">
      <NuxtLink
        v-for="cycle in cycles"
        :key="'cycle-' + cycle.id"
        :to="'/training/' + cycle.id"
        :class="['card', {'card-inactive': !cycle.active}]"
      >
        <div class="card-icon" :class="{'card-icon-img': cycle.cover}">
          <BImg v-if="cycle.cover" :src="$image(cycle.cover, {w: 108, h: 108, fit: 'crop'})" alt="" />
          <VespFa v-else :icon="cycle.access ? 'play' : 'lock'" fixed-width />
        </div>
        <div class="card-title">
          {{ cycle.title }}
        </div>
        <div v-if="cycle.description" class="card-text">
          {{ cycle.description }}
        </div>
        <div class="card-meta">
          <span v-if="cycle.access" class="access-ok">Доступ открыт</span>
          <span v-else-if="cycle.price">{{ $price(cycle.price) }}</span>
          <span v-else-if="cycle.level">По подписке</span>
          <span v-else>Бесплатно</span>
          <span v-if="!cycle.active" class="inactive-badge">Неактивен</span>
        </div>
      </NuxtLink>
      <NuxtLink v-for="page in pageBlocks" :key="page.id" :to="'/pages/' + page.alias" class="card">
        <div v-if="page.image || page.icon" class="card-icon" :class="{'card-icon-img': page.image}">
          <BImg v-if="page.image" :src="$image(page.image, {w: 108, h: 108, fit: 'crop'})" alt="" />
          <VespFa v-else :icon="page.icon" fixed-width />
        </div>
        <div class="card-title">
          {{ page.title || page.name }}
        </div>
        <div v-if="page.description" class="card-text">
          {{ page.description }}
        </div>
      </NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
// Ссылки карточек и чипов можно менять прямо здесь:
// '/blog' — лента постов, '/training' — циклы (заработает в Пакете 6),
// '/user/subscription' — абонемент, '/pages/alias' — страница из админки
const chips = [
  {title: 'С чего начать?', to: '/blog'},
  {title: 'Мой путь', to: '/user/profile'},
  {title: 'Вступить в чат', to: '/blog'},
  {title: 'Задать вопрос', to: '/blog'},
  {title: 'Продлить абонемент', to: '/user/subscription'},
]

const {$settings, $image} = useNuxtApp()

// Циклы с флагом show_on_main
const {data: mainCycles} = await useCustomFetch('web/cycles', {key: 'home-cycles', query: {main: 1}})
const cycles = computed((): Record<string, any>[] => mainCycles.value?.rows || [])

// Страницы с положением «На главной» (position = main)
const {data: mainPages} = await useCustomFetch('web/pages', {key: 'home-pages', query: {position: 'main'}})
const pageBlocks = computed((): Record<string, any>[] => {
  return (mainPages.value?.rows || []).filter((i: Record<string, any>) => !i.external && i.alias)
})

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
  title: () => $settings.value.title,
})
</script>

<style scoped>
.home {
  --brand: #f8abad;
  --brand-soft: #fef5ee;
  --dark: #4d4d4f;
  --ink-soft: #8a8a8c;
  --shadow-card: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
  --shadow-hover: 0 4px 12px rgb(248 171 173 / 25%), 0 16px 40px rgb(77 77 79 / 10%);
}

/* Hero */
.hero {
  position: relative;
  overflow: hidden;
  padding: 70px 60px;
  margin-bottom: 40px;
  color: #fff;
  background: var(--dark);
  border-radius: 20px;
}

.hero::before {
  position: absolute;
  top: -30%;
  right: -10%;
  width: 500px;
  height: 500px;
  content: '';
  background: radial-gradient(circle, rgb(248 171 173 / 35%) 0%, transparent 70%);
  border-radius: 50%;
}

.hero::after {
  position: absolute;
  bottom: -40%;
  left: -10%;
  width: 400px;
  height: 400px;
  content: '';
  background: radial-gradient(circle, rgb(248 171 173 / 15%) 0%, transparent 70%);
  border-radius: 50%;
}

.hero-content {
  position: relative;
  z-index: 1;
  max-width: 620px;
}

.hero-label {
  display: inline-block;
  padding: 6px 14px;
  margin-bottom: 24px;
  font-size: 12px;
  font-weight: 700;
  color: var(--dark);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  background: var(--brand);
  border-radius: 50px;
}

.hero h1 {
  margin-bottom: 20px;
  font-size: 52px;
  font-weight: 800;
  line-height: 1.05;
}

.hero p {
  max-width: 480px;
  margin-bottom: 36px;
  font-size: 18px;
  color: rgb(255 255 255 / 75%);
}

.hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
}

/* Кнопки */
.btn {
  display: inline-block;
  padding: 10px 22px;
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  text-decoration: none;
  cursor: pointer;
  border: none;
  border-radius: 10px;
  transition: all 0.25s;
}

.btn-accent {
  color: var(--dark);
  background: var(--brand);
}

.btn-accent:hover {
  color: var(--dark);
  background: #f5a09d;
  transform: translateY(-1px);
}

.btn-outline {
  color: #fff;
  background: transparent;
  border: 2px solid rgb(255 255 255 / 30%);
}

.btn-outline:hover {
  color: var(--brand);
  border-color: var(--brand);
}

/* Чипы */
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 40px;
}

.chip {
  padding: 12px 24px;
  font-size: 14px;
  font-weight: 600;
  color: var(--dark);
  text-decoration: none;
  cursor: pointer;
  background: #fff;
  border: 1.5px solid transparent;
  border-radius: 50px;
  transition: all 0.2s;
}

.chip:hover {
  color: var(--dark);
  border-color: var(--brand);
}

/* Анонс */
.live-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 28px 32px;
  margin-bottom: 40px;
  text-decoration: none;
  cursor: pointer;
  background: #fff;
  border-left: 4px solid var(--brand);
  border-radius: 20px;
  box-shadow: var(--shadow-card);
  transition: all 0.25s;
}

.live-card:hover {
  box-shadow: var(--shadow-hover);
  transform: translateY(-2px);
}

.live-info {
  display: flex;
  gap: 20px;
  align-items: center;
}

.live-badge {
  display: flex;
  gap: 8px;
  align-items: center;
  padding: 8px 16px;
  font-size: 12px;
  font-weight: 700;
  color: var(--dark);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  background: var(--brand-soft);
  border-radius: 50px;
}

.live-dot {
  width: 8px;
  height: 8px;
  background: var(--brand);
  border-radius: 50%;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%,
  100% {
    opacity: 1;
    transform: scale(1);
  }

  50% {
    opacity: 0.5;
    transform: scale(1.3);
  }
}

.live-title {
  font-size: 18px;
  font-weight: 700;
  color: var(--dark);
}

.live-subtitle {
  margin-top: 2px;
  font-size: 13px;
  color: var(--ink-soft);
}

.live-arrow {
  color: var(--ink-soft);
  transition: all 0.2s;
}

.live-card:hover .live-arrow {
  color: var(--dark);
  transform: translateX(4px);
}

/* Карточки */
.cards-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 24px;
}

.card {
  position: relative;
  display: flex;
  flex-direction: column;
  padding: 28px;
  overflow: hidden;
  text-decoration: none;
  cursor: pointer;
  background: #fff;
  border: 1px solid rgb(77 77 79 / 7%);
  border-radius: 24px;
  box-shadow: 0 1px 3px rgb(77 77 79 / 5%), 0 10px 28px rgb(77 77 79 / 6%);
  transition: transform 0.3s, box-shadow 0.3s, border-color 0.3s;
}

/* верхняя градиентная полоска — проявляется при наведении */
.card::before {
  position: absolute;
  top: 0;
  right: 0;
  left: 0;
  height: 3px;
  content: '';
  background: linear-gradient(90deg, #f8abad, #fcd9d0);
  opacity: 0;
  transition: opacity 0.3s;
}

/* стрелка в правом нижнем углу — проявляется при наведении */
.card::after {
  position: absolute;
  right: 22px;
  bottom: 18px;
  font-size: 20px;
  font-weight: 700;
  color: var(--brand);
  content: '\2192';
  opacity: 0;
  transform: translateX(-6px);
  transition: opacity 0.3s, transform 0.3s;
}

.card:hover {
  border-color: rgb(248 171 173 / 45%);
  box-shadow: 0 6px 16px rgb(248 171 173 / 18%), 0 18px 44px rgb(77 77 79 / 10%);
  transform: translateY(-5px);
}

.card:hover::before,
.card:hover::after {
  opacity: 1;
  transform: translateX(0);
}

.card-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 54px;
  height: 54px;
  margin-bottom: 18px;
  color: #fff;
  background: linear-gradient(135deg, #f8abad 0%, #f1918d 100%);
  border-radius: 16px;
  box-shadow: 0 8px 16px rgb(248 171 173 / 35%);
  transition: transform 0.3s;
}

.card:hover .card-icon {
  transform: scale(1.06) rotate(-4deg);
}

.card-icon svg {
  width: 24px;
  height: 24px;
}

/* Своя картинка-иконка заполняет весь сквиркл */
.card-icon-img {
  background: transparent;
  box-shadow: none;
}

.card-icon-img img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 16px;
}

.card-title {
  margin-bottom: 8px;
  font-size: 19px;
  font-weight: 800;
  line-height: 1.25;
  color: var(--dark);
  letter-spacing: -0.01em;
}

.card-text {
  flex-grow: 1;
  padding-bottom: 10px;
  overflow: hidden;
  font-size: 14px;
  line-height: 1.55;
  color: var(--ink-soft);
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
}

/* Карточки на главной: циклы и страницы */
.page-cards {
  margin-top: 24px;
}

.card-meta {
  display: flex;
  gap: 8px;
  align-items: center;
  padding-top: 10px;
  font-size: 13px;
  font-weight: 700;
  color: var(--ink-soft);
}

.access-ok {
  color: #2e7d32;
}

.card.card-inactive {
  opacity: 0.55;
}

.card.card-inactive:hover {
  opacity: 0.85;
}

.card.card-inactive .card-icon-img img {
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

/* Адаптив */
@media (width <= 968px) {
  .cards-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .hero {
    padding: 50px 36px;
  }

  .hero h1 {
    font-size: 38px;
  }
}

@media (width <= 640px) {
  .cards-grid {
    grid-template-columns: 1fr;
  }

  .hero {
    padding: 40px 24px;
  }

  .hero h1 {
    font-size: 30px;
  }

  .hero-actions {
    flex-direction: column;
  }

  .live-card {
    flex-direction: column;
    gap: 16px;
    align-items: flex-start;
  }

  .live-arrow {
    display: none;
  }

  .card {
    padding: 24px;
  }
}
</style>
