/**
 * What can be chosen for a schedule. The values are the enums of the API, so
 * change both together: ActivityTypeDescription, DayPattern and Season.
 */

export const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

const activity = (type, value, title) => ({ type, value, title });

/** The type is what visitors search for. */
export const ACTIVITIES = [
  activity('mass', 'mass', 'Mass'),
  activity('mass', 'traditional-latin-mass', 'Traditional Latin Mass'),
  activity('mass', 'anticipation-mass', 'Anticipation Mass'),
  activity('mass', 'mass-of-the-lords-supper', "Mass of the Lord's Supper"),
  activity('mass', 'good-friday-service', 'Good Friday Service'),
  activity('mass', 'easter-vigil-mass', 'Easter Vigil Mass'),
  activity('mass', 'easter-mass', 'Easter Mass'),
  activity('mass', 'easter-monday-mass', 'Easter Monday Mass'),
  activity('mass', 'christmas-vigil-mass', 'Christmas Vigil Mass'),
  activity('mass', 'christmas-mass', 'Christmas Mass'),
  activity('confession', 'confession', 'Confession'),
  activity('adoration', 'adoration', 'Adoration'),
  activity('adoration', 'adoration-chapel', 'Adoration chapel'),
  activity('adoration', 'benediction', 'Benediction'),
  activity('adoration', 'exposition', 'Exposition'),
];

export const DAY_PATTERNS = [
  { value: 'weekdays', title: 'Weekdays (Monday to Friday)' },
  { value: 'saturday', title: 'Saturday' },
  { value: 'sunday', title: 'Sunday' },
  { value: 'daily', title: 'Every day' },
  { value: 'specific', title: 'Some days of the week' },
  { value: 'monthly-nth', title: 'Once a month, such as the first Friday' },
  { value: 'public-holiday', title: 'Public holidays' },
  { value: 'feast', title: 'A feast, such as Christmas' },
  { value: 'date', title: 'One date only' },
];

export const WEEKS = [
  { value: 1, title: 'First' },
  { value: 2, title: 'Second' },
  { value: 3, title: 'Third' },
  { value: 4, title: 'Fourth' },
  { value: 5, title: 'Last' },
];

export const SEASONS = [
  { value: 'advent', title: 'Advent' },
  { value: 'christmas', title: 'Christmas season' },
  { value: 'lent', title: 'Lent' },
  { value: 'holy-week', title: 'Holy Week' },
  { value: 'easter', title: 'Easter season' },
  { value: 'ordinary-time', title: 'Ordinary Time' },
];
