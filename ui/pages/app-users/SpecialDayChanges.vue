<script setup>
  import TimetableTimes from './TimetableTimes.vue';

  defineProps({
    /** What is different on a special day, as the API returns it. */
    changes: { type: Array, required: true },
  });
</script>

<template>
  <div v-for="(change, index) in changes" :key="index" class="tw:mb-2 tw:last:mb-0">
    <p>
      {{ change.usual_times }}<template v-if="change.reason"> ({{ change.reason }})</template>
    </p>
    <TimetableTimes :schedules="change.schedules" show-descriptions />
  </div>
</template>
