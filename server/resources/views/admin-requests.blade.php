<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Заявки на доступ · SUNOBOOM</title>
<style>@include('access-style')</style>
</head>
<body>
<main class="wide">
  @include('admin-navigation', ['activeSection' => 'requests'])
  <h1>Заявки на доступ</h1>
  <nav class="admin-bar" aria-label="Статус заявок">
    <a href="{{ route('admin.access-requests', absolute: false) }}" @if (!$reviewed) aria-current="page" @endif>Новые</a>
    <a href="{{ route('admin.access-requests', ['status' => 'reviewed'], absolute: false) }}" @if ($reviewed) aria-current="page" @endif>Рассмотренные</a>
  </nav>
  @if (session('admin_status'))
    <p class="success" role="status">{{ session('admin_status') }}</p>
  @endif
  @if ($errors->any())
    <p role="alert">{{ $errors->first() }}</p>
  @endif
  @forelse ($entries as $entry)
    @php($isFormOpen = $errors->any() && (string) old('request_entry') === (string) $entry->id)
    <article class="entry">
      <strong>{{ $entry->name ?: 'Без имени' }}</strong>
      <p>{{ $entry->email }}</p>
      @if ($entry->message)
        <p>{{ $entry->message }}</p>
      @endif
      <time datetime="{{ str_replace(' ', 'T', $entry->created_at) }}Z">{{ $entry->created_at }} UTC</time>
      @if (!$reviewed)
        <div class="entry-actions">
          <button type="button" data-decision="approved" aria-controls="decision-{{ $entry->id }}" aria-expanded="{{ $isFormOpen && old('decision') === 'approved' ? 'true' : 'false' }}">Одобрить</button>
          <button class="reject" type="button" data-decision="rejected" aria-controls="decision-{{ $entry->id }}" aria-expanded="{{ $isFormOpen && old('decision') === 'rejected' ? 'true' : 'false' }}">Отклонить</button>
        </div>
        @include('access-decision-form', ['revising' => false])
      @else
        <p class="decision {{ $entry->decision === 'approved' ? 'approved' : ($entry->decision === 'rejected' ? 'rejected' : '') }}">
          {{ match ($entry->decision) {
            'approved' => 'Одобрена',
            'rejected' => 'Отклонена',
            default => 'Рассмотрена без решения',
          } }}
        </p>
        @if ($entry->decision_reason !== null)
          <p><strong>Причина:</strong> {{ $entry->decision_reason }}</p>
          <p>{{ \App\Support\DecisionMail::statusText($entry->notification_status) }}</p>
          @if (in_array($entry->notification_status, ['failed', 'not_configured', 'pending'], true))
            <form method="post" action="{{ route('admin.access-requests.resend', ['entry' => $entry->id], absolute: false) }}">
              @csrf
              <input type="hidden" name="version" value="{{ $entry->decision_version }}">
              <button type="submit" class="reject">Повторить отправку письма</button>
            </form>
          @endif
        @endif
        <button type="button" class="reject" data-revise aria-controls="decision-{{ $entry->id }}" aria-expanded="{{ $isFormOpen ? 'true' : 'false' }}">Пересмотреть решение</button>
        @include('access-decision-form', ['revising' => true])
        @if ($history->has($entry->id))
          <details class="decision-history">
            <summary>Предыдущие решения</summary>
            @foreach ($history->get($entry->id) as $previous)
              <p><strong>{{ match ($previous->decision) {
                'approved' => 'Одобрена', 'rejected' => 'Отклонена', default => 'Рассмотрена без решения',
              } }}</strong> · {{ $previous->decided_at }} UTC</p>
              @if ($previous->reason !== null) <p>Причина: {{ $previous->reason }}</p> @endif
              @if ($previous->notification_status) <p>{{ \App\Support\DecisionMail::statusText($previous->notification_status) }}</p> @endif
            @endforeach
          </details>
        @endif
      @endif
    </article>
  @empty
    <p>{{ $reviewed ? 'Рассмотренных заявок пока нет.' : 'Новых заявок пока нет.' }}</p>
  @endforelse
  @if ($entries->hasMorePages() || $entries->currentPage() > 1)
    <nav class="admin-nav" aria-label="Страницы заявок">
      @if ($entries->previousPageUrl()) <a href="{{ $entries->previousPageUrl() }}">Назад</a> @endif
      @if ($entries->nextPageUrl()) <a href="{{ $entries->nextPageUrl() }}">Дальше</a> @endif
    </nav>
  @endif
</main>
<script>
document.addEventListener('click', (event) => {
  const target = event.target.closest('button');
  if (!target) return;
  if (target.hasAttribute('data-close-decision')) {
    const section = target.closest('.decision-form');
    const controls = [...section.closest('.entry').querySelectorAll('button[aria-controls]')];
    const opener = controls.find(button => button.getAttribute('aria-expanded') === 'true');
    section.hidden = true;
    section.querySelector('form').reset();
    section.querySelector('textarea').value = '';
    controls.forEach(button => button.setAttribute('aria-expanded', 'false'));
    (opener || controls[0])?.focus();
    return;
  }

  if (!target.hasAttribute('data-revise') && !target.dataset.decision) return;
  const section = document.getElementById(target.getAttribute('aria-controls'));
  const outcome = section.querySelector('[name="decision"]');
  if (target.hasAttribute('data-revise')) {
    if (section.hidden && !outcome.value && outcome.options.length === 2) outcome.selectedIndex = 1;
  } else {
    if (outcome.value && outcome.value !== target.dataset.decision) section.querySelector('textarea').value = '';
    outcome.value = target.dataset.decision;
    section.querySelector('h2').textContent = outcome.value === 'approved' ? 'Одобрить заявку' : 'Отклонить заявку';
  }
  section.closest('.entry').querySelectorAll('button[aria-controls]').forEach(button => {
    button.setAttribute('aria-expanded', String(button === target));
  });
  section.hidden = false;
  (outcome.tagName === 'SELECT' && !outcome.value ? outcome : section.querySelector('textarea')).focus();
});
</script>
</body>
</html>
