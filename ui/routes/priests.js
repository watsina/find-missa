export default [
  {
    path: 'priests',
    name: 'priests.index',
    meta: { title: 'Priests' },
    props: true,
    component: () => import('@/pages/priests/Index'),
  },
];
