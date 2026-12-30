<template>
  <div>
    <h2>Import a spreadsheet</h2>
    <p>
      With the permission “Import data from files”, you can add many churches or schedules at once
      from a CSV or Excel file. “Import” on the dashboard is for the whole country, and on the page
      of a diocese for that diocese only.
    </p>
    <ol>
      <li>Choose churches or schedules. Import the churches first.</li>
      <li>Download the example file, and replace its rows with your own.</li>
      <li>Choose your file and import it.</li>
    </ol>
    <p>
      For days, write Daily, Weekdays, or a list such as “Monday, Friday”. Write times like 07:00.
    </p>
    <p>
      If a row has a mistake, nothing is imported and you see the number of the row. Correct it, and
      import the file again. Nothing is added twice: churches that exist stay as they are, and
      schedules that exist get the end time from the file.
    </p>

    <h2>Export to Excel</h2>
    <p>
      With the permission “Export data to files”, the dashboard has a list of all dioceses, parishes
      and churches to download.
    </p>

    <h2>Copy a whole country</h2>
    <p>
      Super admins can download all data of a team in the team settings, and use that file to
      replace the data of a team in another installation. Users and roles aren’t included.
    </p>
    <p>
      Replacing deletes what was there. That’s why it needs
      <router-link :to="{ name: 'user.profile' }">two-factor authentication</router-link> and the
      current code from your authenticator app. You get a copy of the old data first, as a download
      and by email. If the email can’t be sent, nothing is deleted. To go back, replace the data
      with that copy.
    </p>
    <!-- Temporary: see OldCountryData. -->
    <p>
      A file from the old version of Find Missa works too. Some schedules were different on some
      days, but that file doesn’t say how. After the import you see which ones to check.
    </p>
  </div>
</template>
