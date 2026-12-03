@extends('emails.layout')
@section('title', 'Congé refusé')
@section('content')
<p>Bonjour <strong>{{ $conge->employe->full_name }}</strong>,</p>
<p>Votre demande de congé a été <strong style="color:#991b1b">refusée</strong>.</p>
<div class="detail">
    <div class="detail-row"><span class="detail-label">Type</span><span class="detail-value">{{ ucfirst($conge->type) }}</span></div>
    <div class="detail-row"><span class="detail-label">Du</span><span class="detail-value">{{ $conge->date_debut->format('d/m/Y') }}</span></div>
    <div class="detail-row"><span class="detail-label">Au</span><span class="detail-value">{{ $conge->date_fin->format('d/m/Y') }}</span></div>
</div>
@if($conge->motif)
<p><strong>Motif du refus :</strong> {{ $conge->motif }}</p>
@endif
<a href="{{ url('/conges') }}" class="btn">Voir mes congés</a>
@endsection
