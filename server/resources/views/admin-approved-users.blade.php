@php
  $owner = auth()->user()->is_owner;
  $query = $approvedFilters['q'] ?? '';
  $sectionParams = ['section' => 'approved-users'];
  $rowParams = $approvedFilters + ($approvedUsers->currentPage() > 1 ? ['page' => $approvedUsers->currentPage()] : []);
@endphp
<p>Только одобренные заявки, включая те, по которым аккаунт ещё не создан.</p>
@if (session('admin_status'))
  <p class="success" role="status">{{ session('admin_status') }}</p>
@endif
@if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
<form class="sb-request-filters" method="get" action="{{ route('admin.access-requests', absolute: false) }}"
  aria-label="Фильтр одобренных пользователей" data-sb-request-filters>
  <input type="hidden" name="section" value="approved-users">
  <div class="sb-request-search">
    <label for="sb-approved-query">Поиск по одобренным</label>
    <input type="search" id="sb-approved-query" name="q" value="{{ $query }}" placeholder="Номер, почта или текст из заявки"
      maxlength="254" spellcheck="false">
  </div>
  <button type="submit">Найти</button>
  @if ($query !== '')
    <a href="{{ route('admin.access-requests', $sectionParams, absolute: false) }}">Сбросить</a>
  @endif
</form>

@if ($approvedUsers->isNotEmpty())
  <p>{{ $query === '' ? 'Всего одобренных:' : 'Найдено:' }} {{ $approvedUsers->total() }}</p>
  <div class="sb-request-table-wrap">
    <table class="sb-request-table sb-approved-users" aria-label="Одобренные пользователи">
      <thead><tr>
        <th scope="col">Пользователь</th>
        <th scope="col">Заявка</th>
        <th scope="col">Аккаунт</th>
        @if ($owner) <th scope="col" aria-label="Действия"></th> @endif
      </tr></thead>
      @foreach ($approvedUsers as $user)
        @php
          $target = 'grant-'.$user->public_number;
          $canGrant = $owner && $user->has_account && !$user->has_admin;
        @endphp
        <tbody class="entry" data-request-entry>
          <tr>
            <th scope="row">
              @if ($user->name) <strong>{{ $user->name }}</strong> @endif
              <p class="sb-request-email">{{ $user->email }}</p>
            </th>
            <td>№{{ $user->public_number }}</td>
            <td>
              @if ($user->has_admin)
                <span class="decision approved">Администратор</span>
              @elseif ($user->has_account)
                <span class="decision approved">Создан</span>
              @elseif ($user->can_activate)
                <span class="reason-help">Ожидает активации</span>
              @else
                <span class="reason-help">Не создан</span>
              @endif
            </td>
            @if ($owner)
              <td>
                @if ($canGrant)
                  @include('admin-action-icon', ['icon' => 'shield', 'label' => 'Назначить администратором', 'target' => $target])
                @endif
              </td>
            @endif
          </tr>
          @if ($canGrant)
            <tr class="sb-request-expanded" hidden><td colspan="4">
              <section id="{{ $target }}" class="decision-form sb-grant-role" hidden>
                <h2 tabindex="-1">Выдать права администратора?</h2>
                <p>Пользователь <strong>{{ $user->email }}</strong> сможет видеть и обрабатывать заявки.</p>
                <form method="post" action="{{ route('admin.users.grant-admin', $rowParams, absolute: false) }}">
                  @csrf
                  <input type="hidden" name="email" value="{{ $user->email }}">
                  <input type="hidden" name="approved_number" value="{{ $user->public_number }}">
                  <label class="delete-confirm"><input type="checkbox" name="confirm" value="1" required> Подтверждаю выдачу прав администратора</label>
                  <div class="entry-actions">
                    <button type="submit">Выдать права</button>
                    <button type="button" class="reject" data-close-decision>Отмена</button>
                  </div>
                </form>
              </section>
            </td></tr>
          @endif
        </tbody>
      @endforeach
    </table>
  </div>
@else
  <p>{{ $query === '' ? 'Одобренных пользователей пока нет.' : 'По этому запросу никого не найдено.' }}</p>
@endif
@if ($approvedUsers->hasMorePages() || $approvedUsers->currentPage() > 1)
  <nav class="admin-nav" aria-label="Страницы одобренных пользователей">
    @if ($approvedUsers->previousPageUrl()) <a href="{{ $approvedUsers->previousPageUrl() }}">Назад</a> @endif
    @if ($approvedUsers->nextPageUrl()) <a href="{{ $approvedUsers->nextPageUrl() }}">Дальше</a> @endif
  </nav>
@endif
