<script setup>
  import { ref } from 'vue';
  import { mdiDeleteCircleOutline, mdiPencilOutline, mdiPlus } from '@mdi/js';
  import { useRecordModal } from '@/composables';
  import { deleteRecord } from '@/utils/deleteRecord';
  import useAuthStore from '@/stores/useAuthStore';
  import DataTableServer from '@/components/DataTableServer.vue';
  import OverrideModal from './OverrideModal.vue';

  const props = defineProps({
    /** Either "church" or "diocese". */
    scopeType: { type: String, required: true },
    scopeId: { type: Number, required: true },
  });

  const canEdit = useAuthStore().hasPermission('schedules.write');

  const table = ref(null);
  const overrides = ref([]);
  const { isOpen, recordToEdit, open, close } = useRecordModal(overrides);

  // A church also shows the ones of its diocese, which are edited there.
  const isEditable = (override) => canEdit && override.scope_type === props.scopeType;

  const headers = [
    { title: 'When', value: 'days_label' },
    { title: 'What changes', value: 'change_label' },
    { title: 'Reason', value: 'reason' },
    { title: '', value: 'actions', align: 'end' },
  ];

  async function remove(override) {
    const isDeleted = await deleteRecord(`/api/v1/schedule-overrides/${override.id}`, {
      question: `Delete “${override.change_label}”? The usual times will take place again.`,
      message: 'Exception was deleted.',
    });

    if (isDeleted) {
      table.value.refresh();
    }
  }
</script>

<template>
  <v-card
    :subtitle="`Cancel or move the usual times, for some days${scopeType === 'diocese' ? ' in the whole diocese' : ''}. Feasts and single dates aren't affected.`"
    title="Exceptions"
  >
    <template v-if="canEdit" #append>
      <v-btn color="primary" :prepend-icon="mdiPlus" @click="open()">Add Exception</v-btn>
    </template>

    <OverrideModal
      v-if="isOpen"
      :override="recordToEdit"
      :scope-id="scopeId"
      :scope-type="scopeType"
      @close="close"
      @created="table.refresh()"
      @updated="table.refresh()"
    />

    <DataTableServer
      ref="table"
      v-model:items="overrides"
      :has-search="false"
      :headers="headers"
      no-data-text="There are no exceptions."
      :url="`/api/v1/schedule-overrides?${scopeType}_id=${scopeId}`"
    >
      <template #item.days_label="{ item }">
        {{ item.days_label }}
        <v-chip v-if="!item.is_active" class="tw:ml-2" size="x-small">Off</v-chip>
        <v-chip v-if="item.scope_type !== scopeType" class="tw:ml-2" color="info" size="x-small">
          Whole diocese
        </v-chip>
      </template>
      <template #item.reason="{ item }">{{ item.reason || item.name }}</template>
      <template #item.actions="{ item }">
        <div v-if="isEditable(item)" class="tw:whitespace-nowrap">
          <v-btn
            :aria-label="`Edit ${item.change_label}`"
            color="primary"
            :icon="mdiPencilOutline"
            variant="text"
            @click="open(item)"
          />
          <v-btn
            :aria-label="`Delete ${item.change_label}`"
            color="error"
            :icon="mdiDeleteCircleOutline"
            variant="text"
            @click="remove(item)"
          />
        </div>
      </template>
    </DataTableServer>
  </v-card>
</template>
