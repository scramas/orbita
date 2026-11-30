<template>
  <div>
    <NuxtLoadingIndicator color="var(--bs-primary)" />

    <div id="layout" :class="mainClasses">
      <AppNavbar :sidebar="!isAdmin" />

      <BContainer class="pt-4 flex-grow-1">
        <slot>
          <NuxtPage />
        </slot>
      </BContainer>

      <AppSidebar
        v-if="$isMobile"
        :show-pages="!hideWidgets.includes('pages')"
        :show-author="!hideWidgets.includes('author')"
        :show-search="!hideWidgets.includes('search')"
        :show-online="!hideWidgets.includes('online')"
        :show-levels="!hideWidgets.includes('levels')"
        :show-categories="!hideWidgets.includes('categories')"
        :show-tags="!hideWidgets.includes('tags')"
      />
      <AppFooter class="border-top" />
      <AppPayment />
    </div>
  </div>
</template>

<script setup lang="ts">
const {$settings, $variables, $image, $isMobile} = useNuxtApp()
const router = useRouter()
const route = useRoute()
const isAdmin = computed(() => {
  const route = router.currentRoute.value?.name as string
  return route && route.startsWith('admin')
})
const hideWidgets = computed(() => {
  const data = $variables.value?.HIDE_WIDGETS?.split(',').map((i) => i.trim().toLowerCase()) || []
  if ($variables.value?.COMMENTS_SHOW_ONLINE === '0') {
    data.push('online')
  }
  return data
})

const mainClasses = computed(() => {
  const arr = ['d-flex', 'flex-column', 'min-vh-100']
  if (route.name === 'blog') {
    arr.push('main-page')
  }
  return arr
})

function handleResize() {
  const width = import.meta.client ? window.innerWidth : 768
  $isMobile.value = width < 768
}

onMounted(() => {
  handleResize()
  window.addEventListener('resize', handleResize)
})

onUnmounted(() => {
  window.removeEventListener('resize', handleResize)
})

useHead(() => ({
  link: [{rel: 'canonical', href: $variables.value.SITE_URL + route.path.slice(1)}],
}))

const description = stripTags(String($settings.value.description))
useSeoMeta({
  title: $settings.value.title as string,
  ogTitle: $settings.value.title as string,
  description,
  ogDescription: description,
  ogImage: $settings.value.poster ? $image($settings.value.poster as VespFile) : undefined,
  twitterCard: 'summary_large_image',
})
</script>
