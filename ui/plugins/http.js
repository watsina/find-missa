import axios from 'axios';

/**
 * Sends requests to our own API. See sessionErrors.js for what happens when
 * the session has expired, or when the user has no access.
 */
export default axios.create({
  headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
  withCredentials: true,
  withXSRFToken: true,
});
