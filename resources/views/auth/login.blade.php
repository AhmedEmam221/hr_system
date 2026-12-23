@extends('layouts.app')

@section('title', ' | Login')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-4">
                <h4 class="card-title fw-bold mb-0">Sign in</h4>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('login.attempt') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Email address</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email') }}" required autofocus>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                               required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" name="remember" id="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary">Sign in</button>
                    </div>

                    <div class="text-center small">
                        <a href="{{ route('password.request') }}">Forgot your password?</a>
                    </div>

                    @if (\App\Models\User::count() === 0)
                        <hr class="my-3">
                        <div class="alert alert-warning small">
                            No accounts exist yet. Create the first administrator with:<br>
                            <code class="d-block small mt-1">php artisan hr:bootstrap --name=... --email=... --password=...</code>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
