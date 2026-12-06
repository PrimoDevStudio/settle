@extends('layouts.app', ['title' => 'Boards'])

@section('content')
    <h1 class="page-title">Boards</h1>
    <p class="lead">This page sits behind the <code>settle.subscribed</code> middleware. Without a valid plan you are sent to billing instead.</p>

    <div class="boards">
        <div class="board"><h3>Spring launch</h3><p>14 cards, 3 due this week</p></div>
        <div class="board"><h3>Website refresh</h3><p>9 cards, waiting on copy</p></div>
        <div class="board"><h3>Hiring</h3><p>5 cards, 2 interviews booked</p></div>
    </div>
@endsection
