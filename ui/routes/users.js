export default [
  {
    path: 'users',
    name: 'users.index',
    meta: { title: 'Users' },
    props: true,
    component: () => import('@/pages/users/Index'),
  },
];
