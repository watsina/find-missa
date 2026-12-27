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
        there are no usual activities, such as on Good Friday. Only the times of special days for
        that feast or date take place. If the feast has a fixed date, such as 3 June, the usual
        times stay when it’s on a Saturday or Sunday.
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
    <p>It depends on whether the public holiday is also a feast:</p>
    <ul>
      <li>
        If it isn’t, such as Labour Day, visitors see the usual times of a church, unless it has
        special days.
      </li>
      <li>
        If it is, such as New Year or Easter Monday, most churches have other times. From Monday to
        Friday, visitors only see churches with a special day for Mass on that feast, on that date
        or on public holidays.
      </li>
    </ul>
    <p>
      See
      <router-link :to="{ name: 'docs', params: { section: 'special-days' } }"
        >special days</router-link
      >.
    </p>
  </div>
</template>
