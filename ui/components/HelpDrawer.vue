<script setup>
  import { computed, watch } from 'vue';
  import { useRoute } from 'vue-router';
  import { mdiClose } from '@mdi/js';
  import SectionList from '@/pages/docs/SectionList.vue';
  import { sections } from '@/pages/docs/sections';

  /** The panel that the Help button opens. */
  const isOpen = defineModel({ type: Boolean, default: false });

  const route = useRoute();

  const isAboutThisPage = ({ routes }) => routes.includes(route.name);
  const related = computed(() => sections.filter(isAboutThisPage));
  const others = computed(() => sections.filter((section) => !isAboutThisPage(section)));

  watch(
    () => route.fullPath,
    () => (isOpen.value = false),
  );
</script>

<template>
  <v-navigation-drawer v-model="isOpen" location="right" temporary width="360">
    <v-toolbar color="primary" density="compact" title="Help">
      <v-btn aria-label="Close" :icon="mdiClose" @click="isOpen = false" />
    </v-toolbar>

    <template v-if="related.length">
      <v-list-subheader class="tw:px-4">About this page</v-list-subheader>
      <SectionList :sections="related" />
      <v-list-subheader class="tw:px-4">Everything else</v-list-subheader>
    </template>
    <SectionList :sections="others" />
  </v-navigation-drawer>
</template>
