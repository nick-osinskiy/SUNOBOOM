@php
  $search = $historyFilters['q'] ?? '';
@endphp
<p>Подачи заявок, решения и пересмотры. Сначала новые события. Удалённые заявки в историю не попадают.</p>
<form class="sb-request-filters" method="get" action="{{ route('admin.access-requests', absolute: false) }}"
  aria-label="Поиск по истории заявок" data-sb-request-filters>
  <input type="hidden" name="section" value="history">
  <div class="sb-request-search">
    <label for="sb-history-query">Поиск по истории заявок</label>
    <input type="search" id="sb-history-query" name="q" value="{{ $search }}" placeholder="Номер, почта или текст заявки" maxlength="254">
  </div>
  <button type="submit">Найти</button>
  @if ($search !== '')
    <a href="{{ route('admin.access-requests', ['section' => 'history'], absolute: false) }}">Сбросить</a>
  @endif
</form>

@if ($events->isNotEmpty())
  <div class="sb-request-table-wrap">
    <table class="sb-request-table sb-access-history" aria-label="История заявок">
      <thead><tr><th scope="col">Дата и время (UTC)</th><th scope="col">Заявка</th><th scope="col">Событие</th></tr></thead>
      <tbody class="entry">
        @foreach ($events as $event)
          @php
            $decision = match ($event->decision) {
              'approved' => 'Одобрена',
              'rejected' => 'Отклонена',
              default => 'Рассмотрена без решения',
            };
          @endphp
          <tr>
            <td><time datetime="{{ str_replace(' ', 'T', $event->occurred_at) }}Z">{{ $event->occurred_at }}</time></td>
            <th scope="row"><strong>№{{ $event->public_number }}</strong><p class="sb-request-email">{{ $event->email }}</p></th>
            <td>
              <strong class="decision {{ $event->decision }}">{{ match ($event->event_kind) {
                'submitted' => 'Подана',
                'revised' => 'Пересмотрена: '.mb_strtolower($decision),
                'previous' => 'Предыдущее решение: '.mb_strtolower($decision),
                default => $decision,
              } }}</strong>
              @if ($event->reason) <p>{{ $event->reason }}</p> @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@else
  <p>{{ $search === '' ? 'История заявок пока пуста.' : 'По этому запросу события не найдены.' }}</p>
@endif
@if ($events->hasMorePages() || $events->currentPage() > 1)
  <nav class="admin-nav" aria-label="Страницы истории заявок">
    @if ($events->previousPageUrl()) <a href="{{ $events->previousPageUrl() }}">Назад</a> @endif
    @if ($events->nextPageUrl()) <a href="{{ $events->nextPageUrl() }}">Дальше</a> @endif
  </nav>
@endif
