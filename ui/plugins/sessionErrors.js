import useAuthStore from '@/stores/useAuthStore';
import http from './http';
import router from './router';

/**
 * Handles two answers that can come from any request in the back office.
 */
export function handleSessionErrors() {
  http.interceptors.response.use(null, (error) => {
    const authStore = useAuthStore();
    const isPublicPage = router.currentRoute.value.meta.requiresAuth === false;

    if (authStore.hasUser && !isPublicPage) {
      const status = error.response?.status;

      if (status === 401 || status === 419) {
        authStore.hasExpired = true;
      } else if (status === 403) {
        router.push({ name: 'errors.403' });
      }
    }

    return Promise.reject(error);
  });
}
