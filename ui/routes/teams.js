export default [
  {
    path: 'team',
    name: 'teams.show',
    component: () => import('@/pages/teams/Show'),
  },
  {
    path: 'teams/create',
    name: 'teams.create',
    component: () => import('@/pages/teams/Create'),
  },
];
