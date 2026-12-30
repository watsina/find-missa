import { reactive, ref } from 'vue';
import { onBeforeRouteUpdate, useRoute, useRouter } from 'vue-router';
import { http } from '@/plugins';
import { errorMessage } from '@/utils/errorMessage';
import { defaultStartTime, searchFromQuery, searchToQuery } from '@/utils/activitySearch';

/**
 * The search on the home page.
 *
 * The address of the page always holds the search. Searching only changes the
 * address, and every new address loads its results. That's why shared links
 * and the Back button show the right ones.
 */
export function useActivitySearch() {
  const route = useRoute();
  const router = useRouter();

  const filters = reactive({});
  const searched = ref(null);
  const activities = ref([]);
  const day = ref(null);
  const total = ref(0);
  const churches = ref(0);
  const error = ref(null);
  const isLoading = ref(false);

  let nextPage = 1;
  let request = null;

  const search = () => router.push({ query: searchToQuery(filters) });

  const searchDate = (date) => {
    filters.date = date;
    filters.start_time = defaultStartTime(date);
    search();
  };

  async function loadMore() {
    // Cancel the previous request, so that a slow response can't replace newer results.
    request?.abort();
    request = new AbortController();

    const { signal } = request;
    const page = nextPage;

    isLoading.value = true;
    error.value = null;

    try {
      const params = { ...searched.value, page };
      const { data } = await http.get('/api/v1/search', { params, signal });

      activities.value = page === 1 ? data.data : [...activities.value, ...data.data];
      day.value = data.day;
      total.value = data.meta.total;
      churches.value = data.churches;
      nextPage = page + 1;
    } catch (exception) {
      if (!signal.aborted) {
        error.value = errorMessage(exception);
      }
    } finally {
      if (!signal.aborted) {
        isLoading.value = false;
      }
    }
  }

  function show(query) {
    searched.value = searchFromQuery(query);
    Object.assign(filters, searched.value);
    activities.value = [];
    total.value = 0;
    churches.value = 0;
    nextPage = 1;
    loadMore();
  }

  onBeforeRouteUpdate((to) => show(to.query));
  show(route.query);

  return {
    filters,
    searched,
    activities,
    day,
    total,
    churches,
    error,
    isLoading,
    search,
    searchDate,
    loadMore,
  };
}
