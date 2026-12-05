<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            if (empty($googleUser->email)) {
                return redirect()->to(\App\Support\LocalizedUrl::to('/login'))
                    ->withErrors('No email returned from Google account.');
            }

            $user = User::where('provider_id', $googleUser->id)
                ->orWhere('email', $googleUser->email)
                ->first();

            if (! $user) {
                $user = User::create([
                    'name' => $googleUser->name,
                    'email' => $googleUser->email,
                    'provider_id' => $googleUser->id,
                    'provider' => 'google',
                    'avatar' => $googleUser->avatar,
                    'password' => bcrypt(Str::random(24)),
                    'role_name' => 'User',
                    'status' => 'Active',
                    'join_date' => now(),
                ]);
            } else {
                if (! $user->provider_id) {
                    $user->update([
                        'provider_id' => $googleUser->id,
                        'provider' => 'google',
                    ]);
                }
            }

            $user->update([
                'last_login' => now(),
            ]);

            Auth::login($user);

            return redirect()->to(\App\Support\LocalizedUrl::to('/'));
        } catch (\Exception $e) {
            \Log::error('Google OAuth Error', [
                'message' => $e->getMessage(),
            ]);

            return redirect()->to(\App\Support\LocalizedUrl::to('/login'))
                ->withErrors('Authentication failed. Please try again.');
        }
    }
}
