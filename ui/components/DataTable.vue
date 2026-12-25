<script setup>
  import { ref } from 'vue';
  import { useDisplay } from 'vuetify';
  import { mdiMagnify } from '@mdi/js';
  import TextInput from './TextInput.vue';

  /**
   * A list that is already loaded. DataTableServer.vue is for long lists.
   */
  defineProps({
    headers: { type: Array, required: true },
    items: { type: Array, required: true },
    hasSearch: { type: Boolean, default: false },
  });

  const { smAndDown } = useDisplay();

  const search = ref('');
</script>

<template>
  <v-data-table
    :headers="headers"
    :hide-default-header="smAndDown"
    :items="items"
    :mobile="smAndDown"
    :search="search"
  >
    <template v-if="hasSearch" #top>
      <TextInput
        v-model="search"
        class="tw:mx-2 tw:mb-2"
        clearable
        label="Search"
        :prepend-inner-icon="mdiMagnify"
      />
    </template>
    <template v-for="(_, name) in $slots" #[name]="slotProps">
      <slot :name="name" v-bind="slotProps || {}" />
    </template>
  </v-data-table>
</template>
