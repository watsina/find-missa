<template>
  <div>
    <table>
      <tbody>
        <tr>
          <th>Diocese</th>
          <td>Has parishes.</td>
        </tr>
        <tr>
          <th>Parish</th>
          <td>Has churches and priests, and sometimes sub-parishes.</td>
        </tr>
        <tr>
          <th>Sub-parish</th>
          <td>A community in a parish with its own church. Most parishes have none.</td>
        </tr>
        <tr>
          <th>Church</th>
          <td>The building that people go to. Only churches have schedules.</td>
        </tr>
      </tbody>
    </table>

    <h2>Adding them</h2>
    <p>Everything is added on the page of what it belongs to:</p>
    <ul>
      <li>a diocese on the Dioceses page</li>
      <li>a parish on the page of its diocese</li>
      <li>a sub-parish or a priest on the page of its parish</li>
      <li>a church on the page of its parish or sub-parish</li>
    </ul>
    <p>
      To add many at once, use
      <router-link :to="{ name: 'docs', params: { section: 'import-and-export' } }"
        >an import</router-link
      >.
    </p>

    <h2>The location of a church</h2>
    <p>
      Every church needs its latitude and longitude. In Google Maps, right-click the church to copy
      them. With a Google Maps link, visitors also get a button for directions.
    </p>

    <h2>The web address of a church</h2>
    <p>
      A church gets its address on the public website from its name and town. The address stays the
      same when you change the name, so that shared links keep working. “Update web address” changes
      it, and links to the old address stop working.
    </p>

    <h2>Removing them</h2>
    <p>
      Dioceses, parishes, churches and priests can’t be deleted here. If a church closes, delete its
      schedules, and visitors no longer find it when they search for Mass.
    </p>
  </div>
</template>
