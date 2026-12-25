<script setup>
  import { onMounted, ref } from 'vue';
  import { useRoute } from 'vue-router';
  import { useSeoMeta } from '@unhead/vue';
  import AuthenticationCard from '@/components/AuthenticationCard.vue';
  import AuthenticationCardLogo from '@/components/AuthenticationCardLogo.vue';
  import NavLink from '@/components/NavLink.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import TextInput from '@/components/TextInput.vue';
  import { http, useForm } from '@/plugins';
  import { notify } from '@/utils';

  const props = defineProps({
    id: { type: String, required: true },
  });

  useSeoMeta({ title: 'Join a team - Find Missa' });

  // The email link is signed for this API address, so pass its signature on.
  const url = `/api/v1/invitations/${props.id}`;
  const params = useRoute().query;

  const invitation = ref(null);
  const isFetching = ref(true);

  const form = useForm({
    name: '',
    password: '',
    password_confirmation: '',
  });

  onMounted(async () => {
    try {
      const { data } = await http.get(url, { params });
      invitation.value = data.data;
      form.name = invitation.value.name;
    } catch {
      invitation.value = null;
    } finally {
      isFetching.value = false;
    }
  });

  const accept = async () => {
    await http.get('/sanctum/csrf-cookie');

    form.post(`${url}?${new URLSearchParams(params)}`, {
      onSuccess: () => window.location.assign('/backoffice/dashboard'),
      onError: (errors, error) => notify.error(http.getErrorMessageFromResponse(error)),
    });
  };
</script>

<template>
  <AuthenticationCard>
    <template #logo>
      <AuthenticationCardLogo />
    </template>

    <v-skeleton-loader v-if="isFetching" type="article" />

    <p v-else-if="!invitation">
      This invitation is no longer valid. It may have expired, or it was already used. Ask the
      person who invited you to send a new one.
    </p>

    <template v-else>
      <h1 class="tw:text-lg tw:font-semibold">Join {{ invitation.team }}</h1>

      <template v-if="invitation.has_account && !invitation.is_signed_in">
        <p class="tw:my-4">
          You already have an account. Log in as {{ invitation.email }}, then open the link in your
          email again.
        </p>
        <NavLink class="tw:underline" :href="{ name: 'auth.login' }">Log in</NavLink>
      </template>

      <form v-else class="tw:mt-4" @submit.prevent="accept">
        <template v-if="!invitation.has_account">
          <p class="tw:mb-4">Choose a password for your new account, {{ invitation.email }}.</p>

          <TextInput
            v-model="form.name"
            autocomplete="name"
            :error="form.errors.name"
            label="Name"
            required
          />
          <TextInput
            v-model="form.password"
            autocomplete="new-password"
            class="tw:mt-4"
            :error="form.errors.password"
            label="Password"
            required
            type="password"
          />
          <TextInput
            v-model="form.password_confirmation"
            autocomplete="new-password"
            class="tw:mt-4"
            label="Confirm Password"
            required
            type="password"
          />
        </template>

        <div class="tw:flex tw:justify-end tw:mt-4">
          <PrimaryButton :disabled="form.processing" :loading="form.processing" type="submit">
            Join team
          </PrimaryButton>
        </div>
      </form>
    </template>
  </AuthenticationCard>
</template>
