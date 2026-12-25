<template>
  <div>
    <p>
      An exception cancels or moves the usual times for some days. The schedules stay as they are,
      so everything returns to normal by itself.
    </p>
    <ul>
      <li>On the page of a church, it’s for that church.</li>
      <li>On the page of a diocese, it’s for all its churches.</li>
    </ul>

    <h2>Examples</h2>
    <table>
      <tbody>
        <tr>
          <th>The church is closed for a week</th>
          <td>Choose the first and last day, then “Cancel times”.</td>
        </tr>
        <tr>
          <th>No early Mass in August</th>
          <td>
            Choose the dates and “Cancel times”. Then choose “Mass” under “Only for”, and enter the
            time of the early Mass.
          </td>
        </tr>
        <tr>
          <th>Mass starts later during the school holidays</th>
          <td>Choose the dates and “Move times”. Then enter the usual time and the new time.</td>
        </tr>
        <tr>
          <th>No confession on Christmas Day, every year</th>
          <td>Choose “On feasts, every year”, then “Cancel times”, only for confession.</td>
        </tr>
      </tbody>
    </table>
    <p>Visitors see the reason that you enter on the page of the church.</p>

    <h2>What exceptions don’t change</h2>
    <p>
      Schedules for a feast or for one date aren’t affected, because you entered those for that day.
      Change or delete them instead. See
      <router-link :to="{ name: 'docs', params: { section: 'schedules' } }">schedules</router-link>.
    </p>
  </div>
</template>
