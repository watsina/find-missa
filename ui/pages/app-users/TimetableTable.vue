<script setup>
  import TimetableTimes from './TimetableTimes.vue';

  defineProps({
    /** The days with their schedules, as the API returns them. */
    days: { type: Array, required: true },
    /** Say what each time is, for a table with more than one type of activity. */
    showDescriptions: { type: Boolean, default: false },
  });
</script>

<template>
  <v-table density="comfortable">
    <tbody>
      <tr v-for="day in days" :key="day.label">
        <th class="tw:w-2/5 tw:py-3! tw:align-top tw:font-medium!" scope="row">
          {{ day.label }}
          <div v-if="day.date" class="tw:text-sm tw:font-normal tw:text-gray-600">
            {{ day.date }}
          </div>
        </th>
        <td class="tw:py-3!">
          <TimetableTimes :schedules="day.schedules" :show-descriptions="showDescriptions" />
        </td>
      </tr>
    </tbody>
  </v-table>
</template>
