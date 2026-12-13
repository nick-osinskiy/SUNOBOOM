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
  @include('access-brand')
  <h1>Заявки на доступ</h1>
  <nav class="admin-bar" aria-label="Статус заявок">
    <a href="{{ route('admin.access-requests', absolute: false) }}" @if (!$reviewed) aria-current="page" @endif>Новые</a>
    <a href="{{ route('admin.access-requests', ['status' => 'reviewed'], absolute: false) }}" @if ($reviewed) aria-current="page" @endif>Рассмотренные</a>
    <a href="/SUNOBOOM/">В лабораторию</a>
  </nav>
  @if (session('admin_status'))
    <p class="success" role="status">{{ session('admin_status') }}</p>
  @endif
  @if ($errors->any())
    <p role="alert">{{ $errors->first() }}</p>
  @endif
  @forelse ($entries as $entry)
    <article class="entry">
      <strong>{{ $entry->name ?: 'Без имени' }}</strong>
      <p>{{ $entry->email }}</p>
      @if ($entry->message)
        <p>{{ $entry->message }}</p>
      @endif
      <time datetime="{{ str_replace(' ', 'T', $entry->created_at) }}Z">{{ $entry->created_at }} UTC</time>
      @if (!$reviewed)
        <div class="entry-actions">
          <button type="button" data-decision="approved" data-dialog="decision-{{ $entry->id }}">Одобрить</button>
          <button class="reject" type="button" data-decision="rejected" data-dialog="decision-{{ $entry->id }}">Отклонить</button>
        </div>
        @include('access-decision-dialog', ['revising' => false])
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
        <button type="button" class="reject" data-revise="{{ $entry->id }}" data-dialog="decision-{{ $entry->id }}">Пересмотреть решение</button>
        @include('access-decision-dialog', ['revising' => true])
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
  if (target.hasAttribute('data-close-dialog')) {
    target.closest('dialog').close();
    return;
  }
  if (!target.dataset.dialog) return;
  const dialog = document.getElementById(target.dataset.dialog);
  const outcome = dialog.querySelector('[name="decision"]');
  if (target.hasAttribute('data-revise')) {
    outcome.selectedIndex = outcome.options.length === 2 ? 1 : 0;
  } else {
    outcome.value = target.dataset.decision;
    dialog.querySelector('h2').textContent = outcome.value === 'approved' ? 'Одобрить заявку' : 'Отклонить заявку';
  }
  dialog.querySelector('textarea').value = '';
  dialog.showModal();
});
</script>
</body>
</html>
