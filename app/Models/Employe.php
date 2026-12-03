<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employe extends Model
{
    /** @use HasFactory<\Database\Factories\EmployeFactory> */
    use HasFactory;

    protected $appends = ['full_name', 'avatar_url'];

    protected $fillable = [
        'user_id', 'matricule', 'nom', 'prenom', 'email', 'telephone',
        'date_naissance', 'lieu_naissance', 'sexe', 'nationalite',
        'adresse', 'ville', 'pays', 'date_embauche', 'statut', 'poste',
        'departement_id', 'salaire_base', 'type_contrat', 'competences',
        'certifications', 'langues', 'score_performance', 'score_turnover',
        'derniere_evaluation', 'manager_id',
    ];

    protected function casts(): array
    {
        return [
            'competences' => 'array',
            'certifications' => 'array',
            'langues' => 'array',
            'date_naissance' => 'date',
            'date_embauche' => 'date',
            'derniere_evaluation' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class);
    }

    public function contrats(): HasMany
    {
        return $this->hasMany(Contrat::class);
    }

    public function conges(): HasMany
    {
        return $this->hasMany(Conge::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(PredictionIA::class);
    }

    public function bulletins(): HasMany
    {
        return $this->hasMany(BulletinPaie::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->withPivot('niveau', 'certifie')->withTimestamps();
    }

    public function reconnaissances(): HasMany
    {
        return $this->hasMany(Reconnaissance::class, 'destinataire_id');
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class, 'destinataire_id');
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->prenom} {$this->nom}";
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn() => $this->user?->avatar_url);
    }
}
