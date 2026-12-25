import { createRouter, createWebHistory, START_LOCATION } from 'vue-router';
import NProgress from 'nprogress';
import { ensureUserIsAuthorized } from '@/routes/middleware';
import { notify } from '@/utils';
import routes from '@/routes';
import { usePostHog } from '@/composables/usePostHog';

const router = createRouter({
  history: createWebHistory(),
  routes,
});

const { posthog } = usePostHog();

router.beforeEach((to, from, next) => {
  NProgress.start();

  if (from.path !== to.path) {
    posthog?.capture('$pageleave');
  }

  ensureUserIsAuthorized(to, from, next);
});

router.afterEach((to, from) => {
  // Laravel already wrote the title of the first page (see PageMeta.php), and a
  // public page gets a better one there than here.
  if (to.meta.title && !(from === START_LOCATION && to.meta.requiresAuth === false)) {
    document.title = `${to.meta.title} | Find Missa`;
  }

  posthog?.capture('$pageview');

  NProgress.done();
  notify.close();
});

export default router;
