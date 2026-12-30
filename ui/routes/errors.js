export default [
  {
    path: '/errors/403',
    name: 'errors.403',
    meta: { title: 'No access', requiresAuth: false },
    component: () => import('@/errors/Error403'),
  },
  {
    path: '/errors/404',
    name: 'errors.404',
    meta: { title: 'Page not found', requiresAuth: false },
    component: () => import('@/errors/Error404'),
  },
];
