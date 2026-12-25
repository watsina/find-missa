import { notify, useForm } from '@/plugins';

/**
 * The form of a pop-up that adds or edits one record.
 *
 * Render the pop-up with `v-if`, so that it is created each time it opens. The
 * form then always starts with the current values of the record.
 *
 * The pop-up emits "created" or "updated" with the saved record, then "close".
 *
 * @param {Object} options
 * @param {string} options.url API address of the resource, such as "/api/v1/parishes".
 * @param {string} options.label What to call the record in messages, such as "Parish".
 * @param {Object|null} options.record The record to edit, or null to add one.
 * @param {Object} options.fields Every field, with its value for a new record.
 * @param {Function} options.emit The pop-up's emit function.
 * @param {Function} [options.onCreated] Called with a new record, to open its page for example.
 */
export function useRecordForm({ url, label, record, fields, emit, onCreated }) {
  const isEditing = !!record;
  const recordUrl = isEditing ? `${url}/${record.id}` : url;

  const form = useForm(
    Object.fromEntries(
      Object.entries(fields).map(([field, value]) => [field, record?.[field] ?? value]),
    ),
  );

  const finish = (event, message) => ({
    onSuccess: ({ data }) => {
      notify.success(message);
      emit(event, data);
      emit('close');

      if (event === 'created') {
        onCreated?.(data);
      }
    },
  });

  const submit = () =>
    isEditing
      ? form.put(recordUrl, finish('updated', `${label} was updated.`))
      : form.post(recordUrl, finish('created', `${label} was added.`));

  // Asks first, because links that people have shared stop working.
  const syncCodeName = async () => {
    const isConfirmed = await notify.confirm(
      'The web address will match the current name. Links to the old address stop working.',
      { title: 'Change the web address?', button: 'Change' },
    );

    if (isConfirmed) {
      form.post(`${recordUrl}/sync-codename`, finish('updated', 'Web address was changed.'));
    }
  };

  const title = `${isEditing ? 'Update' : 'New'} ${label}`;

  return { form, isEditing, title, submit, syncCodeName };
}
