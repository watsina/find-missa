export default [
  {
    path: 'docs/:section?',
    name: 'docs',
    meta: { title: 'Help' },
    props: true,
    component: () => import('@/pages/docs/Index'),
  },
];
