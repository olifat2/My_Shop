<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $rules = [
            'categorie' => ['required', Rule::in(['meche_extension', 'produit_capillaire'])],
            'sku' => ['nullable', 'string', 'max:100', 'unique:products,sku'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'poids' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'prix_achat' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'prix_unitaire' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stock_minimum' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'quantite' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'actif' => ['nullable', 'boolean'],
        ];

        if ($this->input('categorie') === 'meche_extension') {
            $rules += [
                'nature' => ['required', 'string', 'max:100'],
                'marque' => ['required', 'string', 'max:100'],
                'style' => ['required', 'string', 'max:100'],
                'height' => ['required', 'numeric', 'min:0', 'max:999999.99'],
                'pcs' => ['required', 'string', 'max:100'],
                'technique_pose_id' => ['required', 'integer', 'exists:technique_poses,id'],
            ];
        }

        if ($this->input('categorie') === 'produit_capillaire') {
            $rules += [
                'nom' => ['required', 'string', 'max:150'],
                'volume' => ['required', 'numeric', 'min:0', 'max:999999.99'],
                'effet_id' => ['required', 'integer', 'exists:effets,id'],
                'nature_action_id' => ['required', 'integer', 'exists:nature_actions,id'],
            ];
        }

        return $rules;
    }
}
