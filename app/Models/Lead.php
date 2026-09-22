<?php

namespace App\Models;

use App\Enums\StatutCrm;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une demande reçue par un site. Elle n'est jamais supprimée : seul le
 * résultat de son envoi au CRM est consigné après coup.
 *
 * `recu_le` est posé par la base, à la milliseconde.
 */
#[Table(timestamps: false, dateFormat: 'Y-m-d H:i:s.v')]
#[Fillable([
    'provenance', 'origine', 'nom', 'telephone', 'email', 'societe', 'siren',
    'activite', 'code_postal', 'donnees', 'statut_crm', 'motif_crm', 'traite_le',
])]
class Lead extends Model
{
    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recu_le' => 'datetime',
            'donnees' => 'array',
            'statut_crm' => StatutCrm::class,
            'traite_le' => 'datetime',
        ];
    }
}
