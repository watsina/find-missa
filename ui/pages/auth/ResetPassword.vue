<script setup>
  import { useRoute, useRouter } from 'vue-router';
  import { http, notify, useForm } from '@/plugins';
  import AuthenticationCard from '@/components/AuthenticationCard.vue';
  import NavLink from '@/components/NavLink';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import TextInput from '@/components/TextInput.vue';

  const props = defineProps({
    token: { type: String, required: true },
  });

  const router = useRouter();

  const form = useForm({
    token: props.token,
    email: useRoute().query.email ?? '',
    password: '',
    password_confirmation: '',
  });

  const submit = async () => {
    await http.get('/sanctum/csrf-cookie');

    form.post('/api/v1/reset-password', {
      onSuccess: () => {
        notify.success('Your password was changed. You can log in now.');
        router.push({ name: 'auth.login' });
      },
    });
  };
</script>

<template>
  <AuthenticationCard>
    <form class="tw:space-y-4" @submit.prevent="submit">
      <TextInput
        v-model="form.email"
        autocomplete="username"
        :error="form.errors.email"
        label="Email"
        required
        type="email"
      />
      <TextInput
        v-model="form.password"
        autocomplete="new-password"
        autofocus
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

      <div class="tw:flex tw:items-center tw:justify-end tw:gap-4">
        <NavLink class="tw:underline" :href="{ name: 'auth.login' }">Back to login</NavLink>
        <PrimaryButton :loading="form.processing" type="submit">Change password</PrimaryButton>
      </div>
    </form>
  </AuthenticationCard>
</template>
