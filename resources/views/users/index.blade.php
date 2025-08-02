@extends('layouts.app')

@section('title', 'Manajemen Akun')

@section('styles')
<style>
.card {
    border: none;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    margin-top: 20px;
}

.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.badge {
    padding: 8px 12px;
    border-radius: 20px;
}

.btn-sm {
    padding: 5px 12px;
    border-radius: 20px;
}

@keyframes fadeOut {
    from { opacity: 1; }
    to { opacity: 0; transform: translateX(-100%); }
}
</style>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-users me-2"></i>Manajemen Akun</h2>
    <div class="text-muted">
        Welcome, {{ Auth::user()->name }} ({{ ucfirst(Auth::user()->role) }})
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Kelola Pengguna</h5>
            <span class="badge bg-primary">{{ $users->count() }} Users</span>
        </div>
    </div>
    <div class="card-body">
        @if($users->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $index => $user)
                    <tr id="user-row-{{ $user->id }}">
                        <td>{{ $index + 1 }}</td>
                        <td>
                            <i class="fas fa-user me-2 text-muted"></i>
                            {{ $user->name }}
                        </td>
                        <td>{{ $user->email }}</td>
                        <td>
                            <span class="badge {{ $user->role === 'admin' ? 'bg-success' : 'bg-secondary' }}" 
                                  id="role-badge-{{ $user->id }}">
                                {{ ucfirst($user->role) }}
                            </span>
                        </td>
                        <td>{{ $user->created_at->format('M d, Y') }}</td>
                        <td>
                            <div class="btn-group" role="group">
                                @if($user->role === 'guest')
                                <button class="btn btn-success btn-sm" 
                                        onclick="changeRole({{ $user->id }}, 'admin')"
                                        id="role-btn-{{ $user->id }}">
                                    <i class="fas fa-arrow-up me-1"></i>Make Admin
                                </button>
                                @else
                                <button class="btn btn-warning btn-sm" 
                                        onclick="changeRole({{ $user->id }}, 'guest')"
                                        id="role-btn-{{ $user->id }}">
                                    <i class="fas fa-arrow-down me-1"></i>Make Guest
                                </button>
                                @endif
                                <button class="btn btn-danger btn-sm" 
                                        onclick="deleteUser({{ $user->id }}, '{{ $user->name }}')">
                                    <i class="fas fa-trash me-1"></i>Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="text-center py-4">
            <i class="fas fa-users fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">No users found</h5>
            <p class="text-muted">There are no other users registered in the system.</p>
        </div>
        @endif
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed top-0 end-0 p-3">
    <div id="toast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <i class="fas fa-info-circle me-2"></i>
            <strong class="me-auto">Notification</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="toast-body">
            <!-- Toast message will be inserted here -->
        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmationModalLabel">Confirm Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modal-body">
                <!-- Confirmation message will be inserted here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirm-action">Confirm</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Setup CSRF token for AJAX requests
const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

// Function to show toast notification
function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    const toastBody = document.getElementById('toast-body');
    const toastHeader = toast.querySelector('.toast-header');
    
    // Set message
    toastBody.textContent = message;
    
    // Set color based on type
    if (type === 'success') {
        toastHeader.className = 'toast-header bg-success text-white';
        toastHeader.querySelector('i').className = 'fas fa-check-circle me-2';
    } else {
        toastHeader.className = 'toast-header bg-danger text-white';
        toastHeader.querySelector('i').className = 'fas fa-exclamation-circle me-2';
    }
    
    // Show toast
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
}

// Function to change user role
function changeRole(userId, newRole) {
    const currentRole = newRole === 'admin' ? 'guest' : 'admin';
    const action = newRole === 'admin' ? 'promote to Admin' : 'demote to Guest';
    
    // Show confirmation modal
    document.getElementById('modal-body').innerHTML = `
        Are you sure you want to ${action}?
    `;
    
    const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
    modal.show();
    
    // Handle confirmation
    document.getElementById('confirm-action').onclick = function() {
        fetch(`/admins/${userId}/role`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({role: newRole})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update badge
                const badge = document.getElementById(`role-badge-${userId}`);
                badge.textContent = newRole.charAt(0).toUpperCase() + newRole.slice(1);
                badge.className = `badge ${newRole === 'admin' ? 'bg-success' : 'bg-secondary'}`;
                
                // Update button
                const button = document.getElementById(`role-btn-${userId}`);
                if (newRole === 'admin') {
                    button.className = 'btn btn-warning btn-sm';
                    button.innerHTML = '<i class="fas fa-arrow-down me-1"></i>Make Guest';
                    button.setAttribute('onclick', `changeRole(${userId}, 'guest')`);
                } else {
                    button.className = 'btn btn-success btn-sm';
                    button.innerHTML = '<i class="fas fa-arrow-up me-1"></i>Make Admin';
                    button.setAttribute('onclick', `changeRole(${userId}, 'admin')`);
                }
                
                showToast(data.message, 'success');
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('An error occurred while updating user role', 'error');
        });
        
        modal.hide();
    };
}

// Function to delete user
function deleteUser(userId, userName) {
    // Show confirmation modal
    document.getElementById('modal-body').innerHTML = `
       anda yakin menghapus pengguna ini <strong>${userName}</strong>?<br>
        <small class="text-muted">This action cannot be undone.</small>
    `;
    
    const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
    modal.show();
    
    // Handle confirmation
    document.getElementById('confirm-action').onclick = function() {
            // CHANGED: Using POST method instead of DELETE
            fetch(`/admins/${userId}/delete`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove row from table
                    const row = document.getElementById(`user-row-${userId}`);
                    row.style.animation = 'fadeOut 0.3s ease-out';
                    setTimeout(() => {
                        row.remove();
                        // Update user count
                        const userCount = document.querySelectorAll('tbody tr').length;
                        document.querySelector('.badge.bg-primary').textContent = `${userCount} Users`;

                        // Show empty state if no users left
                        if (userCount === 0) {
                            document.querySelector('.table-responsive').innerHTML = `
                                <div class="text-center py-4">
                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">pengguna tidak ditemukan</h5>
                                    <p class="text-muted">tidak ada pengguna.</p>
                                </div>
                            `;
                        }
                    }, 300);

                    showToast(data.message, 'success');
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while deleting user', 'error');
            });

            modal.hide();
        };
}
</script>
@endsection