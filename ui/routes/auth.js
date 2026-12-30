export default [
  {
    path: '/auth/login',
    name: 'auth.login',
    meta: { title: 'Log in', guestOnly: true },
    component: () => import('@/pages/auth/Login'),
  },
  {
    path: '/auth/forgot-password',
    name: 'auth.forgot-password',
    meta: { title: 'Forgot password', guestOnly: true },
    component: () => import('@/pages/auth/ForgotPassword'),
  },
  {
    path: '/auth/reset-password/:token',
    name: 'auth.reset-password',
    props: true,
    meta: { title: 'Reset password', guestOnly: true },
    component: () => import('@/pages/auth/ResetPassword'),
  },
  {
    path: '/invitations/:id',
    name: 'invitations.accept',
    meta: { title: 'Join a team', requiresAuth: false },
    props: true,
    component: () => import('@/pages/auth/AcceptInvitation'),
  },
  {
    path: '/auth/two-factor-challenge',
    name: 'auth.two-factor-challenge',
    meta: { title: 'Log in', guestOnly: true },
    component: () => import('@/pages/auth/TwoFactorChallenge'),
  },
  {
    path: '/auth/profile',
    name: 'user.profile',
    meta: { title: 'Profile' },
    component: () => import('@/pages/profile/Show'),
  },
];
