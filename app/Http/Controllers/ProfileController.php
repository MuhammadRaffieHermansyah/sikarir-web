<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\OptimizesImages;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdateMitraProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use OptimizesImages;

    /**
     * Display the user's profile form.
     *
     * Untuk mitra, form data perusahaan lengkap hanya dibuka bila akun sudah
     * diverifikasi; sebelum itu bagian tersebut ditampilkan terkunci.
     */
    public function edit(Request $request): View
    {
        $user = $request->user()->load('mitra');
        $mitra = $user->role === 'mitra' ? $user->mitra : null;

        return view('profile.edit', [
            'user' => $user,
            'mitra' => $mitra,
            'isMitraVerified' => (bool) $mitra?->is_verified,
            'kolomKosong' => $mitra?->kolomProfilKosong() ?? [],
            'jenisMitraOptions' => UpdateMitraProfileRequest::JENIS_MITRA,
        ]);
    }

    /**
     * Simpan data perusahaan lengkap milik mitra yang sudah diverifikasi.
     */
    public function updateMitra(UpdateMitraProfileRequest $request): RedirectResponse
    {
        $mitra = $request->user()->mitra;
        $validated = $request->safe()->except('logo_perusahaan');

        if ($request->hasFile('logo_perusahaan')) {
            if ($mitra->logo_perusahaan) {
                $this->deleteImage($mitra->logo_perusahaan);
            }

            $validated['logo_perusahaan'] = $this->storeImage($request->file('logo_perusahaan'), 'logos/mitras', 512, 512);
        } elseif ($request->boolean('hapus_logo') && $mitra->logo_perusahaan) {
            $this->deleteImage($mitra->logo_perusahaan);
            $validated['logo_perusahaan'] = null;
        }

        $mitra->update($validated);

        return Redirect::route('profile.edit')->with('status', 'mitra-profile-updated');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $nama = $validated['name'];
        unset($validated['name']);

        $user = $request->user();
        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
        $user->ensureRoleProfile($nama);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->role === 'mitra' && $user->mitra) {
            $user->mitra->lowongan()
                ->where('status', '!=', 'ditutup')
                ->update(['status' => 'ditutup']);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
