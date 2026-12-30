<script setup>
  import { useRouter } from 'vue-router';
  import { http, useForm } from '@/plugins';
  import AuthenticationCard from '@/components/AuthenticationCard.vue';
  import Checkbox from '@/components/Checkbox.vue';
  import NavLink from '@/components/NavLink';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import TextInput from '@/components/TextInput.vue';

  const router = useRouter();

  const form = useForm({ email: '', password: '', remember: false });

  const submit = async () => {
    await http.get('/sanctum/csrf-cookie');

    await form.post('/api/v1/login', {
      onSuccess: ({ two_factor }) =>
        two_factor
          ? router.push({ name: 'auth.two-factor-challenge' })
          : window.location.assign('/backoffice/dashboard'),
    });

    form.reset('password');
  };
</script>

<template>
  <AuthenticationCard>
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
      <TextInput
        v-model="form.password"
        autocomplete="current-password"
        :error="form.errors.password"
        label="Password"
        required
        type="password"
      />
      <Checkbox v-model="form.remember" label="Remember me" />

      <div class="tw:flex tw:items-center tw:justify-end tw:gap-4">
        <NavLink class="tw:underline" :href="{ name: 'auth.forgot-password' }">
          Forgot your password?
        </NavLink>
        <PrimaryButton :loading="form.processing" type="submit">Log in</PrimaryButton>
      </div>
    </form>
  </AuthenticationCard>
</template>
