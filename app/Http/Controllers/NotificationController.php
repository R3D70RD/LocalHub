<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function lire(Notification $notification, Request $request): RedirectResponse
    {
        $this->authorize('view', $notification);

        $notification->marquerCommeLue();

        return back();
    }

    public function ouvrir(Notification $notification, Request $request): RedirectResponse
    {
        $this->authorize('view', $notification);

        $notification->marquerCommeLue();

        $lien = $notification->data['lien'] ?? null;

        if (is_string($lien) && $lien !== '' && $this->lienInterne($lien)) {
            return redirect()->to($lien);
        }

        return redirect()->route('notifications.index');
    }

    public function toutLire(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['lu_at' => now()]);

        return back()->with('status', __('interface.notifications_read'));
    }

    /**
     * N'autorise que les destinations internes : jamais de redirection ouverte.
     */
    private function lienInterne(string $lien): bool
    {
        if (Str::startsWith($lien, '/') && ! Str::startsWith($lien, '//')) {
            return true;
        }

        return Str::startsWith($lien, url('/'));
    }
}
