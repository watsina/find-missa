<script setup>
  defineProps({
    /** The days with their schedules, as the API returns them. */
    days: { type: Array, required: true },
    /** Say what each time is, for a table with more than one type of activity. */
    showDescriptions: { type: Boolean, default: false },
  });

  // "Mass", "Confession" and "Adoration" only repeat the title of the table.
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
  <v-table density="comfortable">
    <tbody>
      <tr v-for="day in days" :key="day.label">
        <th class="tw:w-2/5 tw:py-3! tw:align-top tw:font-medium!" scope="row">{{ day.label }}</th>
        <td class="tw:py-3!">
          <div v-for="(schedule, index) in day.schedules" :key="index">
            <strong>
              {{ schedule.start_time }}{{ schedule.end_time ? ` - ${schedule.end_time}` : '' }}
            </strong>
            <span class="tw:ml-2 tw:text-sm tw:text-gray-600">
              {{ details(schedule, showDescriptions) }}
            </span>
          </div>
        </td>
      </tr>
    </tbody>
  </v-table>
</template>
