<script setup>
  import { computed } from 'vue';
  import { usualTimesOn } from '@/utils/usualTimes';
  import TimeInput from '@/components/TimeInput.vue';

  /**
   * The usual times of a church on the days of a special day. Clear one to
   * cancel it, or choose a new time to move it.
   */
  const props = defineProps({
    /** All schedules of the church. */
    schedules: { type: Array, required: true },
    /** The form, which says on which days and for which activity. */
    specialDay: { type: Object, required: true },
  });

  const cancelled = defineModel('cancelled', { type: Array, required: true });
  const moved = defineModel('moved', { type: Array, required: true });

  const times = computed(() => usualTimesOn(props.specialDay, props.schedules));

  const isCancelled = (time) => cancelled.value.includes(time);
  const newTime = (time) => moved.value.find(({ from }) => from === time)?.to ?? null;

  function move(time, to) {
    const others = moved.value.filter(({ from }) => from !== time);

    moved.value = to && to !== time ? [...others, { from: time, to }] : others;
  }

  function toggle(time) {
    move(time, null);
    cancelled.value = isCancelled(time)
      ? cancelled.value.filter((other) => other !== time)
      : [...cancelled.value, time].sort();
  }
</script>

<template>
  <fieldset>
    <legend class="tw:mb-1 tw:text-sm tw:text-gray-600">
      Usual times. Clear the ones that don’t take place, or enter a new time.
    </legend>
    <p v-if="!times.length" class="tw:text-sm">There are no usual times on these days.</p>
    <div
      v-for="{ time, description } in times"
      :key="time"
      class="tw:flex tw:items-center tw:justify-between tw:gap-3 tw:py-1"
    >
      <v-checkbox
        color="primary"
        density="compact"
        hide-details
        :model-value="!isCancelled(time)"
        @update:model-value="toggle(time)"
      >
        <template #label>
          <span :class="{ 'tw:line-through': isCancelled(time) }">
            <strong>{{ time }}</strong>
            <span class="tw:ml-2 tw:text-sm">{{ description }}</span>
          </span>
        </template>
      </v-checkbox>
      <TimeInput
        class="tw:w-36 tw:flex-none"
        clearable
        density="compact"
        :disabled="isCancelled(time)"
        hide-details
        label="New time"
        :model-value="newTime(time)"
        @update:model-value="move(time, $event)"
      />
    </div>
  </fieldset>
</template>
