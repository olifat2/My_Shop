<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AdminProfileController extends Controller
{
    public function show()
    {
        $admin = Auth::user();
        abort_unless($admin->isAdmin(), 403);

        return view('admin.profile.show', compact('admin'));
    }

    public function edit()
    {
        $admin = Auth::user();
        abort_unless($admin->isAdmin(), 403);

        return view('admin.profile.edit', compact('admin'));
    }

    public function update(Request $request)
    {
        $admin = Auth::user();
        abort_unless($admin->isAdmin(), 403);

        $validated = $request->validate([
            'firstname' => ['required', 'string', 'max:100'],
            'lastname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($admin->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'imgProfil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('imgProfil')) {
            $validated['imgProfil'] = $request->file('imgProfil')->store('profiles', 'public');
        } else {
            unset($validated['imgProfil']);
        }

        $admin->update($validated);

        return redirect()->route('admin.profile.show')
            ->with('success', 'Profil administrateur mis à jour avec succès.');
    }
}
