<script setup>
  import { ref, watch } from 'vue';
  import { useDisplay } from 'vuetify';
  import { mdiMagnify } from '@mdi/js';
  import debounce from 'lodash/debounce';
  import { http, notify } from '@/plugins';
  import TextInput from './TextInput.vue';

  /**
   * A list that loads one page at a time from the API. DataTable.vue is for
   * lists that are already loaded.
   */
  const props = defineProps({
    headers: { type: Array, required: true },
    url: { type: String, required: true },
    hasSearch: { type: Boolean, default: true },
  });

  const items = defineModel('items', { type: Array, default: () => [] });

  const { smAndDown } = useDisplay();

  const total = ref(0);
  const isLoading = ref(false);
  const typed = ref('');
  const search = ref('');

  // The page and the search that the table asked for last.
  let current = {};

  watch(
    typed,
    debounce(() => (search.value = typed.value ?? ''), 300),
  );

  /** The table calls this when it opens, and for every other page or search. */
  async function load({ page, itemsPerPage, search }) {
    const options = (current = { page, itemsPerPage, search });
    isLoading.value = true;

    try {
      const { data } = await http.get(props.url, { params: options });

      // A slow answer must not replace a newer one.
      if (options === current) {
        items.value = data.data;
        total.value = data.meta.total;
      }
    } catch (error) {
      notify.errorFromResponse(error);
    } finally {
      isLoading.value = options !== current;
    }
  }

  defineExpose({ refresh: () => load(current) });
</script>

<template>
  <v-data-table-server
    :headers="headers"
    :hide-default-header="smAndDown"
    :items="items"
    :items-length="total"
    :loading="isLoading"
    :mobile="smAndDown"
    :search="search"
    @update:options="load"
  >
    <template v-if="hasSearch" #top>
      <TextInput
        v-model="typed"
        class="tw:mx-2 tw:mb-2"
        clearable
        label="Search"
        :prepend-inner-icon="mdiMagnify"
      />
    </template>
    <template v-for="(_, name) in $slots" #[name]="slotProps">
      <slot :name="name" v-bind="slotProps || {}" />
    </template>
  </v-data-table-server>
</template>
