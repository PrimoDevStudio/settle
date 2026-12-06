@extends('settle::fake.layout')

@section('title', 'Update card')

@section('body')
    <h1>Update your card</h1>
    <p class="muted">Paystack normally hosts this page. In test mode the new card is a test Mastercard ending in 5559.</p>
    <form method="POST" action="{{ route('settle.fake.replace', $code) }}" style="margin-top: 1.5rem">
        @csrf
        <button class="pay" type="submit">Save new card</button>
    </form>
@endsection
