<?php

namespace App\Http\Requests;

// Проверка города для API: те же правила, что и для формы на сайте (CityRequest),
// но фото необязательно, а при PUT можно прислать только те поля, которые меняются
class ApiCityRequest extends CityRequest
{
    // Чистим только присланные поля (чтобы не превратить отсутствующие в пустые строки)
    protected function prepareForValidation(): void
    {
        foreach (['name', 'name_pt', 'district'] as $field) {
            if ($this->has($field)) {
                $this->merge([$field => trim((string) $this->input($field))]);
            }
        }
        foreach (['city_population', 'municipality_population'] as $field) {
            if ($this->filled($field)) {
                $this->merge([$field => preg_replace('/\s/u', '', (string) $this->input($field))]);
            }
        }
    }

    // Правила
    public function rules(): array
    {
        $rules = parent::rules();

        // фото в API необязательно (можно прислать файлом в form-data)
        $rules['image'][0] = 'nullable';

        // PUT: каждое правило срабатывает, только если поле прислали
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            foreach ($rules as $field => $fieldRules) {
                array_unshift($rules[$field], 'sometimes');
            }
        }

        return $rules;
    }
}
