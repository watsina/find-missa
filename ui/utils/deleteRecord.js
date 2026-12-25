import http from '@/plugins/http';
import notify from '@/plugins/notify';

/**
 * Ask before deleting a record.
 *
 * @returns {Promise<boolean>} Whether it was deleted.
 */
export async function deleteRecord(url, { question, message }) {
  if (!(await notify.confirm(question))) {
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
