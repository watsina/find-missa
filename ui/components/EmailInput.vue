<script setup>
  import { computed } from 'vue';
  import TextInput from './TextInput.vue';
  import useAuthStore from '@/stores/useAuthStore';

  /**
   * The email address of a user. Changing it takes a code from the
   * authenticator app of the person who is logged in.
   *
   * Other attributes, such as the label, go to the field for the address.
   */
  const props = defineProps({
    /** The address that is saved now, or nothing for a new user. */
    current: { type: String, default: null },
    errors: { type: Object, required: true },
  });

  defineOptions({ inheritAttrs: false });

  const email = defineModel({ type: String, required: true });
  const code = defineModel('code', { type: String, required: true });

  const authStore = useAuthStore();
  const isLocked = computed(() => !!props.current && !authStore.user.two_factor_enabled);
  const needsCode = computed(
    () => !!props.current && !isLocked.value && email.value !== props.current,
  );
</script>

<template>
  <TextInput
    v-bind="$attrs"
    v-model="email"
    :disabled="isLocked"
    :error="errors.email"
    :hint="isLocked ? 'To change it, turn on two-factor authentication in your profile.' : ''"
    persistent-hint
    type="email"
  />
  <TextInput
    v-if="needsCode"
    v-model="code"
    autocomplete="one-time-code"
    :error="errors.code"
    hint="Needed to change the email address."
    inputmode="numeric"
    label="Code from your authenticator app"
    persistent-hint
    required
  />
</template>
