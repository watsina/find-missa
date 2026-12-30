/**
 * What to tell the user when a request fails: the message of Laravel, if any.
 */
export const errorMessage = (error) =>
  error?.response?.data?.message || error?.message || 'Something went wrong';
