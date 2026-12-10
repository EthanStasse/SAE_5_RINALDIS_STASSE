<?php

namespace App\Http\Requests\Api\V1\Securite;

use App\Models\JournalConnexion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Filtres de GET /journal-connexions : evenement, compte_id, ip, du et au,
 * par_page (1 à 200, par défaut 50 comme sur le site).
 */
class FiltrerJournalConnexionsRequest extends FormRequest
{
    public const PAR_PAGE_DEFAUT = 50;

    public const PAR_PAGE_MAX = 200;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('viewAny', JournalConnexion::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'evenement' => ['nullable', Rule::in([
                JournalConnexion::REUSSIE,
                JournalConnexion::ECHOUEE,
                JournalConnexion::BLOCAGE,
            ])],
            'compte_id' => ['nullable', 'integer', 'min:1'],
            'ip' => ['nullable', 'ip'],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
            'par_page' => ['nullable', 'integer', 'min:1', 'max:'.self::PAR_PAGE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'evenement.in' => "L'événement doit être « connexion_reussie », « connexion_echouee » ou « compte_bloque ».",
            'ip.ip' => "L'adresse IP est invalide.",
            'du.date' => 'La date de début est invalide.',
            'au.date' => 'La date de fin est invalide.',
            'au.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
            'par_page.max' => 'Au plus '.self::PAR_PAGE_MAX.' lignes par page.',
        ];
    }

    /** Début de la période, en UTC comme en base (sinon le décalage « +02:00 » serait perdu). */
    public function debut(): ?Carbon
    {
        $du = $this->validated('du');

        return $du === null ? null : Carbon::parse($du)->utc();
    }

    /** Fin de la période, en UTC : « au=2026-12-01 » couvre toute la journée. */
    public function fin(): ?Carbon
    {
        $au = $this->validated('au');

        if ($au === null) {
            return null;
        }

        $date = Carbon::parse($au)->utc();

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $au) === 1 ? $date->endOfDay() : $date;
    }
}
