@extends('layouts.app')

@section('title', 'Invitation Accepted - Legislative Management System')

@section('content')
<div class="container-fluid px-4 py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-check-circle text-success" style="font-size: 64px;"></i>
                    </div>
                    <h3 class="mb-3">Invitation accepted</h3>
                    <p class="text-muted mb-4">
                        Your registration has been approved and you are eligible to attend the hearing.
                    </p>
                    <a href="{{ route('hearings.index') }}" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Back to Hearings
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
