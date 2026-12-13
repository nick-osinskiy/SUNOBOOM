        <dialog class="decision-dialog" id="decision-{{ $entry->id }}" aria-labelledby="decision-title-{{ $entry->id }}">
          <form method="post" action="{{ route($revising ? 'admin.access-requests.revise' : 'admin.access-requests.review', ['entry' => $entry->id], absolute: false) }}">
            @csrf
            <h2 id="decision-title-{{ $entry->id }}">{{ $revising ? 'Пересмотреть решение' : 'Решение по заявке' }}</h2>
            @if ($revising)
              <input type="hidden" name="version" value="{{ $entry->decision_version }}">
              <label for="outcome-{{ $entry->id }}">Новое решение</label>
              <select id="outcome-{{ $entry->id }}" name="decision" required>
                <option value="">Выбрать</option>
                @if ($entry->decision !== 'approved') <option value="approved">Одобрить</option> @endif
                @if ($entry->decision !== 'rejected') <option value="rejected">Отклонить</option> @endif
              </select>
            @else
              <input type="hidden" name="decision">
            @endif
            <p class="recipient">Получатель: <strong>{{ $entry->email }}</strong></p>
            <label for="reason-{{ $entry->id }}">Причина решения</label>
            <textarea id="reason-{{ $entry->id }}" name="reason" rows="4" maxlength="1000" required autofocus aria-describedby="reason-help-{{ $entry->id }}"></textarea>
            <p class="reason-help" id="reason-help-{{ $entry->id }}">Причина войдёт в письмо без правок. Не указывай пароль и другие секреты.</p>
            @if ($revising) <p class="reason-help">Пересмотр сам не блокирует и не создаёт аккаунт.</p> @endif
            <div class="entry-actions">
              <button type="submit">Подтвердить и отправить</button>
              <button type="button" class="reject" data-close-dialog>Отмена</button>
            </div>
          </form>
        </dialog>
