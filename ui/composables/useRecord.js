import { ref } from 'vue';
import { http, notify } from '@/plugins';

/**
 * Loads the record of a page, such as one parish.
 *
 * @param {string} url API address of the record.
 */
export function useRecord(url) {
  const record = ref(null);
  const isLoading = ref(true);
  const isEditing = ref(false);

  async function load() {
    isLoading.value = true;

    try {
      const { data } = await http.get(url);
      record.value = data.data;
    } catch (error) {
      notify.errorFromResponse(error);
    } finally {
      isLoading.value = false;
    }
  }

  // Keep what only the page has loaded, such as the churches of a parish.
  const update = (changes) => (record.value = { ...record.value, ...changes });

  load();

  return { record, isLoading, isEditing, load, update };
}
