<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Seeder;

// Тестовые друзья и отзывы (ЛР5).
// Берёт первых трёх пользователей и все города, какие есть в базе, — имена не важны.
// Можно запускать повторно: дубли дружбы и отзывов не создаются.
class CommentSeeder extends Seeder
{
    // php artisan db:seed --class=CommentSeeder
    public function run(): void
    {
        $users = User::orderBy('id')->take(3)->get();
        $cities = City::orderBy('id')->get();

        if ($users->count() < 2 || $cities->isEmpty()) {
            $this->command->warn('Нужно хотя бы 2 пользователя и 1 город.');
            return;
        }

        // ---------- ДРУЖБА ----------
        // первый ↔ второй, третий ↔ второй (обратную связь создаст событие в модели Friendship)
        // syncWithoutDetaching не добавит пару второй раз
        $users[0]->friends()->syncWithoutDetaching([$users[1]->id]);
        if ($users->count() > 2) {
            $users[2]->friends()->syncWithoutDetaching([$users[1]->id]);
        }
        $this->command->info('Друзья: ' . $users[0]->name . ' ↔ ' . $users[1]->name
            . ($users->count() > 2 ? ', ' . $users[2]->name . ' ↔ ' . $users[1]->name : ''));

        // ---------- ОТЗЫВЫ ----------
        $texts = [
            'Очень красивый город, обязательно вернусь ещё раз.',
            'Гуляли по старому центру весь день, впечатления отличные.',
            'Летом много туристов, лучше приезжать весной или осенью.',
            'Понравилась местная кухня и виды на реку.',
            'Хорошее место для поездки на выходные.',
        ];

        $added = 0;
        foreach ($texts as $i => $text) {
            $city = $cities[$i % $cities->count()];   // города по очереди
            $user = $users[$i % $users->count()];     // авторы по очереди

            // firstOrNew: такой отзыв уже есть — второй раз не создаём
            $comment = Comment::firstOrNew([
                'city_id' => $city->id,
                'user_id' => $user->id,
                'body'    => $text,
            ]);
            if (! $comment->exists) {
                // город и автора задаём вручную: в консоли нет вошедшего пользователя
                $comment->city_id = $city->id;
                $comment->user_id = $user->id;
                $comment->save();
                $added++;
            }
        }
        $this->command->info("Добавлено отзывов: {$added}");
    }
}