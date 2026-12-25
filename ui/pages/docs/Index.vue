<script setup>
  import { computed, defineAsyncComponent } from 'vue';
  import AppLayout from '@/layouts/AppLayout.vue';
  import SectionList from './SectionList.vue';
  import { sections } from './sections';

  const props = defineProps({
    /** The "id" of a section. Without it, the first one is shown. */
    section: { type: String, default: '' },
  });

  const contents = Object.fromEntries(
    sections.map(({ id, load }) => [id, defineAsyncComponent(load)]),
  );

  const current = computed(() =>
    props.section ? sections.find(({ id }) => id === props.section) : sections[0],
  );
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Help</h2>
    </template>

    <v-container class="tw:grid tw:items-start tw:gap-6 tw:py-8 tw:md:grid-cols-[18rem_1fr]">
      <v-card><SectionList :sections="sections" /></v-card>

      <v-card v-if="current">
        <article class="tw:p-6">
          <h1 class="tw:text-2xl tw:font-semibold">{{ current.title }}</h1>
          <component :is="contents[current.id]" class="help" />
        </article>
      </v-card>
      <v-empty-state v-else text="Choose one from the list." title="This page doesn’t exist" />
    </v-container>
  </AppLayout>
</template>

<style scoped>
  /* The sections are plain HTML, so that they are easy to write. */
  .help {
    max-width: 44rem;
    line-height: 1.6;
  }

  .help :deep(h2) {
    margin-top: 2rem;
    font-size: 1.125rem;
    font-weight: 600;
  }

  .help :deep(:is(p, ul, ol, table)) {
    margin-top: 0.75rem;
  }

  .help :deep(:is(ul, ol)) {
    padding-left: 1.5rem;
    list-style: disc;
  }

  .help :deep(ol) {
    list-style: decimal;
  }

  .help :deep(li) {
    margin-top: 0.25rem;
  }

  .help :deep(:is(th, td)) {
    padding: 0.5rem 1rem 0.5rem 0;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
    vertical-align: top;
  }

  .help :deep(a) {
    color: rgb(var(--v-theme-primary));
    text-decoration: underline;
  }
</style>
