<template>
  <div>
    <p>
      The Holidays page has two lists. A <strong>feast</strong> belongs to the Church, such as
      Easter. A <strong>public holiday</strong> is a day off work, decided by the government.
      Christmas is both.
    </p>

    <h2>Feasts</h2>
    <p>
      Feasts return every year, and their dates are calculated. Every country starts with the same
      list. Use “Customise” if yours celebrates one on another day, or doesn’t celebrate it. “Use
      the shared version” undoes that.
    </p>
    <p>For each feast you can choose that:</p>
    <ul>
      <li>
        there are no regular activities, such as on Good Friday. Only times that were entered for
        the feast itself take place.
      </li>
      <li>adoration chapels are closed.</li>
    </ul>

    <h2>Public holidays</h2>
    <p>
      Governments announce these every year, so you add them every year. The dashboard reminds you
      from October.
    </p>
    <ol>
      <li>Choose the year, then “Find for” that year. The dates come from a public calendar.</li>
      <li>Compare them with the official list, and correct them if needed.</li>
      <li>Save the ones you want.</li>
    </ol>
    <p>
      Some dates, such as Eid, are only certain shortly before. The dashboard asks you to check
      those.
    </p>

    <h2>Times on a public holiday</h2>
    <p>
      On a public holiday from Monday to Friday, a church uses its times for public holidays. If it
      has none, visitors see the usual times with the note “Usual time, not confirmed”. See
      <router-link :to="{ name: 'docs', params: { section: 'schedules' } }">schedules</router-link>.
    </p>
  </div>
</template>
