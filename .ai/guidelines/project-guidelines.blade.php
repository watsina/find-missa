# Find Missa

Tells visitors when there is Mass, confession and adoration in the churches of a country. Laravel 13 API with a Vue 3 and Vuetify 3 single-page app in `ui/`.

**Read `docs/ARCHITECTURE.md` before changing code.** It explains teams, permissions, how a day is calculated, and where things are. `README.md` has the setup and all commands.

## Goals

- Any Laravel developer must be able to maintain this code without AI tools. Prefer fewer lines, standard Laravel features and one way to do each thing.
- Extend what exists. Before adding a class, component or helper, look for one that does almost the same.
- Delete code that is no longer used.

## Backend

- Controllers stay thin: `#[Authorize]` for access, a form request for validation, an API resource for the response. See `ParishController`.
- Everything a team owns extends `BaseModel`. Never filter by `team_id` by hand in the back office, because the global scope does that.
- Validate IDs of related records with the `ExistsInTeam` rule. Laravel's `exists` rule accepts records of other teams.
- Anything that changes what visitors see uses the `ClearsDaySchedules` trait.
- Store morph aliases from `config/morph.php`, never class names.
- Use `protected` instead of `private`, like Laravel does. Only a constructor is private, when objects must be made with a method such as `CountryCalendar::for()`.
- Migrations run while the previous version still serves visitors. Drop columns and tables one release later.
- Comments and messages are in plain English, and explain why instead of what.

## Frontend

- `<script setup>` comes before `<template>`. Component files are in PascalCase.
- Use `http`, `useForm` and `notify` from `@/plugins`. Never import axios.
- Build forms in the back office with `useRecordForm` and `FormModal`. Laravel validates, and its messages appear at the fields. See `ui/pages/dioceses/DioceseModal.vue`.
- Import icons from `@mdi/js` and pass them with `:icon`. Names such as `mdi-check` don't work. Give buttons with only an icon an `aria-label`.
- Hide what people can't use with `useAuthStore().hasPermission()`. The API checks it again.
- Tailwind classes start with `tw:`, such as `tw:mt-4`.
- When a screen changes, update the help in `ui/pages/docs/sections`.

## Tests

- Test names are sentences, such as `test('a parish is added to a diocese')`.
- Use `actingAsUserWithTeam()` for a team owner, and `actingAsMember('churches.read')` for someone with only those permissions.
- Add new team-owned resources to the list in `AccessControlTest`.

## Before you finish

Run `composer run test`, `composer run analyse`, `npm run lint` and `npm test`. All of them must pass.
