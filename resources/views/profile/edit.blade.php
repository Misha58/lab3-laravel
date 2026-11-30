@extends('layouts.app')

@section('title', 'Профиль')

@section('content')
  <h1>Профиль</h1>

  <div class="row g-4 mb-5" style="max-width: 720px">
    <!-- имя и email -->
    <div class="col-12">
      <div class="card"><div class="card-body p-4">
        <h2 class="h5">Данные профиля</h2>
        <form method="POST" action="{{ route('profile.update') }}">
          @csrf
          @method('PATCH')
          @include('auth._field', ['name' => 'name', 'label' => 'Имя пользователя', 'value' => old('name', $user->name),
              'help' => 'Если поменять имя, поменяется и адрес вашей страницы.', 'attrs' => 'required'])
          @include('auth._field', ['name' => 'email', 'label' => 'Email', 'type' => 'email',
              'value' => old('email', $user->email), 'attrs' => 'required'])
          <button type="submit" class="btn btn-primary">Сохранить</button>
        </form>
      </div></div>
    </div>

    <!-- доступ к REST API: токены Passport (ЛР6) -->
    <div class="col-12" id="api">
      <div class="card city-details"><div class="card-body p-4">
        <h2 class="h5">Доступ к API (OAuth2, Laravel Passport)</h2>
        <p class="text-muted small mb-3">Чтобы работать с API из Postman, выпустите токен и передавайте его в каждом запросе.</p>

        {{-- данные для подключения --}}
        <table class="table table-sm small mb-3">
          <tr><th class="w-25">Адрес API</th><td><code>{{ url('/api') }}</code></td></tr>
          <tr><th>Тип</th><td>Bearer Token (Personal Access Token)</td></tr>
          <tr><th>Заголовок</th><td><code>Authorization: Bearer &lt;токен&gt;</code></td></tr>
          <tr><th>Ваш id</th><td><code>{{ $user->id }}</code> ({{ $user->name }})</td></tr>
          <tr><th>Проверка</th><td><code>GET {{ url('/api/user') }}</code></td></tr>
        </table>

        {{-- новый токен показываем один раз сразу после создания --}}
        @if (session('new_token'))
          <div class="alert alert-success">
            <p class="mb-2"><strong>Новый токен</strong> (скопируйте сейчас, больше он показан не будет):</p>
            <textarea class="form-control font-monospace small" rows="5" readonly onclick="this.select()">{{ session('new_token') }}</textarea>
          </div>
        @endif

        {{-- выпустить токен --}}
        <form method="POST" action="{{ route('tokens.store') }}" class="row g-2 align-items-start mb-3">
          @csrf
          <div class="col-sm-8">
            <input type="text" name="token_name" class="form-control @error('token_name') is-invalid @enderror"
                   value="{{ old('token_name', 'Postman') }}" maxlength="50" required placeholder="Название токена">
            <div class="invalid-feedback">{{ $errors->first('token_name') }}</div>
          </div>
          <div class="col-sm-4">
            <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-key me-1"></i>Создать токен</button>
          </div>
        </form>

        {{-- действующие токены --}}
        <h3 class="h6">Мои токены ({{ $tokens->count() }})</h3>
        @forelse ($tokens as $token)
          <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
            <span>
              <i class="fa-solid fa-key text-muted me-1"></i><strong>{{ $token->name }}</strong>
              <span class="text-muted ms-1">создан {{ $token->created_at->format('d.m.Y H:i') }},
                действует до {{ $token->expires_at?->format('d.m.Y') }}</span>
            </span>
            <form method="POST" action="{{ route('tokens.destroy', $token->id) }}">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-sm btn-outline-danger">Отозвать</button>
            </form>
          </div>
        @empty
          <p class="text-muted small mb-0">Токенов пока нет.</p>
        @endforelse
      </div></div>
    </div>

    <!-- смена пароля -->
    <div class="col-12">
      <div class="card"><div class="card-body p-4">
        <h2 class="h5">Смена пароля</h2>
        <form method="POST" action="{{ route('password.update') }}">
          @csrf
          @method('PUT')
          @include('auth._field', ['name' => 'current_password', 'bag' => 'updatePassword', 'label' => 'Текущий пароль',
              'type' => 'password', 'attrs' => 'autocomplete="current-password"'])
          @include('auth._field', ['name' => 'password', 'bag' => 'updatePassword', 'label' => 'Новый пароль',
              'type' => 'password', 'attrs' => 'autocomplete="new-password"'])
          @include('auth._field', ['name' => 'password_confirmation', 'bag' => 'updatePassword', 'label' => 'Новый пароль ещё раз',
              'type' => 'password', 'attrs' => 'autocomplete="new-password"'])
          <button type="submit" class="btn btn-primary">Сменить пароль</button>
        </form>
      </div></div>
    </div>

    <!-- удаление аккаунта -->
    <div class="col-12">
      <div class="card border-danger"><div class="card-body p-4">
        <h2 class="h5">Удалить аккаунт</h2>
        <p class="text-muted">Аккаунт удалится навсегда. Ваши города останутся на сайте без автора.</p>
        <form method="POST" action="{{ route('profile.destroy') }}"
              onsubmit="return confirm('Точно удалить аккаунт?')">
          @csrf
          @method('DELETE')
          @include('auth._field', ['name' => 'password', 'bag' => 'userDeletion', 'label' => 'Пароль для подтверждения',
              'type' => 'password', 'attrs' => 'required'])
          <button type="submit" class="btn btn-danger">Удалить аккаунт</button>
        </form>
      </div></div>
    </div>
  </div>
@endsection
