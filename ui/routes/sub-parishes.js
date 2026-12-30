export default [
  {
    path: 'sub-parishes',
    name: 'sub-parishes.index',
    meta: { title: 'Sub-parishes' },
    props: true,
    component: () => import('@/pages/sub-parishes/Index'),
  },
  {
    path: 'sub-parishes/:subParishId',
    name: 'sub-parishes.show',
    meta: { title: 'Sub-parish' },
    props: true,
    component: () => import('@/pages/sub-parishes/Show'),
  },
];
