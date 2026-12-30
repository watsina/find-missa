<script setup>
  /** Links to sections of the help. */
  defineProps({
    sections: { type: Array, required: true },
  });
</script>

<template>
  <v-list density="compact" nav>
    <v-list-item
      v-for="{ id, title, icon } in sections"
      :key="id"
      color="primary"
      :prepend-icon="icon"
      :title="title"
      :to="{ name: 'docs', params: { section: id } }"
    />
  </v-list>
</template>
