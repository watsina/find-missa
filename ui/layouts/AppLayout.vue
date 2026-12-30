<template>
  <v-layout class="tw:rounded-md">
    <top-bar
      v-if="isSignedIn"
      v-model:drawer="drawer"
      v-model:help="isHelpOpen"
      v-model:rail="rail"
    >
      <template v-if="$slots.head" #header>
        <slot name="head" />
      </template>
    </top-bar>
    <guest-top-bar v-else></guest-top-bar>

    <nav-drawer v-if="isSignedIn" v-model:drawer="drawer" v-model:rail="rail" />
    <HelpDrawer v-if="isSignedIn" v-model="isHelpOpen" />

    <v-main class="tw:flex tw:items-center tw:justify-center" style="min-height: 300px">
      <slot />
    </v-main>
  </v-layout>
</template>

<script setup>
  import { computed, ref } from 'vue';
  import HelpDrawer from '@/components/HelpDrawer.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import GuestTopBar from './GuestTopBar';
  import NavDrawer from './NavDrawer';
  import TopBar from './TopBar';

  const authStore = useAuthStore();
  const isSignedIn = computed(() => authStore.hasUser);

  const drawer = ref(true);
  const rail = ref(false);
  const isHelpOpen = ref(false);
</script>
