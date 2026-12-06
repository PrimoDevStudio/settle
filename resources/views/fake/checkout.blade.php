@extends('settle::fake.layout')

@section('title', 'Checkout')

@section('body')
    <h1>{{ $description }}</h1>
    <p class="muted">{{ $email }}</p>
    <p class="amount">{{ $amount }}</p>

    @if ($done)
        <p class="muted">This checkout has already been completed.</p>
    @else
        <div class="card">Test card <b>4084 0840 8408 4081</b>, expires 12/30</div>
        <form method="POST" action="{{ route('settle.fake.pay', $reference) }}">
            @csrf
            <button class="pay" type="submit" name="outcome" value="success">Pay {{ $amount }}</button>
            <button class="decline" type="submit" name="outcome" value="decline">Use a card that gets declined</button>
        </form>
    @endif
@endsection
