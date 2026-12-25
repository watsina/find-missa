<script setup>
  import { notify, useForm } from '@/plugins';
  import FormSection from '@/components/FormSection.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import TextInput from '@/components/TextInput.vue';

  const form = useForm({ current_password: '', password: '', password_confirmation: '' });

  const submit = () =>
    form.put('/api/v1/user/password', {
      onSuccess: () => {
        form.reset();
        notify.success('Your password was changed.');
      },
    });
</script>

<template>
  <FormSection @submitted="submit">
    <template #title>Password</template>

    <template #description>Use a long password that you don't use anywhere else.</template>

    <template #form>
      <div class="tw:space-y-4">
        <TextInput
          v-model="form.current_password"
          autocomplete="current-password"
          :error="form.errors.current_password"
          label="Current password"
          required
          type="password"
        />
        <TextInput
          v-model="form.password"
          autocomplete="new-password"
          :error="form.errors.password"
          label="New password"
          required
          type="password"
        />
        <TextInput
          v-model="form.password_confirmation"
          autocomplete="new-password"
          label="Repeat the new password"
          required
          type="password"
        />
      </div>
    </template>

    <template #actions>
      <PrimaryButton :loading="form.processing" type="submit">Save</PrimaryButton>
    </template>
  </FormSection>
</template>
