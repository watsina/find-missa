<script setup>
  import DocTip from '../components/DocTip.vue';
  import DocWarning from '../components/DocWarning.vue';
  import DocRelated from '../components/DocRelated.vue';
</script>

<template>
  <div class="doc-section tw:space-y-4 tw:text-gray-700">
    <h2 class="tw:text-xl tw:font-semibold tw:text-gray-800">Data Management</h2>

    <h3 class="tw:text-lg tw:font-semibold tw:text-gray-800">Import from a spreadsheet</h3>
    <p>
      People with the “Import data” permission can add many churches or schedules at once, from a
      CSV or Excel file. Use “Import” on the dashboard for the whole country, or on the page of a
      diocese for that diocese only.
    </p>
    <ol class="tw:list-inside tw:list-decimal tw:space-y-1">
      <li>Choose churches or schedules. Import the churches first.</li>
      <li>Download the example file, and replace its rows with your own.</li>
      <li>Choose your file and import it.</li>
    </ol>
    <ul class="tw:list-inside tw:list-disc tw:space-y-1">
      <li>
        If a row has a mistake, nothing is imported and you see the number of the row. Correct it
        and import the file again.
      </li>
      <li>
        Records that exist already aren't added twice. Churches stay as they are. A schedule gets
        the end time from the file.
      </li>
      <li>
        For days, write Daily, Weekdays, or a list such as “Monday, Friday”. Write times like 07:00.
      </li>
    </ul>

    <h3 class="tw:text-lg tw:font-semibold tw:text-gray-800">Export to Excel</h3>
    <p>
      “Export to Excel” on the dashboard downloads a list of all dioceses, and a sheet for each
      diocese with its parishes, sub-parishes and churches. It needs the “Export data” permission.
    </p>

    <h3 class="tw:text-lg tw:font-semibold tw:text-gray-800">Copy everything (administrators)</h3>
    <p>
      The team page has a download with all data of the team, to copy it to another installation of
      Find Missa. Users and roles aren't included.
    </p>
    <DocWarning title="This can't be undone">
      “Replace” deletes the data of the team before it adds the data from the file. Download the
      current data first.
    </DocWarning>
    <DocTip>
      This isn't a replacement for backups. The server makes those by itself, for all teams.
    </DocTip>

    <DocRelated :sections="['team-management']" />
  </div>
</template>
