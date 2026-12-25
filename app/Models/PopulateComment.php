<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Commentaire d'une ligne du suivi des données V2 : ouvert, ou réglé. Sans auteur : repris de la feuille Google. */
class PopulateComment extends Model
{
    protected $fillable = ['populate_item_id', 'user_id', 'content', 'is_settled'];

    protected $casts = ['is_settled' => 'boolean'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(PopulateItem::class, 'populate_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Chacun ne modifie que les siens, administrateurs compris ; ceux repris de la feuille n'ont pas d'auteur */
    public function isEditableBy(User $user): bool
    {
        return $this->user_id !== null && $this->user_id === $user->id;
    }

    /** Le texte a été modifié après coup (régler un commentaire ne change pas sa date) */
    public function wasEdited(): bool
    {
        return $this->user_id !== null && $this->updated_at?->gt($this->created_at) === true;
    }

    /** Auteur à afficher : "inconnu" si le compte n'existe pas dans cette base (copie de la production) */
    public function authorName(): string
    {
        return $this->user_id === null ? 'Reprise de la feuille' : ($this->user?->name ?? 'inconnu');
    }
}
