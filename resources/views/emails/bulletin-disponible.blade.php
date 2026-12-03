@extends('emails.layout')
@section('title', 'Bulletin de paie disponible')
@php $mois = str_pad($bulletin->mois, 2, '0', STR_PAD_LEFT); @endphp
@section('content')
<p>Bonjour <strong>{{ $bulletin->employe->full_name }}</strong>,</p>
<p>Votre bulletin de paie pour <strong>{{ $mois }}/{{ $bulletin->annee }}</strong> est disponible.</p>
<div class="detail">
    <div class="detail-row"><span class="detail-label">Période</span><span class="detail-value">{{ $mois }}/{{ $bulletin->annee }}</span></div>
    <div class="detail-row"><span class="detail-label">Salaire de base</span><span class="detail-value">{{ number_format($bulletin->salaire_base, 0, ',', ' ') }} FCFA</span></div>
    <div class="detail-row"><span class="detail-label">Net à payer</span><span class="detail-value">{{ number_format($bulletin->net_a_payer, 0, ',', ' ') }} FCFA</span></div>
    <div class="detail-row"><span class="detail-label">Statut</span><span class="detail-value">{{ ucfirst($bulletin->statut) }}</span></div>
</div>
<a href="{{ url('/bulletins') }}" class="btn">Voir mon bulletin</a>
@endsection
