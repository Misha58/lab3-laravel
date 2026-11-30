# Лабораторная работа 6. REST API и Laravel Passport
Баширов Михаил - «Города Португалии»

---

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
