<script setup>
  import { mdiWhatsapp } from '@mdi/js';
  import { WHATSAPP_CHANNEL_URL } from '@/utils/links';
</script>

<template>
  <v-btn
    color="success"
    :href="WHATSAPP_CHANNEL_URL"
    :prepend-icon="mdiWhatsapp"
    rel="noopener"
    target="_blank"
  >
    Follow us on WhatsApp
  </v-btn>
</template>
