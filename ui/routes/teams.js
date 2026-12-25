export default [
  {
    path: 'team',
    name: 'teams.show',
    meta: { title: 'Team settings' },
    component: () => import('@/pages/teams/Show'),
  },
  {
    path: 'teams/create',
    name: 'teams.create',
    meta: { title: 'New team' },
    component: () => import('@/pages/teams/Create'),
  },
];
