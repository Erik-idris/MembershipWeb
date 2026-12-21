@extends('layouts.app')

@section('title', 'System Notice — DreamPos Membership')

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center p-4 bg-slate-100">
    <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5 text-center" style="max-width: 480px;">
        <div class="rounded-circle bg-danger-subtle text-danger d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width:64px;height:64px;">
            <i class="fa-solid fa-triangle-exclamation fs-3"></i>
        </div>
        <h4 class="fw-bold mb-2">Something Went Wrong</h4>
        <p class="text-muted small mb-3">
            The request could not be completed, and the issue has been logged automatically for our technical team.
        </p>
        <div class="bg-light border rounded-3 p-2 mb-4 small">
            Error Reference: <strong class="text-danger">{{ $errorCode ?? 'ERR-SYSTEM' }}</strong>
        </div>
        <a href="{{ url('/dashboard') }}" class="btn btn-primary">
            <i class="fa-solid fa-arrow-left me-1"></i> Return to Dashboard
        </a>
    </div>
</div>
@endsection
