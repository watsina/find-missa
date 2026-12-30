import useAuthStore from '@/stores/useAuthStore';

/**
 * Pages are for signed-in users, unless their route says otherwise in `meta`:
 * - `requiresAuth: false` is open to everyone.
 * - `guestOnly: true` is for signing in, so signed-in users go to the dashboard.
 */
export function ensureUserIsAuthorized(to, from, next) {
  const { hasUser } = useAuthStore();

  if (to.meta.guestOnly) {
    return next(hasUser ? { name: 'dashboard.index' } : undefined);
  }

  if (to.meta.requiresAuth !== false && !hasUser) {
    return next({ name: 'auth.login' });
  }

  return next();
}
