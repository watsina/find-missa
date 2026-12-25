<script setup>
  /**
   * A card with what we know about a record.
   */
  defineProps({
    title: { type: String, required: true },
    /** Each has an `icon`, a `text` and a `value`. Those with `is_link` open in a new tab. */
    fields: { type: Array, required: true },
  });
</script>

<template>
  <section>
    <div class="tw:mb-2 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
      <div>
        <h1 class="tw:text-lg tw:font-semibold">{{ title }}</h1>
        <slot name="subtitle" />
      </div>
      <div><slot name="action" /></div>
    </div>

    <v-card>
      <v-list class="tw:grid tw:md:grid-cols-3">
        <v-list-item
          v-for="{ icon, text, value, is_link } in fields"
          :key="text"
          density="compact"
          :prepend-icon="icon"
        >
          <v-list-item-title>{{ text }}</v-list-item-title>
          <v-list-item-subtitle>
            <a
              v-if="is_link && value"
              class="tw:text-indigo-700"
              :href="value"
              rel="noopener"
              target="_blank"
              >{{ value }}</a
            >
            <template v-else>{{ value || '–' }}</template>
          </v-list-item-subtitle>
        </v-list-item>
      </v-list>
    </v-card>
  </section>
</template>
