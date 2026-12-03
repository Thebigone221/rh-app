@extends('emails.layout')
@section('title', 'Évaluation à effectuer')
@section('content')
<p>Bonjour <strong>{{ $evaluation->evaluateur->name }}</strong>,</p>
<p>Vous avez une évaluation à effectuer pour <strong>{{ $evaluation->employe->full_name }}</strong>.</p>
<div class="detail">
    <div class="detail-row"><span class="detail-label">Employé</span><span class="detail-value">{{ $evaluation->employe->full_name }}</span></div>
    <div class="detail-row"><span class="detail-label">Poste</span><span class="detail-value">{{ $evaluation->employe->poste }}</span></div>
    <div class="detail-row"><span class="detail-label">Date</span><span class="detail-value">{{ $evaluation->date->format('d/m/Y') }}</span></div>
</div>
<a href="{{ url('/employes/' . $evaluation->employe_id) }}" class="btn">Faire l'évaluation</a>
@endsection
