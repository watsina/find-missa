<template>
  <div>
    <p>
      Find Missa tells people when there is Mass, confession and adoration in the churches of their
      country. Here you keep those times correct.
    </p>

    <h2>First steps</h2>
    <ol>
      <li>
        Check the name of your team at the top of the page. A team manages the churches of one
        country, and you only see the data of the team you chose.
      </li>
      <li>
        Add the diocese, then its parishes, then their churches. See
        <router-link :to="{ name: 'docs', params: { section: 'churches' } }"
          >dioceses, parishes and churches</router-link
        >.
      </li>
      <li>
        Open a church and add its times. See
        <router-link :to="{ name: 'docs', params: { section: 'schedules' } }">schedules</router-link
        >.
      </li>
      <li>
        Check the public holidays of this year, because many churches have other times on those
        days. See
        <router-link :to="{ name: 'docs', params: { section: 'holidays' } }"
          >feasts and public holidays</router-link
        >.
      </li>
    </ol>

    <h2>What you can see and change</h2>
    <p>
      Your roles decide this. If you miss a page or a button, ask the owner of your team for a role
      that has it. See
      <router-link :to="{ name: 'docs', params: { section: 'teams' } }">teams and roles</router-link
      >.
    </p>

    <h2>Your account</h2>
    <p>
      Change your name, photo and password in
      <router-link :to="{ name: 'user.profile' }">your profile</router-link>. To change your email
      address, turn on two-factor authentication there first, and enter the code from your
      authenticator app.
    </p>

    <h2>When visitors see a change</h2>
    <p>Right away. Open the church on the public website to check it.</p>
  </div>
</template>
