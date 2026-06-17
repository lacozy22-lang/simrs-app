{{--
  Delete confirmation modal.
  Props: id (unique modal id), action (form action URL), itemName (string)
--}}
@props(['id', 'action', 'itemName' => 'this item'])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-3"><i class="bi bi-trash3-fill fs-1"></i></div>
                <h6 class="fw-bold mb-1">Confirm Delete</h6>
                <p class="text-muted small mb-3">Are you sure you want to delete <strong>{{ $itemName }}</strong>? This action cannot be undone.</p>
                <form action="{{ $action }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary flex-grow-1" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger flex-grow-1">Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
