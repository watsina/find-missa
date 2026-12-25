import dayjs from './date';

export const ACTIVITY_TYPES = [
  { value: 'mass', title: 'Mass' },
  { value: 'confession', title: 'Confession' },
  { value: 'adoration', title: 'Adoration' },
];

const DATE_FORMAT = 'YYYY-MM-DD';
const DATE = /^\d{4}-\d{2}-\d{2}$/;
const TIME = /^([01]\d|2[0-3]):[0-5]\d$/;

/**
 * The time a search starts from: now for today, or the whole day for any other day.
 */
export function defaultStartTime(date, now = dayjs()) {
  return date === now.format(DATE_FORMAT) ? now.format('HH:mm') : '00:00';
}

/**
 * Read a search from the query of the page's address. Anything missing or not
 * valid, such as a date that has passed, gets its default.
 */
export function searchFromQuery(query, now = dayjs()) {
  const today = now.format(DATE_FORMAT);
  const isUsable =
    DATE.test(query.date) &&
    query.date >= today &&
    query.date <= now.add(1, 'year').format(DATE_FORMAT);
  const date = isUsable ? query.date : today;

  return {
    type: ACTIVITY_TYPES.some(({ value }) => value === query.type) ? query.type : 'mass',
    date,
    start_time:
      TIME.test(query.fromTime) && date === (query.date ?? today)
        ? query.fromTime
        : defaultStartTime(date, now),
    district: query.location ?? '',
    church_name: query.name ?? '',
  };
}

export function searchToQuery(search) {
  return {
    type: search.type,
    date: search.date,
    fromTime: search.start_time,
    ...(search.district && { location: search.district }),
    ...(search.church_name && { name: search.church_name }),
  };
}

/**
 * Describe a search, such as "Confession times in Kampala on Friday 25 December 2026, from 3:00 PM".
 */
export function describeSearch(search) {
  const type = ACTIVITY_TYPES.find(({ value }) => value === search.type).title;
  const place = search.church_name ? ` at ${search.church_name}` : '';
  const area = search.district ? ` in ${search.district}` : '';
  const time = dayjs(`${search.date} ${search.start_time}`);

  return `${type} times${place}${area} on ${time.format('dddd D MMMM YYYY')}, from ${time.format('h:mm A')}`;
}
