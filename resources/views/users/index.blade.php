@extends('layouts.app')

@section('title', 'Users')

@section('breadcrumb')
    <li class="breadcrumb-item active">Users</li>
@endsection

@section('content')

<x-page-header title="System Users" subtitle="Manage staff accounts and role assignments">
    <x-slot:actions>
        @can('users.create')
        <a href="{{ route('users.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Add User
        </a>
        @endcan
    </x-slot:actions>
</x-page-header>

{{-- Filter Bar --}}
<div class="filter-bar">
    <form method="GET" action="{{ route('users.index') }}" class="d-flex flex-wrap gap-2 w-100 align-items-end">

        <div class="search-input-wrapper flex-grow-1" style="min-width:200px;max-width:320px">
            <i class="bi bi-search"></i>
            <input type="text" name="search" class="form-control form-control-sm"
                   placeholder="Search name or email…" value="{{ request('search') }}">
        </div>

        <select name="role" class="form-select form-select-sm" style="width:160px">
            <option value="">All Roles</option>
            @foreach($roles as $role)
                <option value="{{ $role->name }}" @selected(request('role') === $role->name)>
                    {{ $role->label }}
                </option>
            @endforeach
        </select>

        <select name="status" class="form-select form-select-sm" style="width:140px">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\UserStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-sm btn-primary">
            <i class="bi bi-funnel me-1"></i>Filter
        </button>
        @if(request()->hasAny(['search','role','status']))
        <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-x-lg me-1"></i>Clear
        </a>
        @endif
    </form>
</div>

{{-- Table --}}
<div class="table-card">
    <div class="table-card-header">
        <h6><i class="bi bi-people-fill me-2 text-primary"></i>
            Users
            <span class="badge bg-primary-subtle text-primary ms-1">{{ $users->total() }}</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role(s)</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td class="text-muted">{{ $users->firstItem() + $loop->index }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar-circle">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                            <div>
                                <div class="fw-medium">{{ $user->name }}</div>
                                @if($user->doctor)
                                    <small class="text-muted">{{ $user->doctor->employee_number }}</small>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="text-muted">{{ $user->email }}</td>
                    <td>
                        @forelse($user->roles as $role)
                            <span class="badge bg-secondary-subtle text-secondary me-1">{{ $role->label }}</span>
                        @empty
                            <span class="text-muted fst-italic" style="font-size:12px">No role</span>
                        @endforelse
                    </td>
                    <td><x-badge-status :status="$user->status" /></td>
                    <td class="text-muted" style="font-size:12px">{{ $user->created_at->format('d M Y') }}</td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end">
                            @can('view', $user)
                            <a href="{{ route('users.show', $user) }}"
                               class="btn btn-sm btn-icon btn-outline-secondary"
                               data-bs-toggle="tooltip" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            @endcan
                            @can('update', $user)
                            <a href="{{ route('users.edit', $user) }}"
                               class="btn btn-sm btn-icon btn-outline-primary"
                               data-bs-toggle="tooltip" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            @endcan
                            @can('delete', $user)
                            <button class="btn btn-sm btn-icon btn-outline-danger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteModal{{ $user->id }}"
                                    title="Delete">
                                <i class="bi bi-trash3"></i>
                            </button>
                            <x-confirm-delete
                                :id="'deleteModal' . $user->id"
                                :action="route('users.destroy', $user)"
                                :item-name="$user->name"
                            />
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <i class="bi bi-people"></i>
                            <h6>No users found</h6>
                            <p class="small mb-0">Try adjusting your filters or create a new user.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if($users->hasPages())
    <div class="p-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
        <small class="text-muted">
            Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }} users
        </small>
        {{ $users->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

@endsection
