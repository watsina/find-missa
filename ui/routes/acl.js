export default [
  {
    path: 'roles-permissions',
    name: 'acl.index',
    meta: { title: 'Roles and permissions' },
    component: () => import('@/pages/acl/RolesPermissions'),
  },
];
