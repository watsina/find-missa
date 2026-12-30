<script setup>
  import TimetableTimes from './TimetableTimes.vue';

  defineProps({
    /** The days, as the API returns them. The slot can show something else than their schedules. */
    days: { type: Array, required: true },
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
          <slot :day="day"><TimetableTimes :schedules="day.schedules" /></slot>
        </td>
      </tr>
    </tbody>
  </v-table>
</template>
