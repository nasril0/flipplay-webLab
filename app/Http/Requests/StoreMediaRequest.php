<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', Rule::unique('media', 'title')],
            'type' => ['required', Rule::in(['anime', 'manga', 'drama', 'light_novel'])],
            'genre' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:1900', 'max:2100'],
            'rating' => ['required', 'numeric', 'min:0', 'max:10'],

            'episodes' => ['nullable', 'integer', 'min:1'],
            'studio' => ['nullable', 'string', 'max:100'],
            'chapters' => ['nullable', 'integer', 'min:1'],
            'volumes' => ['nullable', 'integer', 'min:1'],
            'author' => ['nullable', 'string', 'max:100'],
            'network' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['ongoing', 'completed', 'hiatus'])],

            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media sudah ada di katalog FlipPlay.',
            'type.required' => 'Jenis media wajib diisi.',
            'type.in' => 'Jenis media harus anime, manga, drama, atau light_novel.',
            'genre.required' => 'Genre wajib diisi.',
            'year.required' => 'Tahun rilis wajib diisi.',
            'year.integer' => 'Tahun rilis harus berupa angka.',
            'rating.required' => 'Rating wajib diisi.',
            'rating.numeric' => 'Rating harus berupa angka.',
            'rating.min' => 'Rating minimal 0.',
            'rating.max' => 'Rating maksimal 10.',
            'thumbnail.image' => 'Thumbnail harus berupa gambar.',
            'thumbnail.mimes' => 'Thumbnail harus berformat jpg, jpeg, png, atau webp.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 2 MB.',
        ];
    }
}
