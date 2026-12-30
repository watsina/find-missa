export default [
  {
    path: 'parishes',
    name: 'parishes.index',
    meta: { title: 'Parishes' },
    props: true,
    component: () => import('@/pages/parishes/Index'),
  },
  {
    path: 'parishes/:parishId',
    name: 'parishes.show',
    meta: { title: 'Parish' },
    props: true,
    component: () => import('@/pages/parishes/Show'),
  },
];
