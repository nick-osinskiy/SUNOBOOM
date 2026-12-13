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
  @forelse ($entries as $entry)
    <article class="entry">
      <strong>{{ $entry->name ?: 'Без имени' }}</strong>
      <p>{{ $entry->email }}</p>
      @if ($entry->message)
        <p>{{ $entry->message }}</p>
      @endif
      <time datetime="{{ str_replace(' ', 'T', $entry->created_at) }}Z">{{ $entry->created_at }} UTC</time>
      @if (!$reviewed)
        <form class="entry-actions" method="post" action="{{ route('admin.access-requests.review', ['entry' => $entry->id], absolute: false) }}">
          @csrf
          <button type="submit" name="decision" value="approved">Одобрить</button>
          <button class="reject" type="submit" name="decision" value="rejected">Отклонить</button>
        </form>
      @else
        <p class="decision {{ $entry->decision === 'approved' ? 'approved' : ($entry->decision === 'rejected' ? 'rejected' : '') }}">
          {{ match ($entry->decision) {
            'approved' => 'Одобрена',
            'rejected' => 'Отклонена',
            default => 'Рассмотрена без решения',
          } }}
        </p>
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
</body>
</html>
