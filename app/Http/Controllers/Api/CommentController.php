<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Models\City;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

// REST API для отзывов (вспомогательная сущность). В ответе у каждого отзыва есть данные города.
class CommentController extends Controller
{
    // Правила и сообщения для текста отзыва (как на сайте)
    private const BODY_RULES = ['required', 'string', 'min:3', 'max:1000', 'not_regex:/<[^>]*>/'];
    private const MESSAGES = [
        'body.required'   => 'Напишите текст отзыва.',
        'body.min'        => 'Отзыв слишком короткий: минимум :min символа.',
        'body.max'        => 'Отзыв слишком длинный: максимум :max символов.',
        'body.not_regex'  => 'В отзыве нельзя использовать HTML-теги.',
        'city_id.required' => 'Укажите city_id — к какому городу отзыв.',
        'city_id.exists'  => 'Города с таким city_id нет.',
    ];

    // GET /api/comments — все отзывы, новые сверху; ?city_id=2 — только отзывы одного города
    public function index(Request $request)
    {
        $comments = Comment::with(['user', 'city.user'])
            ->when($request->filled('city_id'), fn ($q) => $q->where('city_id', $request->integer('city_id')))
            ->latest()
            ->get();

        return CommentResource::collection($comments);
    }

    // GET /api/comments/{id} — один отзыв
    public function show(Comment $comment)
    {
        return new CommentResource($comment->load(['user', 'city.user']));
    }

    // POST /api/comments — добавить отзыв: {"city_id": 2, "body": "..."}
    public function store(Request $request)
    {
        $data = $request->validate([
            // только существующий и не удалённый город
            'city_id' => ['required', 'integer', 'exists:cities,id,deleted_at,NULL'],
            'body'    => self::BODY_RULES,
        ], self::MESSAGES);

        // автора запишет событие creating в модели Comment
        $comment = City::findOrFail($data['city_id'])->comments()->create(['body' => $data['body']]);

        return (new CommentResource($comment->load(['user', 'city.user'])))
            ->response()
            ->setStatusCode(201);
    }

    // PUT /api/comments/{id} — изменить текст отзыва (автор или администратор)
    public function update(Request $request, Comment $comment)
    {
        Gate::authorize('update-comment', $comment); // иначе 403

        $data = $request->validate(['body' => self::BODY_RULES], self::MESSAGES);
        $comment->update($data);

        return new CommentResource($comment->load(['user', 'city.user']));
    }
}
