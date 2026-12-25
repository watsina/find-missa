<script setup>
  /**
   * The frame of every pop-up. Show and hide it with `v-if`, so that it starts
   * fresh each time it opens.
   */
  defineProps({
    maxWidth: { type: [String, Number], default: 500 },
  });

  const emit = defineEmits(['close']);
</script>

<template>
  <v-dialog :max-width="maxWidth" model-value persistent>
    <v-card rounded>
      <v-toolbar color="#f3f4f6" density="comfortable" flat tile>
        <v-toolbar-title class="tw:text-lg">
          <slot name="title" />
        </v-toolbar-title>
        <v-spacer />
        <v-btn aria-label="Close" icon="$close" size="small" @click="emit('close')" />
      </v-toolbar>

      <v-card-text>
        <slot name="content" />
      </v-card-text>

      <v-card-actions v-if="$slots.footer" class="tw:justify-end tw:bg-gray-100 tw:px-6 tw:py-4">
        <slot name="footer" />
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>
