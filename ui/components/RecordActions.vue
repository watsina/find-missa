<script setup>
  import { mdiEyeOutline, mdiPencilOutline } from '@mdi/js';

  /** The buttons at the end of a row in a list. */
  defineProps({
    /** What the row is about, for people who use a screen reader. */
    name: { type: String, required: true },
    canEdit: { type: Boolean, default: false },
    /** The page of the record, if it has one. */
    to: { type: Object, default: null },
  });

  const emit = defineEmits(['edit']);
</script>

<template>
  <div class="tw:text-right tw:whitespace-nowrap">
    <v-btn
      v-if="canEdit"
      :aria-label="`Edit ${name}`"
      color="primary"
      :icon="mdiPencilOutline"
      variant="text"
      @click="emit('edit')"
    />
    <v-btn
      v-if="to"
      :aria-label="`Open ${name}`"
      color="primary"
      :icon="mdiEyeOutline"
      :to="to"
      variant="text"
    />
  </div>
</template>
