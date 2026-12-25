import http from '@/plugins/http';

/**
 * Download a file of the API, and wait until all of it has arrived. Use a link
 * with `download` when nothing has to wait for it.
 */
export async function downloadFile(url) {
  const { data, headers } = await http.get(url, { responseType: 'blob' });
  const link = document.createElement('a');

  link.href = URL.createObjectURL(data);
  link.download = headers['content-disposition'].match(/filename="?([^";]+)/)[1];
  link.click();
  URL.revokeObjectURL(link.href);
}
