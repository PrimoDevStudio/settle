@extends('layouts.app', ['title' => 'Log in'])

@section('content')
    <h1 class="page-title">Log in</h1>
    <p class="lead">Pick a demo account. The data resets every day.</p>

    <div class="people">
        @foreach ($users as $user)
            <div class="person">
                <div>
                    <p><strong>{{ $user->name }}</strong></p>
                    <small>{{ $user->subscribed() ? 'On the '.(collect(config('settle.plans'))[$user->subscription()->plan_code]['name'] ?? '').' plan' : 'No plan yet' }}</small>
                </div>
                <form method="POST" action="{{ route('login.as', $user) }}">
                    @csrf
                    <button type="submit">Continue</button>
                </form>
            </div>
        @endforeach
    </div>
@endsection
