<section class="decision-form sb-grant-role" aria-labelledby="sb-grant-admin-title">
  <h2 id="sb-grant-admin-title">Назначить администратора</h2>
  <p>Администратор сможет видеть и обрабатывать заявки. Право назначать других администраторов останется у владельца.</p>
  @if (session('admin_status'))
    <p class="success" role="status">{{ session('admin_status') }}</p>
  @endif
  @if ($errors->any())
    <p role="alert">{{ $errors->first() }}</p>
  @endif
  <form method="post" action="{{ route('admin.users.grant-admin', absolute: false) }}">
    @csrf
    <label for="sb-grant-email">Почта существующего аккаунта</label>
    <input id="sb-grant-email" name="email" type="email" value="{{ old('email') }}" required maxlength="254"
      autocomplete="off" autocapitalize="none" spellcheck="false">
    <label class="delete-confirm"><input type="checkbox" name="confirm" value="1" required> Подтверждаю выдачу прав администратора</label>
    <div class="entry-actions"><button type="submit">Назначить администратором</button></div>
  </form>
</section>
