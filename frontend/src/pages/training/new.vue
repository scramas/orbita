<template>
  <TopicWorkoutEditor :topic-id="0" :cycle-id="cycleId" />
</template>

<script setup lang="ts">
const cycleId = Number(useRoute().query.cycle) || null
</script>
