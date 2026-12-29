<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [

            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('media', 'title')->ignore($this->route('media')),
            ],
            'type' => ['sometimes', 'required', Rule::in(['anime', 'manga', 'drama', 'light_novel'])],
            'genre' => ['sometimes', 'required', 'string', 'max:100'],
            'year' => ['sometimes', 'required', 'integer', 'min:1900', 'max:2100'],
            'rating' => ['sometimes', 'required', 'numeric', 'min:0', 'max:10'],

            'episodes' => ['nullable', 'integer', 'min:1'],
            'studio' => ['nullable', 'string', 'max:100'],
            'chapters' => ['nullable', 'integer', 'min:1'],
            'volumes' => ['nullable', 'integer', 'min:1'],
            'author' => ['nullable', 'string', 'max:100'],
            'network' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['ongoing', 'completed', 'hiatus'])],

            'thumbnail' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media sudah ada di katalog FlipPlay.',
            'rating.max' => 'Rating maksimal 10.',
            'thumbnail.image' => 'Thumbnail harus berupa gambar.',
            'thumbnail.mimes' => 'Thumbnail harus berformat jpg, jpeg, png, atau webp.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 2 MB.',
        ];
    }
}
