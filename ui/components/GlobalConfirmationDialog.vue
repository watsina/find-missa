<script setup>
  import { notify } from '@/plugins';
  import DangerButton from '@/components/DangerButton.vue';
  import DialogModal from '@/components/DialogModal.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
</script>

<template>
  <DialogModal v-if="notify.confirmation" @close="notify.answer(false)">
    <template #title>{{ notify.confirmation.title }}</template>

    <template #content>{{ notify.confirmation.message }}</template>

    <template #footer>
      <SecondaryButton @click="notify.answer(false)">Cancel</SecondaryButton>
      <DangerButton class="tw:ml-3" @click="notify.answer(true)">
        {{ notify.confirmation.button }}
      </DangerButton>
    </template>
  </DialogModal>
</template>
