<script setup>
  import { mdiCalendarAlert } from '@mdi/js';
  import dayjs from '@/utils/date';

  defineProps({
    /** Years without any public holidays. */
    missingYears: { type: Array, required: true },
    /** Holidays that are close, but whose date can still change. */
    unconfirmed: { type: Array, required: true },
  });

  const holidaysOf = (year) => ({ name: 'holidays.index', query: { tab: 'public', year } });
</script>

<template>
  <div class="tw:space-y-4">
    <v-alert
      v-for="year in missingYears"
      :key="year"
      color="warning"
      :icon="mdiCalendarAlert"
      :title="`The public holidays of ${year} are missing`"
      variant="tonal"
    >
      Without them, visitors see the usual times on those days.
      <template #append>
        <v-btn :to="holidaysOf(year)" variant="outlined">Add them</v-btn>
      </template>
    </v-alert>

    <v-alert
      v-for="holiday in unconfirmed"
      :key="holiday.id"
      color="info"
      :icon="mdiCalendarAlert"
      :title="`Is ${holiday.name} on ${dayjs(holiday.date).format('dddd D MMMM')}?`"
      variant="tonal"
    >
      This date wasn't confirmed yet when it was added.
      <template #append>
        <v-btn :to="holidaysOf(dayjs(holiday.date).year())" variant="outlined">Check it</v-btn>
      </template>
    </v-alert>
  </div>
</template>
