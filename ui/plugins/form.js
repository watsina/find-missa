import { reactive } from 'vue';
import cloneDeep from 'lodash/cloneDeep';
import pick from 'lodash/pick';
import http from './http';
import notify from './notify';

/**
 * A form that sends its fields to the API and keeps Laravel's validation errors.
 *
 *   const form = useForm({ name: '' });
 *
 *   form.post('/api/v1/teams', { onSuccess: ({ data }) => ... });
 *
 * In the template, use `form.name`, `form.errors.name` and `form.processing`.
 *
 * Options of post, put and delete, all optional:
 * - `headers`
 * - `onSuccess(data)`
 * - `onError(errors, error)`. Without it, the message of the API is shown.
 */
export default function useForm(fields) {
  const initial = cloneDeep(fields);

  async function send(method, url, { headers, onSuccess, onError } = {}) {
    // Pressing Enter twice must not send the form twice.
    if (form.processing) {
      return;
    }

    form.processing = true;
    let response;

    try {
      response = await http({ method, url, headers, data: pick(form, Object.keys(initial)) });
      form.errors = {};
    } catch (error) {
      form.errors = error.response?.data?.errors ?? {};

      return onError ? onError(form.errors, error) : notify.errorFromResponse(error);
    } finally {
      form.processing = false;
    }

    return onSuccess?.(response.data);
  }

  const form = reactive({
    ...cloneDeep(fields),
    errors: {},
    processing: false,

    /** Go back to the first values, of every field or only of the given ones. */
    reset(...names) {
      Object.assign(form, cloneDeep(names.length ? pick(initial, names) : initial));
    },
    clearErrors() {
      form.errors = {};
    },
    post: (url, options) => send('post', url, options),
    put: (url, options) => send('put', url, options),
    delete: (url, options) => send('delete', url, options),
  });

  return form;
}
