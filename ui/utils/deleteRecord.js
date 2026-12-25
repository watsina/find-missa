import http from '@/plugins/http';
import notify from '@/plugins/notify';

/**
 * Ask before deleting a record.
 *
 * `title` and `button` change the words of the question, for example to leave
 * a team.
 *
 * @returns {Promise<boolean>} Whether it was deleted.
 */
export async function deleteRecord(url, { question, message, title, button = 'Delete' }) {
  if (!(await notify.confirm(question, { title, button }))) {
    return false;
  }

  try {
    await http.delete(url);
    notify.success(message);

    return true;
  } catch (error) {
    notify.errorFromResponse(error);

    return false;
  }
}
