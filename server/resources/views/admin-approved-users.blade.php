<p>Только одобренные заявки, включая те, по которым аккаунт ещё не создан.</p>
@if ($approvedUsers->isNotEmpty())
  <p>Всего одобренных: {{ $approvedUsers->total() }}</p>
  <div class="sb-request-table-wrap">
    <table class="sb-request-table sb-approved-users" aria-label="Одобренные пользователи">
      <thead><tr>
        <th scope="col">Пользователь</th>
        <th scope="col">Заявка</th>
        <th scope="col">Аккаунт</th>
      </tr></thead>
      <tbody class="entry">
        @foreach ($approvedUsers as $user)
          <tr>
            <th scope="row">
              @if ($user->name) <strong>{{ $user->name }}</strong> @endif
              <p class="sb-request-email">{{ $user->email }}</p>
            </th>
            <td>№{{ $user->public_number }}</td>
            <td>
              @if ($user->has_account)
                <span class="decision approved">Создан</span>
              @elseif ($user->can_activate)
                <span class="reason-help">Ожидает активации</span>
              @else
                <span class="reason-help">Не создан</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@else
  <p>Одобренных пользователей пока нет.</p>
@endif
@if ($approvedUsers->hasMorePages() || $approvedUsers->currentPage() > 1)
  <nav class="admin-nav" aria-label="Страницы одобренных пользователей">
    @if ($approvedUsers->previousPageUrl()) <a href="{{ $approvedUsers->previousPageUrl() }}">Назад</a> @endif
    @if ($approvedUsers->nextPageUrl()) <a href="{{ $approvedUsers->nextPageUrl() }}">Дальше</a> @endif
  </nav>
@endif
