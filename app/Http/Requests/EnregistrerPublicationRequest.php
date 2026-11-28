<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EnregistrerPublicationRequest extends FormRequest
{
    /**
     * Nombre maximal d'images acceptées par publication, tous champs confondus
     * (`image` historique et `images` multiple).
     */
    private const IMAGES_MAX = 6;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'prix' => ['nullable', 'numeric', 'min:0'],
            'date_heure' => ['nullable', 'date'],
            'id_categorie' => ['nullable', 'integer', 'exists:categorie,id_categorie'],
            'portee' => ['nullable', Rule::in(['quartier', 'ville', 'pays'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'images' => ['nullable', 'array', 'max:'.self::IMAGES_MAX],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'statut' => ['nullable', Rule::in(['active', 'inactif'])],
        ];
    }

    /**
     * `image` et `images` sont deux champs distincts : la règle `max` de
     * `images` ne voit pas le fichier unique. On vérifie donc le total après
     * validation pour empêcher un contournement de la limite.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $images = $this->file('images');
            $images = is_array($images) ? $images : ($images !== null ? [$images] : []);

            $total = count($images) + ($this->file('image') !== null ? 1 : 0);

            if ($total > self::IMAGES_MAX) {
                $validator->errors()->add(
                    'images',
                    __('interface.images_max', ['max' => self::IMAGES_MAX]),
                );
            }
        });
    }
}
