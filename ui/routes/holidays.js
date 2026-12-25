export default [
  {
    path: 'holidays',
    name: 'holidays.index',
    meta: { title: 'Holidays' },
    props: true,
    component: () => import('@/pages/holidays/Index'),
  },
];
