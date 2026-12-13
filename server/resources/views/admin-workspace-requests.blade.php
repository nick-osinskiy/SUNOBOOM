<div data-sb-embedded-admin data-sb-help-admin-topic="{{ $showHistory ? 'history' : (($showApproved || $managingUsers) ? 'approved' : 'requests') }}">
  <h1 class="sb-admin-workspace-title" tabindex="-1">Панель администратора</h1>
  @include('admin-users-nav')
  <section class="sb-admin-workspace-card" aria-labelledby="sb-admin-requests-heading">
    <h2 id="sb-admin-requests-heading">{{ $showHistory ? 'История заявок' : ($showApproved ? 'Одобренные пользователи' : ($managingUsers ? 'Пользователи' : 'Заявки на доступ')) }}</h2>
    @include($showHistory ? 'admin-access-history' : ($showApproved ? 'admin-approved-users' : ($managingUsers ? 'admin-grant-role' : 'admin-requests-card')))
  </section>
</div>
