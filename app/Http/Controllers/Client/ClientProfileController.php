<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClientProfileController extends Controller
{
    /**
     * Afficher le profil du client connecté
     */
    public function show()
    {
        $user = Auth::user();
        abort_unless($user->isClient(), 403);
        $this->authorize('view', $user);

        return view('client.profile.show', compact('user'));
    }

    /**
     * Afficher le formulaire d’édition du profil
     */
    public function edit()
    {
        $user = Auth::user();
        abort_unless($user->isClient(), 403);
        $this->authorize('update', $user);

        return view('client.profile.edit', compact('user'));
    }

    /**
     * Mettre à jour les informations du profil
     */
    public function update(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->isClient(), 403);
        $this->authorize('update', $user);

        $validated = $request->validate([
            'firstname' => ['required', 'string', 'max:100'],
            'lastname' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'imgProfil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('imgProfil')) {
            $validated['imgProfil'] = $request->file('imgProfil')->store('profiles', 'public');
        } else {
            unset($validated['imgProfil']);
        }

        if (isset($validated['address_line']) || isset($validated['city']) || isset($validated['postal_code'])) {
            $user->client()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'address_line' => $validated['address_line'] ?? null,
                    'city' => $validated['city'] ?? null,
                    'postal_code' => $validated['postal_code'] ?? null,
                ]
            );

            unset($validated['address_line'], $validated['city'], $validated['postal_code']);
        }

        $user->update($validated);

        return redirect()
            ->route('client.profile.show')
            ->with('success', 'Profil mis à jour avec succès.');
    }
}
