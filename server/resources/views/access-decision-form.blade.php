        <section class="decision-form" id="decision-{{ $entry->id }}" aria-labelledby="decision-title-{{ $entry->id }}" @unless ($isFormOpen) hidden @endunless>
          <form method="post" action="{{ route($revising ? 'admin.access-requests.revise' : 'admin.access-requests.review', ['entry' => $entry->id] + $rowFilters, absolute: false) }}">
            @csrf
            <input type="hidden" name="request_entry" value="{{ $entry->id }}">
            <h2 id="decision-title-{{ $entry->id }}">{{ $revising ? 'Пересмотреть решение' : match ($isFormOpen ? old('decision') : null) {
              'approved' => 'Одобрить заявку', 'rejected' => 'Отклонить заявку', default => 'Решение по заявке',
            } }}</h2>
            @if ($revising)
              <input type="hidden" name="version" value="{{ $entry->decision_version }}">
              <label for="outcome-{{ $entry->id }}">Новое решение</label>
              <select id="outcome-{{ $entry->id }}" name="decision" required>
                <option value="">Выбрать</option>
                @if ($entry->decision !== 'approved') <option value="approved" @selected($isFormOpen && old('decision') === 'approved')>Одобрить</option> @endif
                @if ($entry->decision !== 'rejected') <option value="rejected" @selected($isFormOpen && old('decision') === 'rejected')>Отклонить</option> @endif
              </select>
            @else
              <input type="hidden" name="decision" value="{{ $isFormOpen ? old('decision') : '' }}">
            @endif
            <p class="recipient">Получатель: <strong>{{ $entry->email }}</strong></p>
            <label for="reason-{{ $entry->id }}">Причина решения</label>
            <textarea id="reason-{{ $entry->id }}" name="reason" rows="4" maxlength="1000" required aria-describedby="reason-help-{{ $entry->id }}">{{ $isFormOpen ? old('reason') : '' }}</textarea>
            <p class="reason-help" id="reason-help-{{ $entry->id }}">Причина войдёт в письмо без правок. Не указывай пароль и другие секреты.</p>
            @if ($entry->requested_password_hash !== null)
              <p class="reason-help">При одобрении заявитель получит ссылку для активации. Существующий аккаунт не изменится.</p>
            @elseif ($revising)
              <p class="reason-help">Пересмотр сам не блокирует и не создаёт аккаунт.</p>
            @endif
            <div class="entry-actions">
              <button type="submit">Подтвердить и отправить</button>
              <button type="button" class="reject" data-close-decision>Отмена</button>
            </div>
          </form>
        </section>
