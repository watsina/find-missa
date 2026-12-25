<template>
  <v-dialog v-bind="$attrs" :max-width="maxWidth" :model-value="show" persistent>
    <v-card rounded>
      <v-toolbar color="#f3f4f6" density="comfortable" flat tile>
        <v-toolbar-title class="tw:text-lg">
          <slot name="title" />
        </v-toolbar-title>
        <v-spacer></v-spacer>
        <v-btn icon="$close" size="small" @click="$emit('close')"></v-btn>
      </v-toolbar>

      <v-card-text>
        <slot name="content" />
      </v-card-text>

      <v-card-actions
        class="tw:flex tw:flex-row tw:justify-end tw:px-6 tw:py-4 tw:text-right tw:bg-gray-100"
      >
        <slot name="footer" />
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup>
  defineProps({
    show: {
      type: Boolean,
      default: false,
    },
    maxWidth: {
      type: String,
      default: '500',
    },
  });

  defineEmits(['close']);
</script>
