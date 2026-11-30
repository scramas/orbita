<template>
  <TopicWorkoutEditor :topic-id="topicId" />
</template>

<script setup lang="ts">
const topicId = Number(useRoute().params.id) || 0
</script>
