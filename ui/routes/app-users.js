export default [
  {
    path: '/',
    name: 'home',
    props: true,
    component: () => import('@/pages/app-users/Index'),
    meta: { title: 'Find Catholic Mass Times', requiresAuth: false },
  },
  {
    path: '/faqs',
    name: 'faqs',
    props: false,
    component: () => import('@/pages/app-users/FAQ'),
    meta: { title: 'Frequently asked questions', requiresAuth: false },
  },
  {
    path: '/word-of-the-day',
    name: 'word-of-the-day',
    component: () => import('@/pages/app-users/WordOfTheDay'),
    meta: { title: 'Mass readings of the day', requiresAuth: false },
  },
  {
    path: '/church-details/:churchId',
    name: 'church.details',
    props: true,
    component: () => import('@/pages/app-users/ShowChurch'),
    meta: {
      requiresAuth: false,
    },
  },
];
