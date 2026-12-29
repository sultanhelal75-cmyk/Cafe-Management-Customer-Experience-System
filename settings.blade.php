@extends('layouts.app')
@section('title','Brand settings')
@section('content')
<h1>Brand & QR menu</h1><x-form-errors /><div class="card auth-card p-4"><form method="POST" action="{{ route('admin.menu.settings.update') }}">@csrf @method('PATCH')<x-form-input name="name" label="Cafe name" :value="$menu->name" maxlength="100" required /><x-form-input name="tagline" label="Tagline" :value="$menu->tagline" maxlength="150" required /><button class="btn btn-primary">Save branding</button><a class="btn btn-outline-primary" href="{{ route('menu.qr') }}">View / download QR</a></form></div>
@endsection
