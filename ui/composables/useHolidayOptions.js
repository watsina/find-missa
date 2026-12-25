import { ref } from 'vue';
import { http, notify } from '@/plugins';

/**
 * The feasts of the current country, for a select box.
 */
export function useHolidayOptions() {
  const holidays = ref([]);

  http
    .get('/api/v1/holidays')
    .then(({ data }) => {
      holidays.value = data.data.map(({ name, slug }) => ({ title: name, value: slug }));
    })
    .catch((error) => notify.errorFromResponse(error));

  return holidays;
}
