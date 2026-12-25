<script setup>
  import { computed, ref } from 'vue';
  import { http, notify, useForm } from '@/plugins';
  import ActionSection from '@/components/ActionSection.vue';
  import ConfirmsPassword from '@/components/ConfirmsPassword.vue';
  import DangerButton from '@/components/DangerButton.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import TextInput from '@/components/TextInput.vue';
  import useAuthStore from '@/stores/useAuthStore';

  const authStore = useAuthStore();
  const isEnabled = computed(() => authStore.user.two_factor_enabled);

  // What to enter in the app, between "Turn on" and the first correct code.
  const setup = ref(null);
  const recoveryCodes = ref([]);
  const isWorking = ref(false);

  const form = useForm({ code: '' });

  async function run(action) {
    isWorking.value = true;

    try {
      await action();
    } catch (error) {
      notify.errorFromResponse(error);
    } finally {
      isWorking.value = false;
    }
  }

  const turnOn = () =>
    run(async () => {
      await http.post('/api/v1/user/two-factor-authentication');
      const [qrCode, key] = await Promise.all([
        http.get('/api/v1/user/two-factor-qr-code'),
        http.get('/api/v1/user/two-factor-secret-key'),
      ]);
      setup.value = { svg: qrCode.data.svg, key: key.data.secretKey };
    });

  const turnOff = () =>
    run(async () => {
      await http.delete('/api/v1/user/two-factor-authentication');
      authStore.user.two_factor_enabled = false;
      setup.value = null;
      recoveryCodes.value = [];
      form.reset();
      form.clearErrors();
    });

  const showRecoveryCodes = () =>
    run(async () => {
      const { data } = await http.get('/api/v1/user/two-factor-recovery-codes');
      recoveryCodes.value = data;
    });

  const replaceRecoveryCodes = () =>
    run(async () => {
      await http.post('/api/v1/user/two-factor-recovery-codes');
      await showRecoveryCodes();
    });

  const confirmCode = () =>
    form.post('/api/v1/user/confirmed-two-factor-authentication', {
      onSuccess: () => {
        authStore.user.two_factor_enabled = true;
        setup.value = null;
        form.reset();
        showRecoveryCodes();
      },
    });
</script>

<template>
  <ActionSection>
    <template #title>Two-factor authentication</template>

    <template #description>
      Protect your account with a code from your phone, next to your password.
    </template>

    <template #content>
      <div class="tw:space-y-4 tw:text-sm tw:text-gray-600">
        <h3 class="tw:text-lg tw:font-medium tw:text-gray-900">
          Two-factor authentication is {{ isEnabled ? 'on' : setup ? 'almost on' : 'off' }}
        </h3>

        <form v-if="setup" id="two-factor-code" class="tw:space-y-4" @submit.prevent="confirmCode">
          <p>
            Scan this image with an authenticator app, such as Google Authenticator. Then enter the
            code that the app shows.
          </p>
          <!-- The image comes from our own API. -->
          <div v-html="setup.svg" />
          <p>Or enter this key in the app: {{ setup.key }}</p>
          <TextInput
            v-model="form.code"
            autocomplete="one-time-code"
            autofocus
            class="tw:max-w-60"
            :error="form.errors.code"
            inputmode="numeric"
            label="Code"
          />
        </form>

        <p v-else-if="!isEnabled">
          When it's on, you enter a code from an app on your phone each time you log in.
        </p>

        <div v-if="recoveryCodes.length">
          <p>
            Keep these recovery codes in a safe place. Each one lets you log in once, for example
            when you lose your phone.
          </p>
          <ul class="tw:mt-2 tw:rounded-lg tw:bg-gray-100 tw:p-4 tw:font-mono">
            <li v-for="code in recoveryCodes" :key="code">{{ code }}</li>
          </ul>
        </div>

        <div class="tw:flex tw:flex-wrap tw:gap-3">
          <template v-if="setup">
            <PrimaryButton form="two-factor-code" :loading="form.processing" type="submit">
              Confirm
            </PrimaryButton>
            <SecondaryButton :disabled="isWorking" @click="turnOff">Cancel</SecondaryButton>
          </template>

          <ConfirmsPassword v-else-if="!isEnabled" key="on" @confirmed="turnOn">
            <PrimaryButton :loading="isWorking">Turn on</PrimaryButton>
          </ConfirmsPassword>

          <template v-else>
            <ConfirmsPassword
              v-if="recoveryCodes.length"
              key="new"
              @confirmed="replaceRecoveryCodes"
            >
              <SecondaryButton :disabled="isWorking">Get new recovery codes</SecondaryButton>
            </ConfirmsPassword>
            <ConfirmsPassword v-else key="show" @confirmed="showRecoveryCodes">
              <SecondaryButton :disabled="isWorking">Show recovery codes</SecondaryButton>
            </ConfirmsPassword>
            <ConfirmsPassword key="off" @confirmed="turnOff">
              <DangerButton :disabled="isWorking">Turn off</DangerButton>
            </ConfirmsPassword>
          </template>
        </div>
      </div>
    </template>
  </ActionSection>
</template>
