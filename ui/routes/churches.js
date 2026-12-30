export default [
  {
    path: 'churches',
    name: 'churches.index',
    meta: { title: 'Churches' },
    props: true,
    component: () => import('@/pages/churches/Index'),
  },
  {
    path: 'churches/:churchId',
    name: 'churches.show',
    meta: { title: 'Church' },
    props: true,
    component: () => import('@/pages/churches/Show.vue'),
  },
];
