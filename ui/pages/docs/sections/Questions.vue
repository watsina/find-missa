<template>
  <div>
    <h2>Why don’t visitors see a time that I added?</h2>
    <ul>
      <li>Check its first and last day, and its season.</li>
      <li>
        Check if there is a special day for that date, on the page of the church or of its diocese.
      </li>
      <li>
        Check if there is a feast or public holiday that day. Its times can replace the usual ones.
        See
        <router-link :to="{ name: 'docs', params: { section: 'schedules' } }"
          >which times visitors see</router-link
        >.
      </li>
    </ul>

    <h2>Mass is at another time on Fridays. How do I enter that?</h2>
    <p>Use “Some days of the week”: one schedule for Monday to Thursday, and one for Friday.</p>

    <h2>How do I enter the first Friday of the month?</h2>
    <p>Choose “Once a month”, then “First” and “Friday”.</p>

    <h2>How do I cancel one Mass?</h2>
    <p>
      Add
      <router-link :to="{ name: 'docs', params: { section: 'special-days' } }"
        >a special day</router-link
      >
      with the same first and last day, and enter the time of that Mass.
    </p>

    <h2>How do I enter the times for Christmas?</h2>
    <p>
      Add a schedule for each Mass and choose “A feast”, then Christmas. Choose a year if the times
      are only for this year.
    </p>

    <h2>I can’t find a church that I added. Where is it?</h2>
    <p>You may be in another team. Check the name at the top of the page.</p>
  </div>
</template>
