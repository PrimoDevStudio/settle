@extends('layouts.app')

@section('content')
    <h1>Plan the work, not the spreadsheet.</h1>
    <p class="lead">Plotline is a pretend product used to show Settle, a Laravel package for Paystack subscriptions. Pick a plan to walk through checkout, renewals and cancellation.</p>

    <x-settle::pricing />

    <p class="note">Prices in rand, billed monthly. Nothing here charges a real card.</p>
@endsection
