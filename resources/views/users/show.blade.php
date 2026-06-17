@extends('layouts.app')

@section('title', 'User Detail')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">{{ $user->name }}</li>
@endsection

@section('content')

<x-page-header :title="$user->name" subtitle="User account details and permissions">
    <x-slot:actions>
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
        @can('update', $user)
        <a href="{{ route('users.edit', $user) }}" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-4">

    {{-- Profile card --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm text-center p-4" style="border-radius:12px">
            <div class="avatar-circle mx-auto mb-3" style="width:64px;height:64px;font-size:24px">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
            <p class="text-muted mb-2" style="font-size:13px">{{ $user->email }}</p>
            <div class="mb-3">
                <x-badge-status :status="$user->status" />
            </div>
            <div class="d-flex flex-wrap gap-1 justify-content-center">
                @foreach($user->roles as $role)
                    <span class="badge bg-primary-subtle text-primary">{{ $role->label }}</span>
                @endforeach
            </div>
            @if($user->doctor)
            <hr>
            <div class="text-start">
                <small class="text-muted d-block mb-1">
                    <i class="bi bi-person-badge me-1"></i>Employee No: <strong>{{ $user->doctor->employee_number }}</strong>
                </small>
                <small class="text-muted d-block mb-1">
                    <i class="bi bi-building me-1"></i>Polyclinic: <strong>{{ $user->doctor->polyclinic->name ?? '—' }}</strong>
                </small>
                <small class="text-muted d-block">
                    <i class="bi bi-award me-1"></i>Specialization: <strong>{{ $user->doctor->specialization->name ?? '—' }}</strong>
                </small>
            </div>
            @endif
        </div>
    </div>

    {{-- Permissions matrix --}}
    <div class="col-lg-8">
        <div class="table-card">
            <div class="table-card-header">
                <h6><i class="bi bi-key-fill me-2 text-warning"></i>Effective Permissions</h6>
            </div>
            @php
                $permsByGroup = $user->roles
                    ->flatMap(fn($r) => $r->permissions)
                    ->unique('id')
                    ->groupBy('group');
            @endphp
            @forelse($permsByGroup as $group => $perms)
            <div class="p-3 border-bottom">
                <p class="fw-semibold mb-2" style="font-size:12px;color:#6366f1;text-transform:uppercase;letter-spacing:.05em">
                    {{ $group }}
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($perms as $perm)
                        <span class="badge bg-success-subtle text-success" style="font-family:monospace;font-size:11px">
                            <i class="bi bi-check2 me-1"></i>{{ $perm->name }}
                        </span>
                    @endforeach
                </div>
            </div>
            @empty
            <div class="empty-state py-4">
                <i class="bi bi-key"></i>
                <p class="mb-0">No permissions assigned</p>
            </div>
            @endforelse
        </div>

        <div class="mt-3 text-muted" style="font-size:12px">
            <i class="bi bi-info-circle me-1"></i>
            Member since {{ $user->created_at->format('d F Y') }} &middot;
            Last updated {{ $user->updated_at->diffForHumans() }}
        </div>
    </div>

</div>
@endsection
