<script setup>
  import { ref } from 'vue';
  import { http, notify, useForm } from '@/plugins';
  import DialogModal from './DialogModal.vue';
  import PrimaryButton from './PrimaryButton.vue';
  import SecondaryButton from './SecondaryButton.vue';
  import TextInput from './TextInput.vue';

  /**
   * Put a button in this component to ask for the password before it works.
   * Fortify remembers the answer for a while, so it isn't asked every time.
   */
  const emit = defineEmits(['confirmed']);

  const isAsking = ref(false);
  const form = useForm({ password: '' });

  const start = async () => {
    try {
      const { data } = await http.get('/api/v1/user/confirmed-password-status');
      data.confirmed ? emit('confirmed') : (isAsking.value = true);
    } catch (error) {
      notify.errorFromResponse(error);
    }
  };

  const close = () => {
    isAsking.value = false;
    form.reset();
    form.clearErrors();
  };

  const confirm = () =>
    form.post('/api/v1/user/confirm-password', {
      onSuccess: () => {
        close();
        emit('confirmed');
      },
    });
</script>

<template>
  <span>
    <span @click="start"><slot /></span>

    <DialogModal v-if="isAsking" @close="close">
      <template #title>Confirm your password</template>

      <template #content>
        <form id="confirm-password" @submit.prevent="confirm">
          <p class="tw:mb-4">Please enter your password to continue.</p>
          <TextInput
            v-model="form.password"
            autocomplete="current-password"
            autofocus
            :error="form.errors.password"
            label="Password"
            type="password"
          />
        </form>
      </template>

      <template #footer>
        <SecondaryButton @click="close">Cancel</SecondaryButton>
        <PrimaryButton
          class="tw:ml-3"
          form="confirm-password"
          :loading="form.processing"
          type="submit"
        >
          Confirm
        </PrimaryButton>
      </template>
    </DialogModal>
  </span>
</template>
