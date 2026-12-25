<script setup>
  import { notify } from '@/plugins';
</script>

<template>
  <!-- The key gives a new message its full time on the screen. -->
  <v-snackbar
    v-if="notify.text"
    :key="notify.text"
    :color="notify.color"
    model-value
    @update:model-value="notify.close()"
  >
    {{ notify.text }}
    <template #actions>
      <v-btn density="compact" size="small" variant="plain" @click="notify.close()">Close</v-btn>
    </template>
  </v-snackbar>
</template>
