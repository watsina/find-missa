<script setup>
  import { useId } from 'vue';
  import DialogModal from './DialogModal.vue';
  import PrimaryButton from './PrimaryButton.vue';
  import SecondaryButton from './SecondaryButton.vue';

  /**
   * A pop-up with a form, and buttons to cancel or save.
   *
   * The browser doesn't check the fields. Laravel does, so that every message
   * looks the same.
   */
  defineProps({
    title: { type: String, required: true },
    button: { type: String, default: 'Save' },
    isSaving: { type: Boolean, default: false },
    canSave: { type: Boolean, default: true },
    twoColumns: { type: Boolean, default: false },
    maxWidth: { type: [String, Number], default: 500 },
  });

  const emit = defineEmits(['submit', 'close']);

  const formId = useId();
</script>

<template>
  <DialogModal :max-width="maxWidth" scrollable @close="emit('close')">
    <template #title>{{ title }}</template>

    <template #content>
      <form
        :id="formId"
        class="tw:grid tw:gap-4"
        :class="{ 'tw:sm:grid-cols-2': twoColumns }"
        novalidate
        @submit.prevent="emit('submit')"
      >
        <slot />
      </form>
    </template>

    <template #footer>
      <!-- For other buttons. -->
      <slot name="actions" />
      <SecondaryButton @click="emit('close')">Cancel</SecondaryButton>
      <PrimaryButton
        class="tw:ml-3"
        :disabled="!canSave"
        :form="formId"
        :loading="isSaving"
        type="submit"
      >
        {{ button }}
      </PrimaryButton>
    </template>
  </DialogModal>
</template>
