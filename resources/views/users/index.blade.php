@extends('layouts.app', ['title' => 'MAP-IN - Account Management'])

@section('content')
<div class="directory-container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size:22px; font-weight:800; color:#0b2545; margin:0;">Account Management</h1>
            <p style="font-size:12.5px; color:#64748b; margin-top:2px;">Manage user accounts, roles, departments, and login access.</p>
        </div>
        <button type="button" class="btn btn-primary" onclick="openAddUserModal()" style="display:flex; align-items:center; gap:6px; background:#0b233e; padding:8px 14px; font-weight:600; font-size:12px;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            Add Account
        </button>
    </div>

    <div class="dashboard-card">
        <div class="table-responsive">
            <table class="table-custom" style="min-width:900px;">
                <thead>
                    <tr>
                        <th class="text-center" style="width:5%;">NO</th>
                        <th style="width:18%;">Name</th>
                        <th style="width:20%;">Email</th>
                        <th style="width:14%;">Password</th>
                        <th class="text-center" style="width:11%;">Role</th>
                        <th style="width:12%;">Division</th>
                        <th style="width:13%;">Department</th>
                        <th style="width:13%;">Position</th>
                        <th class="text-center" style="width:11%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        <tr>
                            <td class="text-center" style="font-weight:600; color:#64748b;">{{ $loop->iteration }}</td>
                            <td style="font-weight:700; color:#0f172a;">{{ $u->name }}</td>
                            <td style="color:#334155;">{{ $u->email }}</td>
                            <td style="font-family:monospace; font-size:12px; color:#334155;">{{ $u->plain_password ?: '-' }}</td>
                            <td class="text-center">
                                <span class="dropdown-role-label {{ $u->isSuperAdmin() ? 'super' : 'hr' }}" style="margin-top:0;">
                                    {{ $u->role_name }}
                                </span>
                            </td>
                            <td>{{ $u->division ?? '-' }}</td>
                            <td>{{ $u->department ?? '-' }}</td>
                            <td>{{ $u->position ?? '-' }}</td>
                            <td class="text-center">
                                <div style="display:flex; justify-content:center; gap:5px;">
                                    <button type="button" class="btn btn-outline" onclick="openEditUserModal({{ $u->id }}, @js($u->name), @js($u->email), @js($u->role), @js($u->department ?? ''), @js($u->division ?? ''), @js($u->position ?? ''))" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                    @if(Auth::id() !== $u->id)
                                        <form method="POST" action="{{ route('manajemen-akun.destroy', $u->id) }}" onsubmit="return confirm('Delete this user account?')" style="margin:0; display:inline-flex;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted" style="padding:24px;">No user accounts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Add / Edit User Modal --}}
<div id="modal-user-form" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:3000; align-items:center; justify-content:center; padding:16px;" onclick="if(event.target===this) this.style.display='none'">
    <div style="background:#fff; width:100%; max-width:460px; border-radius:10px; box-shadow:0 20px 45px rgba(0,0,0,0.22); overflow:hidden; border:1px solid #e2e8f0;">
        <div style="background:#0b233e; color:#fff; padding:14px 18px; display:flex; align-items:center; justify-content:space-between;">
            <div id="user-modal-title" style="font-size:14px; font-weight:700;">Add Account</div>
            <button type="button" onclick="document.getElementById('modal-user-form').style.display='none'" style="background:transparent; border:none; color:#cbd5e1; font-size:20px; cursor:pointer; line-height:1;">&times;</button>
        </div>
        <form id="form-user-mgmt" method="POST" action="{{ route('manajemen-akun.store') }}">
            @csrf
            <input type="hidden" name="_method" id="user-form-method" value="POST">
            <div style="padding:18px; display:flex; flex-direction:column; gap:12px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Full Name</label>
                    <input type="text" name="name" id="user-input-name" required class="form-control" style="width:100%; font-size:12.5px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Email</label>
                    <input type="email" name="email" id="user-input-email" required class="form-control" style="width:100%; font-size:12.5px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Password <span id="user-pass-hint" style="font-weight:400; color:#64748b;"></span></label>
                    <input type="password" name="password" id="user-input-password" class="form-control" style="width:100%; font-size:12.5px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Role</label>
                    <select name="role" id="user-input-role" class="form-control" style="width:100%; font-size:12.5px;">
                        @if(Auth::check() && Auth::user()->isSuperAdmin())
                            <option value="super_admin">Super Admin</option>
                        @endif
                        <option value="hr_admin">HR Admin (Admin)</option>
                        <option value="division_head">Division Head</option>
                    </select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Department</label>
                        <input type="text" name="department" id="user-input-dept" class="form-control" style="width:100%; font-size:12.5px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Division</label>
                        <input type="text" name="division" id="user-input-div" class="form-control" style="width:100%; font-size:12.5px;">
                    </div>
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Position (Jabatan)</label>
                    <input type="text" name="position" id="user-input-position" placeholder="e.g. Division Head / HR Manager" class="form-control" style="width:100%; font-size:12.5px;">
                </div>
            </div>
            <div style="padding:12px 18px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" onclick="document.getElementById('modal-user-form').style.display='none'" class="btn btn-outline" style="font-size:12px;">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background:#0b233e; font-size:12px;">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddUserModal() {
    document.getElementById('user-modal-title').textContent = 'Add Account';
    document.getElementById('form-user-mgmt').action = "{{ route('manajemen-akun.store') }}";
    document.getElementById('user-form-method').value = 'POST';
    document.getElementById('user-input-name').value = '';
    document.getElementById('user-input-email').value = '';
    document.getElementById('user-input-password').value = '';
    document.getElementById('user-input-password').required = true;
    document.getElementById('user-pass-hint').textContent = '(required)';
    document.getElementById('user-input-role').value = 'hr_admin';
    document.getElementById('user-input-dept').value = '';
    document.getElementById('user-input-div').value = '';
    document.getElementById('user-input-position').value = '';
    document.getElementById('modal-user-form').style.display = 'flex';
}
function openEditUserModal(id, name, email, role, dept, div, pos) {
    document.getElementById('user-modal-title').textContent = 'Edit Account';
    document.getElementById('form-user-mgmt').action = "{{ url('/manajemen-akun') }}/" + id;
    document.getElementById('user-form-method').value = 'PUT';
    document.getElementById('user-input-name').value = name || '';
    document.getElementById('user-input-email').value = email || '';
    document.getElementById('user-input-password').value = '';
    document.getElementById('user-input-password').required = false;
    document.getElementById('user-pass-hint').textContent = '(leave blank to keep current)';
    document.getElementById('user-input-role').value = role || 'hr_admin';
    document.getElementById('user-input-dept').value = dept || '';
    document.getElementById('user-input-div').value = div || '';
    document.getElementById('user-input-position').value = pos || '';
    document.getElementById('modal-user-form').style.display = 'flex';
}
</script>
@endsection
