@extends('layouts.app')

@section('title', 'Invitation Error - Legislative Management System')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="card-title mb-0">Invitation Error</h4>
                </div>
                <div class="card-body">
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="alert alert-danger">
                        <h5 class="alert-heading">{{ $message ?? 'An error occurred with the invitation.' }}</h5>
                        <p class="mb-0">
                            This invitation link may be expired, already used, or invalid.
                        </p>
                        <hr class="my-4">
                        <p class="mb-0">
                            Please contact the legislative office if you believe this is an error.
                        </p>
                    </div>

                    <div class="text-center mt-4">
                        <a href="{{ route('hearings.index') }}" class="btn btn-outline-primary">
                            <i class="fas fa-home me-1"></i> Return to Hearings
                        </a>
                        <a href="{{ route('welcome') }}" class="btn btn-outline-secondary ms-2">
                            <i class="fas fa-arrow-left me-1"></i> Go to Welcome Page
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection