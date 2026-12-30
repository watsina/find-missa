<template>
  <div>
    <p>
      A usual time is one time at one church, such as “Mass at 07:00 on weekdays”. Add one for each
      time. You find them on the page of a church.
    </p>
    <p>
      Other times on public holidays, on feasts or on certain dates are
      <router-link :to="{ name: 'docs', params: { section: 'special-days' } }"
        >special days</router-link
      >.
    </p>

    <h2>Which days</h2>
    <table>
      <tbody>
        <tr>
          <th>Weekdays, Saturday, Sunday, every day</th>
          <td>The same time on all these days.</td>
        </tr>
        <tr>
          <th>Some days of the week</th>
          <td>For example only Tuesday and Thursday.</td>
        </tr>
        <tr>
          <th>Once a month</th>
          <td>For example the first Friday or the last Sunday.</td>
        </tr>
      </tbody>
    </table>

    <h2>Seasons</h2>
    <p>
      Choose a season for times that are different every year in Advent or Lent, for example. They
      replace the other times on the same days. A Friday Mass in Lent replaces the usual Friday
      Mass, and the Sunday Masses stay as they are.
    </p>

    <h2>First and last day</h2>
    <p>
      Use these when times change for good: set the last day on the old time, and add a new one that
      starts the day after. For a short change, add a special day instead.
    </p>

    <h2>Adoration chapels</h2>
    <p>
      Choose “Adoration chapel” and enter when it opens and closes. Chapels stay open on feasts
      without usual activities, unless that feast closes them.
    </p>
  </div>
</template>
