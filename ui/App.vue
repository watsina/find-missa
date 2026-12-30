<script setup>
  import GlobalConfirmationDialog from '@/components/GlobalConfirmationDialog.vue';
  import GlobalNotifications from '@/components/GlobalNotifications.vue';
  import SessionExpiredDialog from '@/components/SessionExpiredDialog.vue';
</script>

<template>
  <router-view />

  <GlobalNotifications />
  <GlobalConfirmationDialog />
  <SessionExpiredDialog />
</template>
