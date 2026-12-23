@extends('layouts.app')

@section('title', ' | Forgot Password')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-4">
                <h4 class="card-title fw-bold mb-0">Forgot your password?</h4>
            </div>
            <div class="card-body">
                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('password.email') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Email address</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email') }}" required autofocus>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Send reset link</button>
                    </div>

                    <div class="alert alert-info mt-3 small">
                        In development, reset links are written to the log file (log mail driver). Check
                        <code>storage/logs/laravel.log</code>.
                    </div>
                </form>

                <div class="text-center mt-3">
                    <a href="{{ route('login') }}">&larr; Back to sign in</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
