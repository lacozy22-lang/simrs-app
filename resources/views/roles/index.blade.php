@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('breadcrumb')
    <li class="breadcrumb-item active">Roles &amp; Permissions</li>
@endsection

@section('content')

<x-page-header
    title="Roles &amp; Permissions"
    subtitle="Manage what each role can do in the system. Admin role permissions are fixed."
/>

{{-- Permission Matrix --}}
<div class="table-card permission-matrix">
    <div class="table-card-header">
        <h6><i class="bi bi-grid-3x3-gap-fill me-2 text-primary"></i>Permission Matrix</h6>
        <span class="text-muted" style="font-size:12px">
            <i class="bi bi-info-circle me-1"></i>
            Changes are saved immediately per role. Admin role is read-only.
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="min-width:220px">Permission</th>
                    @foreach($roles as $role)
                    <th class="text-center">
                        <span class="d-block fw-bold" style="font-size:12px">{{ $role->label }}</span>
                        <span class="badge bg-secondary-subtle text-secondary mt-1" style="font-size:10px">
                            {{ $role->permissions->count() }} perms
                        </span>
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($permissionGroups as $group => $permissions)
                {{-- Group header row --}}
                <tr class="table-light">
                    <td colspan="{{ $roles->count() + 1 }}">
                        <span class="fw-bold text-primary" style="font-size:11.5px;text-transform:uppercase;letter-spacing:.05em">
                            <i class="bi bi-folder2-open me-1"></i>{{ $group }}
                        </span>
                    </td>
                </tr>
                @foreach($permissions as $permission)
                <tr>
                    <td>
                        <span class="font-monospace" style="font-size:12.5px">{{ $permission->name }}</span>
                    </td>
                    @foreach($roles as $role)
                    <td class="text-center">
                        @php $hasPermission = $role->permissions->contains('id', $permission->id); @endphp

                        @if($role->name === 'admin')
                            {{-- Admin always has everything — not editable --}}
                            <i class="bi bi-check-circle-fill text-success" style="font-size:16px"
                               data-bs-toggle="tooltip" title="Always granted to Admin"></i>
                        @else
                            <form action="{{ route('roles.permissions.sync', $role) }}"
                                  method="POST"
                                  id="form-{{ $role->id }}-{{ $permission->id }}"
                                  class="d-inline">
                                @csrf
                                {{-- We POST the full permission set for this role on each change --}}
                                {{-- Hidden inputs for all currently-checked permissions except this one --}}
                                @foreach($role->permissions->where('id', '!=', $permission->id) as $existingPerm)
                                    <input type="hidden" name="permissions[]" value="{{ $existingPerm->id }}">
                                @endforeach
                                {{-- This permission's checkbox --}}
                                <input type="checkbox"
                                       class="form-check-input permission-toggle"
                                       style="width:18px;height:18px;cursor:pointer"
                                       data-form="form-{{ $role->id }}-{{ $permission->id }}"
                                       name="permissions[]"
                                       value="{{ $permission->id }}"
                                       @checked($hasPermission)>
                            </form>
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Role summary cards --}}
<div class="row g-3 mt-2">
    @foreach($roles as $role)
    <div class="col-md-4 col-lg">
        <div class="card border-0 shadow-sm p-3 text-center" style="border-radius:10px">
            <div class="fw-bold mb-1">{{ $role->label }}</div>
            <div class="display-6 fw-bold text-primary">{{ $role->permissions->count() }}</div>
            <small class="text-muted">permissions</small>
        </div>
    </div>
    @endforeach
</div>

@endsection

@push('scripts')
<script>
/**
 * Submit the permission form immediately when a checkbox is toggled.
 * WHY auto-submit instead of a Save button:
 * The matrix has 25+ checkboxes per role. A Save button would require
 * the admin to remember to click it — auto-submit gives instant feedback
 * and reduces errors from forgotten saves.
 */
document.querySelectorAll('.permission-toggle').forEach(function (checkbox) {
    checkbox.addEventListener('change', function () {
        const form = document.getElementById(this.dataset.form);
        if (form) {
            // Visual feedback
            this.disabled = true;
            form.submit();
        }
    });
});
</script>
@endpush
