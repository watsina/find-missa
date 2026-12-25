<script setup>
  import { http, notify, useForm } from '@/plugins';
  import AuthenticationCard from '@/components/AuthenticationCard.vue';
  import NavLink from '@/components/NavLink';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import TextInput from '@/components/TextInput.vue';

  const form = useForm({ email: '' });

  const submit = async () => {
    await http.get('/sanctum/csrf-cookie');

    form.post('/api/v1/forgot-password', {
      onSuccess: () => notify.success('We sent you an email with a link.'),
    });
  };
</script>

<template>
  <AuthenticationCard>
    <p class="tw:mb-4 tw:text-sm tw:text-gray-600">
      Enter your email address, and we'll send you a link to choose a new password.
    </p>

    <form class="tw:space-y-4" @submit.prevent="submit">
      <TextInput
        v-model="form.email"
        autocomplete="username"
        autofocus
        :error="form.errors.email"
        label="Email"
        required
        type="email"
      />

      <div class="tw:flex tw:items-center tw:justify-end tw:gap-4">
        <NavLink class="tw:underline" :href="{ name: 'auth.login' }">Back to login</NavLink>
        <PrimaryButton :loading="form.processing" type="submit">Send the link</PrimaryButton>
      </div>
    </form>
  </AuthenticationCard>
</template>
