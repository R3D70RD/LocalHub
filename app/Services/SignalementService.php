<?php

namespace App\Services;

use App\Exceptions\ActionNonAutoriseeException;
use App\Models\ModerationAction;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SignalementService
{
    /**
     * Statut appliqué à la cible lorsqu'un administrateur choisit « masquer ».
     */
    private const STATUT_MASQUE = [
        'publication' => 'inactif',
        'outil' => 'inactif',
        'annonce' => 'inactif',
        'demande_aide' => 'fermee',
        'evenement' => 'annule',
        'rencontre' => 'annulee',
    ];

    public function __construct(private readonly NotificationService $notifications) {}

    public function signaler(User $auteur, string $type, int $idCible, string $motif, ?string $description): Signalement
    {
        $signalement = Signalement::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'cible_type' => $type,
            'cible_id' => $idCible,
            'motif' => $motif,
            'description' => $description,
            'statut' => 'en_attente',
        ]);

        foreach ($this->administrateurs() as $administrateur) {
            $this->notifications->envoyer($administrateur, 'signalement.nouveau', [
                'id_signalement' => $signalement->id_signalement,
                'cible_type' => $type,
                'motif' => $motif,
                'lien' => route('moderation.index'),
            ]);
        }

        return $signalement;
    }

    public function file(int $parPage = 20): LengthAwarePaginator
    {
        return Signalement::query()
            ->with(['utilisateur', 'moderateur'])
            ->where('statut', 'en_attente')
            ->orderBy('created_at')
            ->paginate($parPage);
    }

    public function traiter(Signalement $signalement, User $gestionnaire, string $action, ?string $note): ModerationAction
    {
        if ($gestionnaire->role !== User::ROLE_MANAGER) {
            throw new ActionNonAutoriseeException('Seul un administrateur peut traiter un signalement.');
        }

        if ($signalement->statut !== 'en_attente') {
            throw ValidationException::withMessages([
                'signalement' => __('interface.report_already_handled'),
            ]);
        }

        return DB::transaction(function () use ($signalement, $gestionnaire, $action, $note) {
            $enregistrement = ModerationAction::create([
                'id_signalement' => $signalement->id_signalement,
                'id_moderateur' => $gestionnaire->id_utilisateur,
                'action' => $action,
                'note' => $note,
            ]);

            $signalement->update([
                'statut' => $action === 'rejeter' ? 'rejete' : 'traite',
                'id_moderateur' => $gestionnaire->id_utilisateur,
            ]);

            if ($action === 'masquer') {
                $this->masquerCible($signalement);
            } elseif ($action === 'supprimer') {
                $signalement->cible()?->delete();
            }

            return $enregistrement;
        });
    }

    private function masquerCible(Signalement $signalement): void
    {
        $cible = $signalement->cible();

        if ($cible === null) {
            return;
        }

        $statut = self::STATUT_MASQUE[$signalement->cible_type] ?? null;

        if ($statut !== null) {
            $cible->update(['statut' => $statut]);
        }
    }

    /**
     * @return Collection<int, User>
     */
    private function administrateurs()
    {
        return User::query()
            ->where('role', User::ROLE_MANAGER)
            ->get();
    }
}
