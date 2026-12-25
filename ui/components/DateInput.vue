<script setup>
  import { computed } from 'vue';
  import dayjs from '@/utils/date';

  defineProps({
    error: { type: [String, Array], default: '' },
  });

  /**
   * Text such as "2026-12-25", like the API uses. A Date object also has a
   * time and a timezone, which can turn it into the day before.
   */
  const model = defineModel({ type: String, default: null });

  const date = computed({
    get: () => (model.value ? dayjs(model.value).toDate() : null),
    set: (value) => (model.value = value ? dayjs(value).format('YYYY-MM-DD') : null),
  });
</script>

<template>
  <v-date-input
    v-bind="$attrs"
    v-model="date"
    color="primary"
    :error-messages="error"
    hide-actions
    hide-details="auto"
    input-format="dd/mm/yyyy"
    prepend-icon=""
    prepend-inner-icon="$calendar"
  />
</template>
