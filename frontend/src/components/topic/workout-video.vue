<template>
  <div class="video-slot">
    <!-- Вкладки видны только если источников больше одного -->
    <div v-if="videos.length > 1" class="video-tabs">
      <button
        v-for="(video, idx) in videos"
        :key="idx"
        type="button"
        class="vtab"
        :class="{active: idx === activeIdx}"
        @click="switchTab(idx)"
      >
        <span class="dot" :style="{background: serviceOf(video).color}" />
        {{ serviceOf(video).title }}
      </button>
    </div>

    <div class="video-frame">
      <div v-if="!activated" class="vf-poster" @click="activated = true">
        <img v-if="!posterBroken" :src="posterUrl" class="vf-img" @error="posterBroken = true" />
        <div class="vf-play">
          <VespFa icon="play" />
        </div>
      </div>
      <div v-else class="ratio ratio-16x9">
        <PlayerEmbed :url="activeUrl" :autoplay="true" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import {embedLink} from '~/components/editor/blocks/embed'

const props = defineProps({
  videos: {
    type: Array as PropType<Record<string, any>[]>,
    required: true,
  },
})

const services: Record<string, {title: string; color: string}> = {
  youtube: {title: 'YouTube', color: '#ff0033'},
  kinescope: {title: 'Кинескоп', color: '#7c5cfc'},
  vk: {title: 'VK', color: '#0077ff'},
  rutube: {title: 'Rutube', color: '#4d4d4f'},
  vimeo: {title: 'Vimeo', color: '#17b3e8'},
  peertube: {title: 'PeerTube', color: '#f1680d'},
}

const activeIdx = ref(0)
const activated = ref(false)
const posterBroken = ref(false)

function serviceOf(video: Record<string, any>) {
  return services[video.service] || {title: video.service || 'Видео', color: '#f1918d'}
}

const activeVideo = computed(() => props.videos[activeIdx.value] || props.videos[0])

const posterUrl = computed(() => {
  const v = activeVideo.value
  return v?.service && v?.id ? getApiUrl() + 'poster/embed/' + v.service + '/' + v.id : ''
})

const activeUrl = computed(() => {
  const v = activeVideo.value
  return embedLink(v?.service, v?.id) || v?.url || ''
})

function switchTab(idx: number) {
  activeIdx.value = idx
  activated.value = false
  posterBroken.value = false
}
</script>

<style scoped>
.video-slot {
  margin: 16px 0;
}

.video-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 12px;
}

.vtab {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 7px 16px;
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  color: #8a8a8c;
  cursor: pointer;
  background: #faf8f6;
  border: 1.5px solid transparent;
  border-radius: 999px;
  transition: all 0.2s ease;
}

.vtab:hover {
  border-color: rgb(248 171 173 / 50%);
}

.vtab.active {
  color: #4d4d4f;
  background: #fff;
  border-color: #f8abad;
  box-shadow: 0 2px 8px rgb(248 171 173 / 25%);
}

.dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.video-frame {
  overflow: hidden;
  background: #4d4d4f;
  border-radius: 16px;
}

.vf-poster {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 16 / 9;
  cursor: pointer;
  background: linear-gradient(135deg, #f8abad 0%, #f1918d 100%);
}

.vf-img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.vf-play {
  position: relative;
  z-index: 1;
  display: flex;
  width: 72px;
  height: 72px;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  color: #f1918d;
  background: rgb(255 255 255 / 92%);
  border-radius: 50%;
  box-shadow: 0 8px 24px rgb(77 77 79 / 25%);
  transition: transform 0.2s ease;
}

.vf-poster:hover .vf-play {
  transform: scale(1.08);
}
</style>
