  @php
    $search = $filters['q'] ?? '';
    $outcome = $filters['outcome'] ?? '';
    $hasFilters = $search !== '' || $outcome !== '';
    $searchOnly = $search === '' ? [] : ['q' => $search];
    $activeTab = $reviewed ? ['status' => 'reviewed'] : [];
    $rowFilters = array_diff_key($filters, ['status' => true]);
    $noteFilters = $rowFilters + ($entries->currentPage() > 1 ? ['page' => $entries->currentPage()] : []);
  @endphp
  <nav class="admin-bar" aria-label="Статус заявок">
    <a href="{{ route('admin.access-requests', $searchOnly, absolute: false) }}" @if (!$reviewed) aria-current="page" @endif>Новые</a>
    <a href="{{ route('admin.access-requests', ['status' => 'reviewed'] + $searchOnly, absolute: false) }}" @if ($reviewed) aria-current="page" @endif>Рассмотренные</a>
  </nav>
  <form class="sb-request-filters" method="get" action="{{ route('admin.access-requests', absolute: false) }}"
    aria-label="Фильтры заявок" data-sb-request-filters>
    @if ($reviewed) <input type="hidden" name="status" value="reviewed"> @endif
    <div class="sb-request-search">
      <label for="sb-request-query">Поиск по заявкам</label>
      <input type="search" id="sb-request-query" name="q" value="{{ $search }}" placeholder="Номер, почта, текст, причина или заметка" maxlength="254" spellcheck="false">
    </div>
    @if ($reviewed)
      <div>
        <label for="sb-request-outcome">Решение</label>
        <select id="sb-request-outcome" name="outcome">
          <option value="">Все решения</option>
          <option value="approved" @selected($outcome === 'approved')>Одобренные</option>
          <option value="rejected" @selected($outcome === 'rejected')>Отклонённые</option>
          <option value="legacy" @selected($outcome === 'legacy')>Без решения</option>
        </select>
      </div>
    @endif
    <button type="submit">Найти</button>
    @if ($hasFilters)
      <a href="{{ route('admin.access-requests', $activeTab, absolute: false) }}">Сбросить</a>
    @endif
  </form>
  @if (session('admin_status'))
    <p class="success" role="status">{{ session('admin_status') }}</p>
  @endif
  @if ($errors->any())
    <p role="alert">{{ $errors->first() }}</p>
  @endif
  @if ($entries->count())
    <div class="sb-request-table-wrap">
    <table class="sb-request-table" aria-label="{{ $reviewed ? 'Рассмотренные заявки' : 'Новые заявки' }}">
      <thead><tr>
        <th scope="col">Заявитель</th>
        <th scope="col" class="sb-request-date">Подана (UTC)</th>
        <th scope="col">Статус</th>
        <th scope="col">Действия</th>
      </tr></thead>
      @foreach ($entries as $entry)
        @php
          $isFormOpen = $errors->any() && (string) old('request_entry') === (string) $entry->id;
          $deleting = $isFormOpen && old('tab') !== null;
          $noteError = $isFormOpen && $errors->has('admin_note');
          $detailsOpen = $noteError || (int) session('admin_details_entry') === (int) $entry->id;
          $decisionOpen = $isFormOpen && !$deleting && !$noteError;
          $deleteId = 'delete-'.$entry->id;
          $decisionId = 'decision-'.$entry->id;
          $detailId = 'request-info-'.$entry->id;
          $resendId = 'resend-'.$entry->id;
          $canResend = $reviewed && $entry->decision_reason !== null && in_array($entry->notification_status, ['failed', 'not_configured', 'pending'], true);
        @endphp
        <tbody class="entry" data-request-entry>
          <tr>
            <th scope="row"><strong>Заявка №{{ $entry->public_number }}</strong>@if ($entry->name)<p>{{ $entry->name }}</p>@endif<p class="sb-request-email">{{ $entry->email }}</p></th>
            <td class="sb-request-date"><time datetime="{{ str_replace(' ', 'T', $entry->created_at) }}Z">{{ $entry->created_at }}</time></td>
            <td><span class="decision {{ $entry->decision }}">{{ $reviewed ? match ($entry->decision) {
              'approved' => 'Одобрена', 'rejected' => 'Отклонена', default => 'Рассмотрена',
            } : 'Новая' }}</span></td>
            <td><div class="sb-request-actions">
              @if (!$reviewed)
                @include('admin-action-icon', ['icon' => 'approve', 'label' => 'Одобрить', 'target' => $decisionId, 'decision' => 'approved', 'expanded' => $decisionOpen && old('decision') === 'approved'])
                @include('admin-action-icon', ['icon' => 'reject', 'label' => 'Отклонить', 'target' => $decisionId, 'decision' => 'rejected', 'expanded' => $decisionOpen && old('decision') === 'rejected'])
              @else
                @include('admin-action-icon', ['icon' => 'edit', 'label' => 'Пересмотреть решение', 'target' => $decisionId, 'expanded' => $decisionOpen])
              @endif
              @if ($canResend)
                @include('admin-action-icon', ['icon' => 'mail', 'label' => 'Повторить отправку письма', 'target' => $resendId])
              @endif
              @include('admin-action-icon', ['icon' => 'details', 'label' => 'Подробности заявки', 'target' => $detailId, 'expanded' => $detailsOpen])
              @include('admin-action-icon', ['icon' => 'delete', 'label' => 'Удалить заявку', 'target' => $deleteId, 'expanded' => $deleting])
            </div></td>
          </tr>
          <tr class="sb-request-expanded" @unless ($isFormOpen || $detailsOpen) hidden @endunless>
            <td colspan="4">
              @include('access-decision-form', ['revising' => $reviewed, 'isFormOpen' => $decisionOpen])
              <section id="{{ $detailId }}" class="decision-form" @unless ($detailsOpen) hidden @endunless>
                <h2 tabindex="-1">Подробности заявки</h2>
                <p><strong>Подана:</strong> {{ $entry->created_at }} UTC</p>
                <p><strong>Сообщение:</strong> {{ $entry->message ?: 'Без сообщения' }}</p>
                @if (in_array($entry->admin_notice_status, ['failed', 'not_configured', 'no_admin_address'], true))
                  <p class="reason-help">{{ match ($entry->admin_notice_status) {
                    'not_configured' => 'Уведомление администратору не отправлено: SMTP не настроен.',
                    'no_admin_address' => 'Уведомление не отправлено: не выбран адрес администратора.',
                    default => 'Отправка уведомления администратору не подтверждена.',
                  } }}</p>
                @endif
                @if ($reviewed && $entry->decision_reason !== null)
                  <p><strong>Причина:</strong> {{ $entry->decision_reason }}</p>
                  <p>{{ \App\Support\DecisionMail::statusText($entry->notification_status) }}</p>
                @elseif ($reviewed)
                  <p>Рассмотрена без решения.</p>
                @endif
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
                <form method="post" action="{{ route('admin.access-requests.note', ['entry' => $entry->id] + $noteFilters, absolute: false) }}">
                  @csrf
                  <input type="hidden" name="request_entry" value="{{ $entry->id }}">
                  <label for="admin-note-{{ $entry->id }}">Заметка администратора</label>
                  <textarea id="admin-note-{{ $entry->id }}" name="admin_note" rows="3" maxlength="2000" aria-describedby="admin-note-help-{{ $entry->id }}">{{ $noteError ? old('admin_note') : $entry->admin_note }}</textarea>
                  <p class="reason-help" id="admin-note-help-{{ $entry->id }}">Только для администраторов, в письма не попадает. Чтобы удалить заметку, очисти поле и сохрани.</p>
                  <div class="entry-actions"><button type="submit">Сохранить заметку</button></div>
                </form>
              </section>
              @if ($canResend)
                <section class="decision-form" id="{{ $resendId }}" hidden>
                  <form method="post" action="{{ route('admin.access-requests.resend', ['entry' => $entry->id] + $rowFilters, absolute: false) }}">
                    @csrf
                    <input type="hidden" name="version" value="{{ $entry->decision_version }}">
                    <h2 tabindex="-1">Повторить отправку письма?</h2>
                    <p>Уведомление о текущем решении будет отправлено на {{ $entry->email }}.</p>
                    <div class="entry-actions">
                      <button type="submit">Отправить снова</button>
                      <button class="reject" type="button" data-close-decision>Отмена</button>
                    </div>
                  </form>
                </section>
              @endif
              <section class="decision-form" id="{{ $deleteId }}" @unless ($deleting) hidden @endunless>
                <form method="post" action="{{ route('admin.access-requests.delete', ['entry' => $entry->id] + $rowFilters, absolute: false) }}">
                  @csrf
                  <input type="hidden" name="request_entry" value="{{ $entry->id }}">
                  <input type="hidden" name="tab" value="{{ $reviewed ? 'reviewed' : 'new' }}">
                  <h2 tabindex="-1">Удалить заявку {{ $entry->email }}?</h2>
                  <p>Заявка и история её решений будут удалены. Аккаунт пользователя и уже отправленные письма не изменятся.</p>
                  <p><label class="delete-confirm"><input type="checkbox" name="confirm" value="1" required> Подтверждаю удаление</label></p>
                  <div class="entry-actions">
                    <button class="reject" type="submit">Удалить из базы</button>
                    <button class="reject" type="button" data-close-decision>Отмена</button>
                  </div>
                </form>
              </section>
            </td>
          </tr>
        </tbody>
      @endforeach
    </table>
    </div>
  @else
    <p>{{ $hasFilters ? 'По этим фильтрам ничего не найдено.' : ($reviewed ? 'Рассмотренных заявок пока нет.' : 'Новых заявок пока нет.') }}</p>
  @endif
  @if ($entries->hasMorePages() || $entries->currentPage() > 1)
    <nav class="admin-nav" aria-label="Страницы заявок">
      @if ($entries->previousPageUrl()) <a href="{{ $entries->previousPageUrl() }}">Назад</a> @endif
      @if ($entries->nextPageUrl()) <a href="{{ $entries->nextPageUrl() }}">Дальше</a> @endif
    </nav>
  @endif
