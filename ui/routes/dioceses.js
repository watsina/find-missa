export default [
  {
    path: 'dioceses',
    name: 'dioceses.index',
    meta: { title: 'Dioceses' },
    props: true,
    component: () => import('@/pages/dioceses/Index'),
  },
  {
    path: 'dioceses/:dioceseId',
    name: 'dioceses.show',
    meta: { title: 'Diocese' },
    props: true,
    component: () => import('@/pages/dioceses/Show'),
  },
];
