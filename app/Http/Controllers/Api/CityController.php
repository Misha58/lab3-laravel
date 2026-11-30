<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiCityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Services\ImageService;
use Illuminate\Support\Facades\Gate;

// REST API для городов (основная сущность). Все запросы — с токеном Passport.
class CityController extends Controller
{
    // Сервис для обрезки и сохранения фото (тот же, что на сайте)
    public function __construct(private ImageService $images)
    {
    }

    // GET /api/cities — список всех городов
    public function index()
    {
        $cities = City::with('user')->withCount('comments')->orderBy('name')->get();

        return CityResource::collection($cities);
    }

    // GET /api/cities/{id} — один город
    public function show(City $city)
    {
        $city->load('user')->loadCount('comments');

        return new CityResource($city);
    }

    // POST /api/cities — добавить город (владельцем станет пользователь токена)
    public function store(ApiCityRequest $request)
    {
        $data = $request->validated();
        $data['image'] = $request->hasFile('image') ? $this->images->store($request->file('image')) : null;

        // user_id запишет событие creating в модели City
        $city = City::create($data);

        return (new CityResource($city->load('user')))
            ->response()
            ->setStatusCode(201); // 201 Created
    }

    // PUT /api/cities/{id} — изменить город (владелец или администратор)
    public function update(ApiCityRequest $request, City $city)
    {
        Gate::authorize('modify-object', $city); // иначе 403

        $data = $request->validated();
        if ($request->hasFile('image')) {
            $this->images->delete($city->image);
            $data['image'] = $this->images->store($request->file('image'));
        }

        $city->update($data);

        return new CityResource($city->load('user'));
    }
}
