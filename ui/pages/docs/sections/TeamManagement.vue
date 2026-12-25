<script setup>
  import DocTip from '../components/DocTip.vue';
  import DocWarning from '../components/DocWarning.vue';
  import DocSteps from '../components/DocSteps.vue';
  import DocRelated from '../components/DocRelated.vue';

  const inviteMemberSteps = [
    'Click the name of your team in the top bar, then "Team Settings".',
    'Under "Invite Team Member", enter the name and email address of the person.',
    'Select the role they should have.',
    'Click "Invite". They receive an email with a link to join.',
  ];
</script>

<template>
  <div class="doc-section">
    <h2 class="tw:text-xl tw:font-semibold tw:text-gray-800 tw:mb-4">Team Management</h2>

    <p class="tw:text-gray-700 tw:mb-4">
      Teams allow multiple users to collaborate on managing church and schedule data. Each team
      manages the churches of one country.
    </p>

    <h3 class="tw:text-lg tw:font-semibold tw:text-gray-800 tw:mt-6 tw:mb-3">
      Understanding Teams
    </h3>

    <p class="tw:text-gray-700 tw:mb-4">Key concepts about teams:</p>

    <ul class="tw:list-disc tw:list-inside tw:text-gray-700 tw:space-y-2 tw:mb-4">
      <li>
        <strong>Data Isolation</strong> - Each team's data is separate. You can only see and edit
        data belonging to your current team.
      </li>
      <li>
        <strong>Multiple Teams</strong> - Users can be members of multiple teams and switch between
        them using the team selector in the top bar.
      </li>
      <li>
        <strong>Roles</strong> - Team members can have different roles with different permissions.
      </li>
    </ul>

    <h3 class="tw:text-lg tw:font-semibold tw:text-gray-800 tw:mt-6 tw:mb-3">
      Inviting Team Members
    </h3>

    <DocSteps :steps="inviteMemberSteps" title="To invite someone to your team:" />

    <DocTip>
      The link in the email works for 7 days. If someone doesn't receive it, ask them to check their
      spam folder, or invite them again to send a new link.
    </DocTip>

    <h3 class="tw:text-lg tw:font-semibold tw:text-gray-800 tw:mt-6 tw:mb-3">Team Roles</h3>

    <p class="tw:text-gray-700 tw:mb-4">
      The <strong>owner</strong> can do everything in the team. Everyone else can do what their
      roles allow. Roles are made under "Roles and Permissions": each one has a name and a list of
      permissions, such as reading churches or changing schedules. You can only give permissions
      that you have yourself.
    </p>

    <h3 class="tw:text-lg tw:font-semibold tw:text-gray-800 tw:mt-6 tw:mb-3">Switching Teams</h3>

    <p class="tw:text-gray-700 tw:mb-4">
      If you belong to multiple teams, use the team selector dropdown in the top navigation bar to
      switch between them. When you switch teams, you'll see only that team's data.
    </p>

    <DocWarning>
      Removing a team member is immediate. They will lose access to all team data. Make sure to
      transfer any responsibilities before removing someone.
    </DocWarning>

    <DocRelated :sections="['getting-started', 'data-management']" />
  </div>
</template>
