<?php

namespace App\Http\Controllers;

use App\Models\Ville;
use App\Services\InscriptionService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InscriptionController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'villes' => Ville::query()
                ->with(['quartiers' => fn ($query) => $query->where('actif', true)->orderBy('nom_fr')])
                ->where('actif', true)
                ->orderBy('nom_fr')
                ->get(),
        ]);
    }

    public function store(Request $request, InscriptionService $inscriptions): RedirectResponse
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'courriel' => ['required', 'email', 'max:191', 'unique:utilisateur,courriel'],
            'id_ville' => ['required', 'integer', 'exists:ville,id_ville'],
            'id_quartier' => ['nullable', 'integer', 'exists:quartier,id_quartier'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'mot_de_passe' => ['required', 'confirmed', Password::min(8)],
        ]);

        $token = $request->validate([
            'g-recaptcha-response' => ['required', 'string'],
        ])['g-recaptcha-response'];

        try {
            $verification = Http::asForm()->timeout(5)->post(
                'https://www.google.com/recaptcha/api/siteverify',
                [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $token,
                ]
            );
        } catch (ConnectionException $e) {
            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'Vérification indisponible. Réessayez.',
            ]);
        }

        if (! $verification->successful() || $verification->json('success') !== true) {
            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'Veuillez refaire la vérification.',
            ]);
        }

        $user = $inscriptions->creer($data, app()->getLocale());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('publications.index');
    }
}
