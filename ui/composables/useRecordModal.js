import { ref } from 'vue';

/**
 * Opens the pop-up that adds or edits a record of a list, and puts the result
 * in the list.
 *
 * @param {import('vue').Ref<Array>} records
 */
export function useRecordModal(records) {
  const isOpen = ref(false);
  const recordToEdit = ref(null);

  const open = (record = null) => {
    recordToEdit.value = record;
    isOpen.value = true;
  };

  const close = () => (isOpen.value = false);

  const add = (created) => {
    records.value = [...records.value, created];
  };

  // Keep what only the list has loaded, such as counts.
  const replace = (updated) => {
    records.value = records.value.map((record) =>
      record.id === updated.id ? { ...record, ...updated } : record,
    );
  };

  return { isOpen, recordToEdit, open, close, add, replace };
}
