<script setup>
  import { ref } from 'vue';
  import { useForm } from '@/plugins';
  import AuthenticationCard from '@/components/AuthenticationCard.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import TextInput from '@/components/TextInput.vue';

  const usesRecoveryCode = ref(false);

  const form = useForm({ code: '', recovery_code: '' });

  const toggle = () => {
    usesRecoveryCode.value = !usesRecoveryCode.value;
    form.reset();
    form.clearErrors();
  };

  const submit = () =>
    form.post('/api/v1/two-factor-challenge', {
      onSuccess: () => window.location.assign('/backoffice/dashboard'),
    });
</script>

<template>
  <AuthenticationCard>
    <form class="tw:space-y-4" @submit.prevent="submit">
      <p class="tw:text-sm tw:text-gray-600">
        {{
          usesRecoveryCode
            ? 'Enter one of the recovery codes that you saved when you turned on two-factor authentication.'
            : 'Enter the code from your authenticator app.'
        }}
      </p>

      <TextInput
        v-if="usesRecoveryCode"
        key="recovery_code"
        v-model="form.recovery_code"
        autocomplete="one-time-code"
        autofocus
        :error="form.errors.recovery_code"
        label="Recovery code"
      />
      <TextInput
        v-else
        key="code"
        v-model="form.code"
        autocomplete="one-time-code"
        autofocus
        :error="form.errors.code"
        inputmode="numeric"
        label="Code"
      />

      <div class="tw:flex tw:items-center tw:justify-end tw:gap-4">
        <v-btn size="small" variant="text" @click="toggle">
          {{ usesRecoveryCode ? 'Use a code from the app' : 'Use a recovery code' }}
        </v-btn>
        <PrimaryButton :loading="form.processing" type="submit">Log in</PrimaryButton>
      </div>
    </form>
  </AuthenticationCard>
</template>
