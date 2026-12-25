import appUsers from './app-users';
import auth from './auth';
import dashboard from './dashboard';
import users from './users';
import teams from './teams';
import acl from './acl';
import parishes from './parishes';
import churches from './churches';
import holidays from './holidays';
import subParishes from './sub-parishes';
import dioceses from './dioceses';
import priests from './priests';
import docs from './docs';
import errors from './errors';

export default [
  // app user routes (guest)
  ...appUsers,
  // backoffice routes
  {
    path: '/backoffice',
    redirect: { name: 'dashboard.index' },
    children: [
      ...dashboard,
      ...auth,
      ...users,
      ...teams,
      ...acl,
      ...dioceses,
      ...holidays,
      ...parishes,
      ...churches,
      ...priests,
      ...subParishes,
      ...docs,
    ],
  },
  ...errors,
  {
    path: '/:catchAll(.*)',
    name: 'NotFound',
    meta: { title: 'Page not found', requiresAuth: false },
    component: () => import('@/errors/Error404'),
  },
];
