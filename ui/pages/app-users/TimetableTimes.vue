<script setup>
  defineProps({
    /** The schedules of one day, as the API returns them. */
    schedules: { type: Array, required: true },
    /** Say what each time is, for a list with more than one type of activity. */
    showDescriptions: { type: Boolean, default: false },
  });

  // "Mass", "Confession" and "Adoration" only repeat the title of the card.
  const USUAL = ['Mass', 'Confession', 'Adoration'];

  const details = (schedule, showDescriptions) =>
    [
      (showDescriptions || !USUAL.includes(schedule.description)) && schedule.description,
      schedule.language,
      schedule.period,
      schedule.note,
    ]
      .filter(Boolean)
      .join(' · ');
</script>

<template>
  <div v-for="(schedule, index) in schedules" :key="index">
    <strong>
      {{ schedule.start_time }}{{ schedule.end_time ? ` - ${schedule.end_time}` : '' }}
    </strong>
    <span class="tw:ml-2 tw:text-sm tw:text-gray-600">
      {{ details(schedule, showDescriptions) }}
    </span>
  </div>
</template>
