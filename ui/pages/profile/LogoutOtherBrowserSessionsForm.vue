<script setup>
  import { notify, useForm } from '@/plugins';
  import FormSection from '@/components/FormSection.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import TextInput from '@/components/TextInput.vue';

  const form = useForm({ password: '' });

  const submit = () =>
    form.delete('/api/v1/user/other-browser-sessions', {
      onSuccess: () => {
        form.reset();
        notify.success('You are logged out everywhere else.');
      },
    });
</script>

<template>
  <FormSection @submitted="submit">
    <template #title>Other devices</template>

    <template #description>
      Log out of all your other browsers and devices, for example after you used a shared computer.
      If you think that someone else knows your password, change it too.
    </template>

    <template #form>
      <TextInput
        v-model="form.password"
        autocomplete="current-password"
        :error="form.errors.password"
        label="Password"
        required
        type="password"
      />
    </template>

    <template #actions>
      <PrimaryButton :loading="form.processing" type="submit">Log out other devices</PrimaryButton>
    </template>
  </FormSection>
</template>
