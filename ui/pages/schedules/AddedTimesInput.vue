<script setup>
  import { mdiDeleteOutline, mdiPlus } from '@mdi/js';
  import SelectInput from '@/components/SelectInput.vue';
  import TextInput from '@/components/TextInput.vue';
  import TimeInput from '@/components/TimeInput.vue';

  /**
   * The times that only take place on a special day.
   */
  const props = defineProps({
    label: { type: String, required: true },
    /** What can be chosen, from ACTIVITIES. */
    activities: { type: Array, required: true },
    /** The errors of the form. */
    errors: { type: Object, required: true },
  });

  const times = defineModel({ type: Array, required: true });

  const error = (index, field) => props.errors[`added_times.${index}.${field}`];

  function add() {
    const previous = times.value.at(-1);

    times.value.push({
      activity_type_description: previous?.activity_type_description ?? props.activities[0].value,
      start_time: null,
      end_time: null,
      language: previous?.language ?? 'English',
      note: null,
    });
  }
</script>

<template>
  <fieldset>
    <legend class="tw:mb-2 tw:text-sm tw:text-gray-600">{{ label }}</legend>
    <div
      v-for="(time, index) in times"
      :key="index"
      class="tw:mb-4 tw:grid tw:gap-3 tw:rounded tw:border tw:border-gray-200 tw:p-3 tw:sm:grid-cols-2"
    >
      <SelectInput
        v-model="time.activity_type_description"
        density="compact"
        :error="error(index, 'activity_type_description')"
        :items="activities"
        label="What is it?*"
      />
      <TextInput
        v-model="time.language"
        density="compact"
        :error="error(index, 'language')"
        label="Language"
      />
      <TimeInput
        v-model="time.start_time"
        density="compact"
        :error="error(index, 'start_time')"
        label="Start time*"
      />
      <TimeInput
        v-model="time.end_time"
        clearable
        density="compact"
        :error="error(index, 'end_time')"
        label="End time"
      />
      <div class="tw:flex tw:items-start tw:gap-3 tw:sm:col-span-2">
        <TextInput
          v-model="time.note"
          density="compact"
          :error="error(index, 'note')"
          label="Note for visitors"
        />
        <v-btn
          :aria-label="`Remove time ${index + 1}`"
          density="comfortable"
          :icon="mdiDeleteOutline"
          variant="text"
          @click="times.splice(index, 1)"
        />
      </div>
    </div>
    <v-btn :prepend-icon="mdiPlus" size="small" variant="text" @click="add">Add a time</v-btn>
  </fieldset>
</template>
