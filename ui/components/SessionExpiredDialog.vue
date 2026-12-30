<script setup>
  import { mdiLoginVariant } from '@mdi/js';
  import useAuthStore from '@/stores/useAuthStore';

  const authStore = useAuthStore();
</script>

<template>
  <v-dialog max-width="500" :model-value="authStore.hasExpired" opacity="0.7" persistent>
    <v-card text="Please log in again to continue." title="Your session has expired">
      <v-card-actions>
        <v-spacer />
        <v-btn
          color="primary"
          href="/auth/login"
          :prepend-icon="mdiLoginVariant"
          text="Go to login"
          variant="outlined"
        />
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>
