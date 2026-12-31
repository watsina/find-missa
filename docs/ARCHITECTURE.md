# How the app works

## Words

| Word | Meaning |
|---|---|
| **Team** | Manages the churches of one country. |
| **Diocese → parish → church** | A parish can also have sub-parishes with churches of their own. |
| **Schedule** | One usual time at one church, such as "Mass at 07:00 on weekdays". |
| **Special day** | What is different on public holidays, feasts or certain dates, for a church or a whole diocese. It cancels, moves or adds times. |
| **Holiday** | A feast of the Church, such as Easter. Returns every year, and its date is calculated. |
| **Public holiday** | A day off work. Added for each year, because governments announce them. |

## A search, step by step

`GET /api/v1/search` → [`SearchActivitiesController`](../app/Http/Controllers/AppUsers/SearchActivitiesController.php) → [`DaySchedule`](../app/Calendar/DaySchedule.php)

`DaySchedule` works out everything that happens in a country on one day, and caches it. The search only filters that list. To work out a day, it:

1. Loads the schedules of the country, and keeps those that happen on that day. [`DayPattern`](../app/Enums/DayPattern.php) knows which days "the first Friday" or "weekdays" are, and [`Season`](../app/Enums/Season.php) knows when Lent is.
2. Chooses the usual times for each church and activity. Those for a season replace the others.
3. Lets every [`SpecialDay`](../app/Models/SpecialDay.php) of that day change them, one after the other. The most precise one comes last, so it has the last word: **longer periods, public holidays, feasts, single dates**.
   On feasts without usual activities, such as Good Friday, only feasts and single dates count.

If a public holiday from Monday to Friday is also a feast, such as New Year, a church without Mass times for it shows nothing. Its usual times would probably be wrong.

[`CountryCalendar`](../app/Calendar/CountryCalendar.php) has the feasts and public holidays of a country. Nothing about dates is stored or generated in advance.

Saving a schedule, church, holiday or special day clears all cached days, through the [`ClearsDaySchedules`](../app/Models/Concerns/ClearsDaySchedules.php) trait. Visitors see a change right away.

The page of a church shows its whole week instead of one day. [`ChurchTimetable`](../app/Calendar/ChurchTimetable.php) makes that. The dashboard lists the churches that still need times for the coming holidays, from [`MissingTimes`](../app/Calendar/MissingTimes.php).

## Teams and permissions

- [`SetCurrentTeam`](../app/Http/Middleware/SetCurrentTeam.php) sets the team for every back-office request. From then on, queries for models with the [`BelongsToTeam`](../app/Models/Concerns/BelongsToTeam.php) trait only return the records of that team, and new records are added to it. The records of another team give a 404.
- Permissions are listed in [`config/acl.php`](../config/acl.php), such as `churches.read` and `churches.write`. A role is a list of them. Team owners have all permissions in their own team, and super admins have them everywhere.
- A [policy](../app/Policies) for each model checks the permission. In the frontend, `useAuthStore().hasPermission('churches.write')` hides buttons.
- Public pages have no current team. They ask for the country's team by name.

**Adding something that a team owns:** extend `BaseModel`, add its permissions to `config/acl.php` and a policy that extends [`TeamResourcePolicy`](../app/Policies/TeamResourcePolicy.php), and add it to `config/morph.php` and to the list in [`AccessControlTest`](../tests/Feature/AccessControlTest.php). That tests who can reach it.

## Where to find things

| | |
|---|---|
| `app/Calendar` | What happens on which day. The heart of the app. |
| `app/Enums` | Choices, such as activities and day patterns. `ui/utils/scheduleOptions.js` has the same values for the forms. |
| `app/Imports`, `app/Exports` | Spreadsheets of churches and schedules. |
| `app/Services/CountryData.php` | Downloads or replaces all data of a country. Replacing takes a two-factor code, and emails the old data first. |
| `app/Services/DailyReadings.php` | The readings at Mass and a reflection, from the feed of [Evangelizo](https://feed.evangelizo.org/v2/reader.php). Each day is cached for 30 days. The feed only has 30 days before and after today. |
| `app/View/PageMeta.php` | Titles, descriptions and link previews. Laravel writes them, because search engines and chat apps don't run our JavaScript. |
| `ui/pages`, `ui/routes` | The pages of the frontend, and their addresses. |
| `ui/pages/docs/sections` | The help in the back office. Update it when a screen changes. |

## How the back office is built

Most screens are a list and a pop-up form, made of the same parts:

- `DataTableServer.vue` shows a list that the API returns in pages, and `DataTable.vue` one that is already loaded.
- `useRecordForm()` fills a form from a record, saves it and shows the messages. `FormModal.vue` is the pop-up around it.
- `useRecordModal()` opens that pop-up, and puts the saved record in the list.
- `useRecord()` loads the record of a page.
- `http`, `useForm` and `notify` come from `@/plugins`.

`ui/pages/dioceses` is a good example to copy.

## Good to know

- **Records are deleted with everything in them.** The database does that with foreign keys.
- **The activity log is automatic.** Models with the `RecordsUserActions` trait log every change, without hidden fields such as passwords.
- **Morph types are short names**, such as `church`, from `config/morph.php`. Don't store class names.
- **Lazy loading throws an error** outside production, so a missing `with()` fails in the tests.
- **Changing an email address takes a two-factor code**, also for super admins, because a new password can be requested with it. [`UserRequest`](../app/Http/Requests/UserRequest.php) checks that. Use [`CurrentTwoFactorCode`](../app/Rules/CurrentTwoFactorCode.php) for anything else that needs a code.
- **There's no queue.** Everything runs within the request, or in the scheduler.
