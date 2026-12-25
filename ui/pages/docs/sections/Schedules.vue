<template>
  <div>
    <p>
      A schedule is one time at one church, such as “Mass at 07:00 on weekdays”. Add one for each
      time. You find them on the page of a church.
    </p>

    <h2>Which days</h2>
    <table>
      <tbody>
        <tr>
          <th>Weekdays, Saturday, Sunday, every day</th>
          <td>The usual times.</td>
        </tr>
        <tr>
          <th>Some days of the week</th>
          <td>For example only Tuesday and Thursday.</td>
        </tr>
        <tr>
          <th>Once a month</th>
          <td>For example the first Friday or the last Sunday.</td>
        </tr>
        <tr>
          <th>Public holidays</th>
          <td>
            Replaces the usual times on public holidays from Monday to Friday, or on the days you
            choose.
          </td>
        </tr>
        <tr>
          <th>A feast</th>
          <td>
            For example Christmas or Ash Wednesday. It returns every year on the right date, unless
            you choose one year.
          </td>
        </tr>
        <tr>
          <th>One date only</th>
          <td>For example an ordination. It takes place next to the usual times.</td>
        </tr>
      </tbody>
    </table>

    <h2>Which times visitors see</h2>
    <p>
      If a church has different times for the same day, the most specific ones win: a feast, then a
      public holiday, then a season, then the usual times. Mass, confession and adoration are
      separate, so a Christmas Mass doesn’t replace the usual confession.
    </p>
    <p>
      For a feast you can choose. Clear “The usual times don’t take place on this day” to add a Mass
      next to the usual ones.
    </p>

    <h2>Seasons</h2>
    <p>
      Choose a season for times that are different every year in Advent or Lent, for example. They
      replace the usual times on the same days. A Friday Mass in Lent replaces the usual Friday
      Mass, and the Sunday Masses stay as they are.
    </p>

    <h2>First and last day</h2>
    <p>
      Use these when times change for good: set the last day on the old schedule, and add a new one
      that starts the day after. For a short change, use
      <router-link :to="{ name: 'docs', params: { section: 'exceptions' } }"
        >an exception</router-link
      >.
    </p>

    <h2>Adoration chapels</h2>
    <p>
      Choose “Adoration chapel” and enter when it opens and closes. Chapels stay open on feasts,
      unless that feast closes them.
    </p>
  </div>
</template>
