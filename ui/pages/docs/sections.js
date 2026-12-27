import {
  mdiAccountGroup,
  mdiCalendarAlert,
  mdiCalendarClock,
  mdiCalendarStar,
  mdiChurch,
  mdiDatabaseImportOutline,
  mdiFrequentlyAskedQuestions,
  mdiRocketLaunchOutline,
} from '@mdi/js';

/**
 * The pages of the in-app help, in the order of the menu. To add one, write it
 * in plain HTML in the "sections" folder and add it here.
 *
 * "routes" are the pages of the app that a section is about. The Help button
 * on those pages shows the section first.
 */
export const sections = [
  {
    id: 'getting-started',
    title: 'Getting started',
    icon: mdiRocketLaunchOutline,
    routes: ['dashboard.index'],
    load: () => import('./sections/GettingStarted.vue'),
  },
  {
    id: 'churches',
    title: 'Dioceses, parishes and churches',
    icon: mdiChurch,
    routes: [
      'dioceses.index',
      'dioceses.show',
      'parishes.index',
      'parishes.show',
      'sub-parishes.index',
      'sub-parishes.show',
      'churches.index',
      'churches.show',
      'priests.index',
    ],
    load: () => import('./sections/Churches.vue'),
  },
  {
    id: 'schedules',
    title: 'Usual times',
    icon: mdiCalendarClock,
    routes: ['churches.show'],
    load: () => import('./sections/Schedules.vue'),
  },
  {
    id: 'special-days',
    title: 'Special days',
    icon: mdiCalendarAlert,
    routes: ['churches.show', 'dioceses.show'],
    load: () => import('./sections/SpecialDays.vue'),
  },
  {
    id: 'holidays',
    title: 'Feasts and public holidays',
    icon: mdiCalendarStar,
    routes: ['holidays.index', 'dashboard.index'],
    load: () => import('./sections/Holidays.vue'),
  },
  {
    id: 'teams',
    title: 'Teams and roles',
    icon: mdiAccountGroup,
    routes: ['teams.show', 'teams.create', 'acl.index', 'users.index'],
    load: () => import('./sections/Teams.vue'),
  },
  {
    id: 'import-and-export',
    title: 'Import and export',
    icon: mdiDatabaseImportOutline,
    routes: ['dashboard.index', 'dioceses.show', 'teams.show'],
    load: () => import('./sections/ImportAndExport.vue'),
  },
  {
    id: 'questions',
    title: 'Questions',
    icon: mdiFrequentlyAskedQuestions,
    routes: [],
    load: () => import('./sections/Questions.vue'),
  },
];
