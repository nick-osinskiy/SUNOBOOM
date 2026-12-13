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
      @if (in_array($entry->admin_notice_status, ['failed', 'not_configured', 'no_admin_address'], true))
        <p class="reason-help">{{ match ($entry->admin_notice_status) {
          'not_configured' => 'Уведомление администратору не отправлено: SMTP не настроен.',
          'no_admin_address' => 'Уведомление не отправлено: не выбран адрес администратора.',
          default => 'Отправка уведомления администратору не подтверждена.',
        } }}</p>
      @endif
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
      <details class="decision-history">
        <summary>Удалить заявку</summary>
        <form method="post" action="{{ route('admin.access-requests.delete', ['entry' => $entry->id], absolute: false) }}">
          @csrf
          <input type="hidden" name="tab" value="{{ $reviewed ? 'reviewed' : 'new' }}">
          <p>Заявка и история её решений будут удалены. Аккаунт пользователя и уже отправленные письма не изменятся.</p>
          <p><label class="delete-confirm"><input type="checkbox" name="confirm" value="1" required> Подтверждаю удаление</label></p>
          <button class="reject" type="submit">Удалить из базы</button>
        </form>
      </details>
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
