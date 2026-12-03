@extends('emails.layout')
@section('title', 'Nouvelle demande de congé')
@section('content')
<p>Bonjour <strong>{{ $user->name }}</strong>,</p>
<p><strong>{{ $conge->employe->full_name }}</strong> a soumis une nouvelle demande de congé.</p>
<div class="detail">
    <div class="detail-row"><span class="detail-label">Type</span><span class="detail-value">{{ ucfirst($conge->type) }}</span></div>
    <div class="detail-row"><span class="detail-label">Du</span><span class="detail-value">{{ $conge->date_debut->format('d/m/Y') }}</span></div>
    <div class="detail-row"><span class="detail-label">Au</span><span class="detail-value">{{ $conge->date_fin->format('d/m/Y') }}</span></div>
    <div class="detail-row"><span class="detail-label">Durée</span><span class="detail-value">{{ $conge->duree }} jour(s)</span></div>
</div>
<a href="{{ url('/conges') }}" class="btn">Voir la demande</a>
@endsection
