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

    <!-- Разделы -->
    <div class="cards-grid">
      <NuxtLink v-for="card in cards" :key="card.title" :to="card.to" class="card" :class="{accent: card.accent}">
        <div class="card-icon">
          <VespFa :icon="card.icon" fixed-width />
        </div>
        <div class="card-title">
          {{ card.title }}
        </div>
        <div class="card-text">
          {{ card.text }}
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

const cards = [
  {icon: 'globe', title: 'Мой путь', text: 'С чего начать? Как продлить? Где найти? Куда идти?', to: '/user/profile', accent: false},
  {icon: 'sun', title: 'Активное утро', text: 'Зарядись энергией с самого начала дня', to: '/training', accent: true},
  {icon: 'wallet', title: 'Мой абонемент', text: 'Управление подпиской и доступом к материалам', to: '/user/subscription', accent: true},
  {icon: 'play', title: 'Тренируйся', text: 'Программы тренировок для любого уровня', to: '/training', accent: false},
  {icon: 'image', title: 'Вдохновляйся', text: 'Истории, практики и мотивация каждый день', to: '/blog', accent: false},
  {icon: 'face-smile', title: 'Наслаждайся', text: 'Учись получать удовольствие от процесса', to: '/blog', accent: false},
  {icon: 'music', title: 'Расслабляйся', text: 'Техники восстановления и медитации', to: '/blog', accent: false},
  {icon: 'list', title: 'Питание', text: 'Рецепты и рекомендации по питанию', to: '/blog', accent: false},
  {icon: 'file', title: 'Адекватное питание', text: 'Без диет и ограничений — только баланс', to: '/blog', accent: false},
  {icon: 'calendar', title: 'Дневник питания', text: 'Отслеживай свой рацион и прогресс', to: '/blog', accent: false},
  {icon: 'undo', title: '«Перезагрузка: тело, еда, голова»', text: 'Комплект, который запускает реальные изменения', to: '/training', accent: false},
  {icon: 'question', title: 'Практикум «Идеальная тарелка без подсчётов»', text: 'Научись составлять сбалансированный рацион интуитивно', to: '/training', accent: true},
]

const {$settings} = useNuxtApp()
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
  display: flex;
  flex-direction: column;
  padding: 32px;
  text-decoration: none;
  cursor: pointer;
  background: #fff;
  border: 1px solid transparent;
  border-radius: 20px;
  box-shadow: var(--shadow-card);
  transition: all 0.3s;
}

.card:hover {
  border-color: var(--brand);
  box-shadow: var(--shadow-hover);
  transform: translateY(-4px);
}

.card.accent {
  background: var(--brand);
}

.card-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  margin-bottom: 20px;
  color: var(--dark);
  background: var(--brand-soft);
  border-radius: 50%;
}

.card.accent .card-icon {
  background: #fff;
}

.card-icon svg {
  width: 26px;
  height: 26px;
}

.card-title {
  margin-bottom: 10px;
  font-size: 20px;
  font-weight: 700;
  line-height: 1.25;
  color: var(--dark);
}

.card-text {
  flex-grow: 1;
  font-size: 14px;
  line-height: 1.55;
  color: var(--ink-soft);
}

.card.accent .card-text {
  color: var(--dark);
  opacity: 0.85;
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
