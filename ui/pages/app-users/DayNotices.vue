<script setup>
  import { mdiCalendarStar, mdiChurch } from '@mdi/js';

  defineProps({
    day: { type: Object, required: true },
  });

  // Colours of the theme that stay readable, unlike white on white.
  const COLORS = {
    white: 'warning',
    red: 'error',
    green: 'success',
    purple: 'purple',
    rose: 'pink-lighten-1',
    black: 'grey-darken-3',
  };
</script>

<template>
  <div class="tw:space-y-2">
    <v-alert
      v-if="day.public_holiday"
      color="info"
      :icon="mdiCalendarStar"
      :title="`Public holiday in ${day.country}: ${day.public_holiday}`"
      variant="tonal"
    >
      Some churches have other times on public holidays. Please check with the church if a time is
      marked “not confirmed”.
    </v-alert>

    <v-alert
      v-for="holiday in day.holidays"
      :key="holiday.name"
      :color="COLORS[holiday.liturgical_color] ?? COLORS.white"
      :icon="mdiCalendarStar"
      :title="holiday.name"
      variant="tonal"
    >
      <v-chip
        v-if="holiday.is_holy_day_of_obligation"
        :prepend-icon="mdiChurch"
        size="small"
        variant="elevated"
      >
        Holy Day of Obligation
      </v-chip>
      <p v-if="holiday.description" class="tw:mt-2">{{ holiday.description }}</p>
    </v-alert>
  </div>
</template>
