export default [
  {
    path: 'docs',
    name: 'docs.index',
    meta: { title: 'Help' },
    component: () => import('@/pages/docs/Index'),
  },
  {
    path: 'docs/:section',
    name: 'docs.section',
    meta: { title: 'Help' },
    props: true,
    component: () => import('@/pages/docs/Index'),
  },
];
