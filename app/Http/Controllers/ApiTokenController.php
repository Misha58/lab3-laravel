<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Passport\ClientRepository;
use RuntimeException;

// Токены Passport в профиле пользователя: выпустить новый, отозвать старый
class ApiTokenController extends Controller
{
    // POST /profile/tokens — выпустить личный токен доступа (Personal Access Token)
    public function store(Request $request, ClientRepository $clients)
    {
        $data = $request->validate(
            ['token_name' => ['required', 'string', 'max:50']],
            ['token_name.required' => 'Придумайте название токена, например «Postman».']
        );

        try {
            $result = $request->user()->createToken($data['token_name']);
        } catch (RuntimeException $e) {
            // в базе ещё нет OAuth-клиента для личных токенов — создаём его и пробуем снова
            $clients->createPersonalAccessGrantClient(config('app.name'), 'users');
            $result = $request->user()->createToken($data['token_name']);
        }

        // сам токен показываем один раз (в базе хранится только его id, не текст)
        return redirect(route('profile.edit') . '#api')
            ->with('new_token', $result->accessToken)
            ->with('status', 'Токен создан. Скопируйте его сейчас — потом его не будет видно.');
    }

    // DELETE /profile/tokens/{id} — отозвать токен (с ним больше нельзя войти в API)
    public function destroy(Request $request, string $tokenId)
    {
        $token = $request->user()->tokens()->findOrFail($tokenId); // только свой токен
        $token->revoke();

        return redirect(route('profile.edit') . '#api')->with('status', 'Токен отозван.');
    }
}
