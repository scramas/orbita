<template>
  <div class="workout-content">
    <!-- Прогресс -->
    <div v-if="totalItems" class="progress-card">
      <span class="pc-label">Прогресс</span>
      <div class="progress-track">
        <div class="progress-fill" :style="{width: progressPct + '%'}" />
      </div>
      <span class="pc-value">{{ progressPct }}%</span>
    </div>

    <!-- Секции (без заголовков будет одна общая карточка) -->
    <div v-for="(section, idx) in renderSections" :key="idx" class="lesson-card">
      <div v-if="section.title" class="sec-head">
        <div class="sec-num">{{ String(section.num).padStart(2, '0') }}</div>
        <div class="sec-title" v-html="section.title" />
      </div>

      <template v-for="item in section.items" :key="item.key">
        <TopicWorkoutVideo v-if="item.type === 'video-group'" :videos="item.videos" />
        <TopicBlockParagraph v-else-if="item.type === 'paragraph'" :block="item" />
        <TopicBlockHeader v-else-if="item.type === 'header'" :block="item" />
        <TopicBlockImage v-else-if="item.type === 'image'" :block="item" :max-width="837" />
        <TopicBlockVideo v-else-if="item.type === 'video'" :block="item" :max-width="837" />
        <TopicBlockAudio v-else-if="item.type === 'audio'" :block="item" />
        <TopicBlockFile v-else-if="item.type === 'file'" :block="item" :max-width="837" />
        <TopicBlockCode v-else-if="item.type === 'code'" :block="item" />
        <ul v-else-if="item.type === 'list'" class="ex-list">
          <li
            v-for="(ex, exIdx) in item.data.items"
            :key="exIdx"
            class="ex-row"
            :class="{done: isDone(item.key, exIdx)}"
            @click="toggle(item.key, exIdx)"
          >
            <span class="ex-check"><VespFa icon="check" /></span>
            <span class="ex-name" v-html="itemText(ex)" />
          </li>
        </ul>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps({
  topic: {
    type: Object as PropType<VespTopic>,
    required: true,
  },
})

// Убираем H1 (он выведен в hero сверху страницы)
const allBlocks = computed(() => {
  const blocks = props.topic.content?.blocks || []
  const headerIdx = blocks.findIndex((i: any) => i.type === 'header' && i.data.level === 1)
  return headerIdx > -1 ? blocks.toSpliced(headerIdx, 1) : blocks
})

// Идущие подряд видео-блоки склеиваем в один слот с вкладками (YouTube / Кинескоп / VK)
function groupBlocks(blocks: any[]): any[] {
  const items: any[] = []
  let videos: any[] = []
  const flush = () => {
    if (!videos.length) {
      return
    }
    items.push({type: 'video-group', videos})
    videos = []
  }
  for (const block of blocks) {
    if (block.type === 'embed' && block.data?.url) {
      videos.push(block.data)
    } else {
      flush()
      items.push(block)
    }
  }
  flush()
  return items
}

const firstHeaderIdx = computed(() => {
  return allBlocks.value.findIndex((i: any) => i.type === 'header' && i.data.level <= 3)
})

// Собираем секции: без заголовков — одна карточка со всем содержимым
const renderSections = computed(() => {
  const result: Record<string, any>[] = []

  if (firstHeaderIdx.value === -1) {
    result.push({title: null, num: null, items: groupBlocks(allBlocks.value)})
  } else {
    const intro = allBlocks.value.slice(0, firstHeaderIdx.value)
    if (intro.length) {
      result.push({title: null, num: null, items: groupBlocks(intro)})
    }

    let current: Record<string, any> | undefined
    let num = 0
    for (const block of allBlocks.value.slice(firstHeaderIdx.value)) {
      if (block.type === 'header' && block.data.level <= 3) {
        num++
        current = {title: block.data.text, num, blocks: []}
        result.push(current)
      } else if (current) {
        current.blocks.push(block)
      }
    }
    result.forEach((section) => {
      if (section.blocks) {
        section.items = groupBlocks(section.blocks)
        delete section.blocks
      }
    })
  }

  // Стабильные уникальные ключи блоков (нельзя полагаться на block.id — он может быть пустым)
  let counter = 0
  result.forEach((section) => {
    section.items.forEach((item: any) => {
      item.key = 'k' + counter++
    })
  })
  return result
})

// Совместимость: @editorjs/list v1 отдаёт строки, v2 — объекты
function itemText(item: any): string {
  return typeof item === 'string' ? item : item?.content || item?.text || ''
}

// Чек-лист: прогресс хранится в localStorage по uuid тренировки
const storageKey = 'workout-progress-' + props.topic.uuid
const checked = ref<string[]>([])

const totalItems = computed(() => {
  let total = 0
  for (const section of renderSections.value) {
    for (const item of section.items) {
      if (item.type === 'list' && Array.isArray(item.data?.items)) {
        total += item.data.items.length
      }
    }
  }
  return total
})

// Считаем только отметки существующих пунктов (в браузере могут остаться старые)
const validKeys = computed(() => {
  const keys = new Set<string>()
  for (const section of renderSections.value) {
    for (const item of section.items) {
      if (item.type === 'list' && Array.isArray(item.data?.items)) {
        item.data.items.forEach((_: any, idx: number) => keys.add(itemKey(item.key, idx)))
      }
    }
  }
  return keys
})

const doneItems = computed(() => {
  return checked.value.filter((key) => validKeys.value.has(key)).length
})

const progressPct = computed(() => {
  if (!totalItems.value) {
    return 0
  }
  return Math.min(100, Math.round((doneItems.value / totalItems.value) * 100))
})

function itemKey(blockKey: string, itemIdx: number) {
  return blockKey + ':' + itemIdx
}

function isDone(blockKey: string, itemIdx: number) {
  return checked.value.includes(itemKey(blockKey, itemIdx))
}

function toggle(blockKey: string, itemIdx: number) {
  const key = itemKey(blockKey, itemIdx)
  const idx = checked.value.indexOf(key)
  if (idx > -1) {
    checked.value.splice(idx, 1)
  } else {
    checked.value.push(key)
  }
  localStorage.setItem(storageKey, JSON.stringify(checked.value))
}

onMounted(() => {
  try {
    const saved: string[] = JSON.parse(localStorage.getItem(storageKey) || '[]')
    // Вычищаем отметки, которым нет соответствующих пунктов
    checked.value = saved.filter((key) => validKeys.value.has(key))
    localStorage.setItem(storageKey, JSON.stringify(checked.value))
  } catch (e) {
  }
})
</script>

<style scoped>
/* Карточка секции */
.lesson-card {
  padding: 32px 36px;
  margin-bottom: 20px;
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 2px 8px rgb(77 77 79 / 6%), 0 12px 32px rgb(77 77 79 / 6%);
}

.sec-head {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 18px;
}

.sec-num {
  display: flex;
  width: 44px;
  height: 44px;
  align-items: center;
  justify-content: center;
  font-size: 15px;
  font-weight: 800;
  color: #fff;
  background: linear-gradient(135deg, #f8abad 0%, #f1918d 100%);
  border-radius: 14px;
  flex-shrink: 0;
}

.sec-title {
  font-size: 20px;
  font-weight: 800;
  line-height: 1.3;
  color: #4d4d4f;
}

/* Прогресс */
.progress-card {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 20px 28px;
  margin: 0 0 20px;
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

/* Список упражнений */
.ex-list {
  padding: 0;
  margin: 16px 0 0;
  list-style: none;
}

.ex-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  margin-bottom: 8px;
  cursor: pointer;
  background: #faf8f6;
  border: 1.5px solid transparent;
  border-radius: 14px;
  transition: all 0.2s ease;
  user-select: none;
}

.ex-row:hover {
  background: #fef5ee;
  border-color: rgb(248 171 173 / 40%);
}

.ex-check {
  display: flex;
  width: 26px;
  height: 26px;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  color: transparent;
  background: #fff;
  border: 2px solid rgb(77 77 79 / 20%);
  border-radius: 50%;
  flex-shrink: 0;
  transition: all 0.2s ease;
}

.ex-row.done {
  opacity: 0.6;
}

.ex-row.done .ex-check {
  color: #fff;
  background: #f8abad;
  border-color: #f8abad;
}

.ex-row.done .ex-name {
  text-decoration: line-through;
}

.ex-name {
  line-height: 1.4;
}

/* Аккуратная типографика текста внутри карточек */
.lesson-card :deep(p) {
  margin: 0 0 14px;
  font-size: 16px;
  line-height: 1.7;
  color: #4d4d4f;
}

.lesson-card :deep(p:last-child) {
  margin-bottom: 0;
}

.lesson-card :deep(h1),
.lesson-card :deep(h2),
.lesson-card :deep(h3),
.lesson-card :deep(h4),
.lesson-card :deep(h5),
.lesson-card :deep(h6) {
  margin: 18px 0 10px;
  font-weight: 800;
  line-height: 1.3;
  color: #4d4d4f;
}

.lesson-card :deep(h4) {
  font-size: 18px;
}

.lesson-card :deep(h5),
.lesson-card :deep(h6) {
  font-size: 16px;
}

.lesson-card :deep(a) {
  color: #f1918d;
  font-weight: 600;
}

.lesson-card :deep(img) {
  border-radius: 16px;
}

.lesson-card :deep(b),
.lesson-card :deep(strong) {
  font-weight: 800;
}

@media (width <= 576px) {
  .lesson-card {
    padding: 20px 16px;
  }
}
</style>
