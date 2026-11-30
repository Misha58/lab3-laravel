# Лабораторная работа 6. REST API и Laravel Passport
Баширов Михаил · «Города Португалии» (продолжение ЛР3–ЛР5)

---

## ИНСТРУКЦИЯ ПО УСТАНОВКЕ (Windows + VS Code)

### Что нужно на компьютере
- **PHP 8.2+**, в `php.ini` включены (без `;` в начале строки):
  `extension=curl`, `extension=fileinfo`, `extension=gd`, `extension=mbstring`,
  `extension=openssl`, `extension=pdo_sqlite`, `extension=sqlite3`, `extension=zip`.
  Какой `php.ini` используется, показывает `php --ini`, проверка: `php -m`.
- **Composer**, **Node.js**, **Git**, **VS Code**, **Postman** (для проверки API).

### Установка с нуля (по одной команде, в папке проекта)
```
composer install
php -r "copy('.env.example', '.env');"
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate --seed
php artisan passport:keys
php artisan passport:client --personal --provider=users --name="Personal Access Client"
php artisan storage:link
npm install
npm run dev
php artisan serve
```
Сайт: **http://127.0.0.1:8000**, API: **http://127.0.0.1:8000/api**.
Сидер создаёт пользователей `mikhail`, `kate`, `ivan` (почта `имя@example.com`, пароль `password`),
5 городов, друзей и отзывы. `passport:keys` создаёт ключи шифрования токенов
`storage/oauth-private.key` и `storage/oauth-public.key` (в git они не попадают, их создают на каждом компьютере).
`passport:client --personal` создаёт OAuth-клиент, от имени которого выпускаются личные токены
(если забыть, сайт создаст его сам при выпуске первого токена в профиле).

Администратор назначается вручную:
```
php artisan tinker
App\Models\User::where('name', 'mikhail')->update(['is_admin' => true])
exit
```

### Если проект ЛР5 уже установлен (база с данными есть)
```
composer install           # подтянет laravel/passport
php artisan migrate        # добавит таблицы oauth_* (клиенты и токены), данные останутся
php artisan passport:keys  # ключи для токенов
php artisan passport:client --personal --provider=users --name="Personal Access Client"
php artisan serve
```

### Если что-то не работает
| Ошибка | Что делать |
|---|---|
| `requires ext-...` | включить расширение в `php.ini`, перезапустить терминал |
| `curl error 28 ... packagist` | `composer config -g repos.packagist composer https://mirrors.aliyun.com/composer/` и `composer config -g process-timeout 2000`, затем снова `composer install` (или VPN) |
| `Class "Laravel\Passport\..." not found` | пакет не установлен: `composer install` (или папка `vendor` из готового архива) |
| `Key path "...oauth-private.key" does not exist` | не созданы ключи: `php artisan passport:keys` |
| `Personal access client not found` | `php artisan passport:client --personal --provider=users` (на сайте клиент создаётся сам при выпуске первого токена) |
| в Postman ответ — HTML-страница входа | не передан токен: вкладка Authorization → Bearer Token |
| `npm warn`, `vulnerabilities` | норма. **Не запускать** `npm audit fix --force` |

---

## ЧТО СДЕЛАНО В ЛР6

### Laravel Passport (OAuth2)
- Пакет `laravel/passport` (composer.json), миграции `oauth_*` в `database/migrations` (клиенты, токены).
- `config/auth.php`: охранник `api` с драйвером `passport`.
- `app/Models/User.php`: `implements OAuthenticatable`, трейт `HasApiTokens` — у пользователя есть `createToken()` и `tokens()`.
- **Токены в профиле**: войти на сайт → имя в шапке (Профиль) → блок «Доступ к API».
  Там адрес API, тип авторизации, заголовок, кнопка «Создать токен» и список токенов с кнопкой «Отозвать».
  Контроллер `app/Http/Controllers/ApiTokenController.php`, маршруты `tokens.store`, `tokens.destroy`.

### REST API (`routes/api.php`, все запросы с токеном)
| Метод | Адрес | Что делает |
|---|---|---|
| GET | `/api/user` | кто я (проверка токена) |
| GET | `/api/cities` | список городов |
| GET | `/api/cities/{id}` | один город |
| POST | `/api/cities` | добавить город (владелец = пользователь токена) |
| PUT | `/api/cities/{id}` | изменить город (владелец или администратор), можно прислать только изменяемые поля |
| GET | `/api/comments` | все отзывы (`?city_id=2` — отзывы одного города) |
| GET | `/api/comments/{id}` | один отзыв |
| POST | `/api/comments` | добавить отзыв: `{"city_id": 2, "body": "..."}` |
| PUT | `/api/comments/{id}` | изменить текст отзыва (автор или администратор) |

- Контроллеры: `app/Http/Controllers/Api/CityController.php`, `Api/CommentController.php`.
- **Ресурсы** (как данные выглядят в JSON): `app/Http/Resources/CityResource.php`, `CommentResource.php`.
- В **отзыве** есть поле `city` — полные данные основной сущности (города).
- **Признак «друга»**: в городе поле `owner_is_friend`, в отзыве `author_is_friend` —
  `true`, если владелец записи друг того пользователя, чей токен в запросе.
- Проверка данных: для городов `app/Http/Requests/ApiCityRequest.php` (правила формы сайта, фото необязательно),
  для отзывов — правила в контроллере. Ошибки приходят в JSON с кодом 422.
- Права те же, что на сайте: Gate `modify-object` для городов, новый Gate `update-comment` для отзывов,
  события моделей. Чужое изменить нельзя — ответ 403.
- `app/Http/Middleware/ForceJsonResponse.php` — все ответы `/api` в JSON (в том числе ошибки 401, 403, 404).
- Сайт работает как раньше: вход через сессию (охранник `web`), API — по токену (охранник `api`).

### Проверка в Postman
Готовая коллекция запросов: файл **`lab6.postman_collection.json`** в корне проекта
(Postman → Import → выбрать файл; затем у коллекции вкладка Variables → в `token` вставить токен).

Или вручную:
1. Войти на сайт → Профиль → «Создать токен» → скопировать токен.
2. В Postman у запроса: вкладка **Authorization** → Type **Bearer Token** → вставить токен.
3. `GET http://127.0.0.1:8000/api/user` — вернёт ваши данные.
4. `GET http://127.0.0.1:8000/api/cities` — список городов с `owner` и `owner_is_friend`.
5. `POST http://127.0.0.1:8000/api/comments`, вкладка Body → **raw** → **JSON**:
   ```json
   {"city_id": 1, "body": "Отличный город, был там летом"}
   ```
   Ответ 201: отзыв с полем `city` (данные города) и `author_is_friend`.
6. `PUT http://127.0.0.1:8000/api/comments/1`, Body JSON: `{"body": "Исправленный текст"}`.
7. `POST http://127.0.0.1:8000/api/cities`, Body JSON:
   ```json
   {"name": "Лиссабон", "name_pt": "Lisboa", "district": "Лиссабон", "published_at": "2026-11-28",
    "summary": "Столица и крупнейший город Португалии.", "description": "Лиссабон стоит на семи холмах на берегу реки Тежу, знаменит старым трамваем."}
   ```
8. `PUT http://127.0.0.1:8000/api/cities/6`, Body JSON: `{"summary": "Новый короткий текст для карточки."}`.
   Фото через API можно передать только в **form-data** запросом `POST` с полем `_method=PUT`.

---

## ИЗ ЛР5 (без изменений)

### Вспомогательная сущность: отзывы о городах
- **Миграция** `2026_11_22_000001_create_comments_table.php`: таблица `comments`
  (`city_id` → cities, `user_id` → users, `body`, даты). Ключи с `cascadeOnDelete`:
  удалили город навсегда или пользователя — удаляются и отзывы.
- **Модель** `app/Models/Comment.php`: связи `city()` и `user()` (`belongsTo`),
  событие `creating` записывает автора = вошедший пользователь.
- **Связи «один ко многим»**: `$city->comments` (отзывы города, новые сверху),
  `$user->comments` (отзывы пользователя).
- **Контроллер** `CommentController`: `store` — добавить отзыв к **любому** городу (своему или чужому),
  `destroy` — удалить (автор отзыва или администратор, Gate `delete-comment`).
- **Шаблон** `resources/views/cities/_comments.blade.php`: список отзывов и форма,
  выводится на странице города `/cities/{id}`. В окне «Подробнее» — число отзывов и ссылка,
  на карточке города — значок с числом отзывов.

### Друзья: связь «многие ко многим» между пользователями
- **Миграция** `2026_11_22_000002_create_friendships_table.php`: таблица `friendships`
  (`user_id` — кто добавил, `friend_id` — кого), пара уникальна.
- **Модель** `User`: `friends()` → `belongsToMany(User::class, 'friendships', 'user_id', 'friend_id')`,
  `isFriendWith($user)`, `feed()` — города друзей.
- **Контроллер** `FriendController`: `store` — добавить в друзья, `destroy` — удалить, `feed` — лента.
- **Кнопки** «В друзья» / «Удалить из друзей» (`users/_friend_button.blade.php`):
  на странице `/users`, на странице пользователя `/users/{имя}/cities` и в ленте.

### Расширенный уровень
- **Лента** `/feed` (пункт «Лента» в шапке): новые города друзей по дате добавления (новые сверху)
  и список друзей.
- **Подсветка отзывов друзей**: если вошедший пользователь открывает любой город,
  отзывы его друзей выделены зелёной полосой, иконкой и значком «друг»
  (в окне «Подробнее» — значок «есть от друзей»).
- **Событие «обоюдной дружбы»**: промежуточная модель `app/Models/Friendship.php` (Pivot).
  Связь `friends()` подключена через `->using(Friendship::class)`, поэтому при `attach` и `detach`
  срабатывают события модели:
  - `created` — A добавил B → автоматически создаётся связь B → A;
  - `deleted` — A удалил B → автоматически удаляется связь B → A.

### Маршруты ЛР5 (только для вошедших)
| Метод | Адрес | Имя | Действие |
|---|---|---|---|
| POST | `/cities/{city}/comments` | `comments.store` | добавить отзыв |
| DELETE | `/comments/{comment}` | `comments.destroy` | удалить отзыв |
| POST | `/users/{имя}/friend` | `friends.store` | добавить в друзья |
| DELETE | `/users/{имя}/friend` | `friends.destroy` | удалить из друзей |
| GET | `/feed` | `feed` | лента друзей |

### Проверка в tinker (`php artisan tinker`)
```php
$kate = App\Models\User::where('name', 'kate')->first();
$ivan = App\Models\User::where('name', 'ivan')->first();

$kate->friends->pluck('name')                  // друзья Kate
$kate->friends()->detach($ivan->id)            // Kate удалила Ivan
$ivan->friends->pluck('name')                  // у Ivan Kate тоже пропала (обоюдно)
$kate->friends()->attach($ivan->id)            // Kate снова добавила Ivan
$ivan->friends->pluck('name')                  // у Ivan Kate появилась сама (событие created)

App\Models\City::where('name_pt', 'Aveiro')->first()->comments->pluck('body')   // отзывы города
$kate->comments->pluck('body')                                                // отзывы Kate
$kate->feed()->get()->pluck('name')                                           // лента Kate
```

---

## Из ЛР4 (без изменений)
- Laravel Breeze: вход, регистрация, профиль; страницы на Bootstrap.
- `cities.user_id`, `users.is_admin`, связи `$user->cities`, `$city->user`.
- Права: Gates `modify-object`, `admin`; `middleware('auth')`; события модели `City`.
- Мягкое удаление: восстанавливать и удалять навсегда может только администратор.
