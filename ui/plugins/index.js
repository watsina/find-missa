// exports
export { default as http } from './http';
export { default as useForm } from './form';
export { default as notify } from './notify';

// Plugins
import vuetify from './vuetify';
import pinia from '../stores';
import router from './router';
import { handleSessionErrors } from './sessionErrors';

export function registerPlugins(app) {
  app.use(vuetify).use(router).use(pinia);

  handleSessionErrors();
}
