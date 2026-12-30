export default [
  {
    path: 'dashboard',
    name: 'dashboard.index',
    meta: { title: 'Dashboard' },
    props: true,
    component: () => import('@/pages/dashboard/Index'),
  },
];
