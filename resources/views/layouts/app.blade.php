<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'MAP-IN: Talent & Career Management' }}</title>
    <link rel="stylesheet" href="{{ asset('css/map-in.css') }}?v={{ filemtime(public_path('css/map-in.css')) }}">
    <!-- Anti-FOUC for Sidebar State: Executes synchronously before paint to keep collapsed sidebar instant -->
    <script>
        (function() {
            try {
                var c = localStorage.getItem('mapin_sidebar_collapsed');
                if (c === 'true' || (window.innerWidth <= 850 && c !== 'false')) {
                    document.documentElement.classList.add('sidebar-is-collapsed');
                }
                var w = localStorage.getItem('mapin_sidebar_width');
                if (w && parseInt(w) < 280) {
                    localStorage.removeItem('mapin_sidebar_width');
                }
            } catch (e) {}
        })();
    </script>
    <!-- Bootstrap Icons support -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Global Print Color Preservation: Ensures backgrounds, badges, and charts print in full color across all pages -->
    <style>
        @media print {
            *, *::before, *::after {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            html, body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
        /* Hide Google Translate top banner & keep layout fixed */
        .goog-te-banner-frame.skiptranslate,
        body > .skiptranslate,
        iframe.skiptranslate {
            display: none !important;
        }
        body {
            top: 0px !important;
        }
    </style>
</head>
<body>
    <div class="app-wrapper">
        {{-- Topbar --}}
        @include('components.topbar')

        <div class="main-container">
            {{-- Mobile Sidebar Backdrop Overlay --}}
            <div id="sidebar-backdrop" class="sidebar-backdrop"></div>

            {{-- Sidebar with NRP search and navigation --}}
            @include('components.sidebar')

            {{-- Main Content --}}
            <main class="content-area">
                @if(session('error'))
                    <div class="alert-box alert-error">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert-box alert-error" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                        <div style="display:flex; align-items:center; gap:8px; font-weight:700;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                            <span>Terjadi kesalahan pengisian formulir:</span>
                        </div>
                        <ul style="margin:4px 0 0 26px; padding:0; font-size:12px;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(session('success'))
                    <div class="alert-box alert-success">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="alert-box" style="background-color: #fef3c7; border: 1px solid #fde68a; color: #92400e;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

        {{-- Footer --}}
        <footer class="app-footer">
            <div>© 2026 MAP-IN Talent & Career Management System. All rights reserved.</div>
            <div>Versi 1.0.0</div>
        </footer>

        {{-- Global Interactive Avatar Cropper Modal --}}
        @include('components.avatar-cropper-modal')

        {{-- Account Profile & Biodata Modal --}}
        @if(Auth::check())
            @php $authUser = Auth::user(); @endphp
            <div id="modal-account-profile" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:3000; align-items:center; justify-content:center; padding:16px;" onclick="if(event.target===this) closeAccountProfileModal()">
                <div style="background:#ffffff; width:100%; max-width:440px; border-radius:12px; box-shadow:0 20px 45px rgba(0,0,0,0.22); overflow:hidden; border:1px solid #e2e8f0;">
                    <div style="background:#0b233e; color:#ffffff; padding:18px 20px; display:flex; align-items:center; justify-content:space-between;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div style="width:42px; height:42px; border-radius:50%; background:#38bdf8; color:#0b233e; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:17px;">
                                {{ strtoupper(substr($authUser->name, 0, 1)) }}
                            </div>
                            <div>
                                <div style="font-size:15px; font-weight:700;">Profil &amp; Biodata Akun</div>
                                <div style="font-size:11.5px; color:#cbd5e1;">Informasi akun pengguna MAP-IN</div>
                            </div>
                        </div>
                        <button type="button" onclick="closeAccountProfileModal()" style="background:transparent; border:none; color:#cbd5e1; font-size:20px; cursor:pointer; line-height:1;">&times;</button>
                    </div>
                    <div style="padding:20px; display:flex; flex-direction:column; gap:12px; font-size:13px;">
                        <div style="display:flex; justify-content:space-between; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                            <span style="color:#64748b; font-weight:600;">Nama Lengkap</span>
                            <span style="color:#0f172a; font-weight:700;">{{ $authUser->name }}</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                            <span style="color:#64748b; font-weight:600;">Email</span>
                            <span style="color:#0f172a; font-weight:600;">{{ $authUser->email }}</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                            <span style="color:#64748b; font-weight:600;">Peran / Role</span>
                            <span class="dropdown-role-label {{ $authUser->isSuperAdmin() ? 'super' : 'hr' }}" style="margin-top:0;">{{ $authUser->role_name }}</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; gap:12px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                            <span style="color:#64748b; font-weight:600; flex-shrink:0;">Hak Akses</span>
                            <span style="color:#334155; text-align:right; font-size:12px;">
                                {{ $authUser->isSuperAdmin() ? 'Akses penuh: Kelola karyawan, impor/ekspor Excel, hapus data, & manajemen akun.' : 'Kelola data talenta, penilaian kinerja, potass, suksesi, & IDP.' }}
                            </span>
                        </div>
                        <div style="display:flex; justify-content:space-between; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
                            <span style="color:#64748b; font-weight:600;">Bahasa Aktif</span>
                            <span id="account-profile-active-lang" class="notranslate" style="color:#0f172a; font-weight:700;">Indonesia (ID)</span>
                        </div>
                        <div style="display:flex; justify-content:space-between;">
                            <span style="color:#64748b; font-weight:600;">Terdaftar Sejak</span>
                            <span style="color:#0f172a; font-weight:600;">{{ $authUser->created_at ? $authUser->created_at->format('d M Y') : '-' }}</span>
                        </div>
                    </div>
                    <div style="padding:12px 20px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                        <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                            @csrf
                            <button type="submit" style="background:#fee2e2; color:#dc2626; border:1px solid #fecaca; padding:7px 14px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer;">Keluar (Logout)</button>
                        </form>
                        <button type="button" onclick="closeAccountProfileModal()" style="background:#0b233e; color:#ffffff; border:none; padding:7px 16px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">Tutup</button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Super Admin System Settings Modal (Database & Google Drive / kode.gs) --}}
        @if(Auth::check() && Auth::user()->isSuperAdmin())
            @php
                $sysSettingsPath = storage_path('app/system_settings.json');
                $sysSettings = file_exists($sysSettingsPath) ? json_decode(file_get_contents($sysSettingsPath), true) : [];
                $dbMode = $sysSettings['db_mode'] ?? 'google_sheets';
                $spreadsheetId = $sysSettings['spreadsheet_id'] ?? '1LIhp3M-al4WNrTHrVQWYcw8w6sl6Gp1ZA5BxVkueVcA';
                $driveFolderId = $sysSettings['drive_folder_id'] ?? '1bVpho5_fT-sv13dRk0ml8JYBpnwKFiqu';
                $appsScriptUrl = !empty($sysSettings['apps_script_url']) ? $sysSettings['apps_script_url'] : 'https://script.google.com/macros/s/AKfycbzjdC2pDZIlN5Pj5NiZ7luMk77U8mA6A5zi38jZWJKkbr02xHQbKuU5ZODUQsK21Lj0MA/exec';
            @endphp
            <div id="modal-system-settings" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:3000; align-items:center; justify-content:center; padding:16px;" onclick="if(event.target===this) closeSystemSettingsModal()">
                <div style="background:#ffffff; width:100%; max-width:680px; max-height:90vh; display:flex; flex-direction:column; border-radius:12px; box-shadow:0 20px 45px rgba(0,0,0,0.22); overflow:hidden; border:1px solid #e2e8f0;">
                    <div style="background:#0b233e; color:#ffffff; padding:16px 20px; display:flex; align-items:center; justify-content:space-between;">
                        <div>
                            <div style="font-size:15px; font-weight:700;">Pengaturan Sistem (Super Admin)</div>
                            <div style="font-size:11.5px; color:#cbd5e1;">Konfigurasi Database, Google Sheets, Google Drive (Foto &amp; PDF), dan kode.gs</div>
                        </div>
                        <button type="button" onclick="closeSystemSettingsModal()" style="background:transparent; border:none; color:#cbd5e1; font-size:20px; cursor:pointer; line-height:1;">&times;</button>
                    </div>
                    <div style="padding:18px 20px; overflow-y:auto; display:flex; flex-direction:column; gap:16px;">
                        <form method="POST" action="{{ route('pengaturan-sistem.save') }}" style="display:flex; flex-direction:column; gap:12px;">
                            @csrf
                            <div>
                                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Mode Database Aktif</label>
                                <select name="db_mode" class="form-control" style="width:100%; font-size:12.5px;">
                                    <option value="sqlite" {{ $dbMode === 'sqlite' ? 'selected' : '' }}>SQLite Lokal (database.sqlite)</option>
                                    <option value="google_sheets" {{ $dbMode === 'google_sheets' ? 'selected' : '' }}>Google Sheets + Google Drive</option>
                                </select>
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Google Spreadsheet ID</label>
                                <input type="text" name="spreadsheet_id" value="{{ $spreadsheetId }}" class="form-control" style="width:100%; font-size:12.5px; font-family:monospace;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Google Drive Folder ID (Foto Profil &amp; PDF Pelatihan/Sertifikasi)</label>
                                <input type="text" name="drive_folder_id" value="{{ $driveFolderId }}" class="form-control" style="width:100%; font-size:12.5px; font-family:monospace;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Google Apps Script Web App URL (/exec)</label>
                                <input type="text" name="apps_script_url" value="{{ $appsScriptUrl }}" placeholder="https://script.google.com/macros/s/.../exec" class="form-control" style="width:100%; font-size:12.5px; font-family:monospace;">
                            </div>
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                <button type="button" onclick="document.getElementById('form-sync-all-gsheets').submit()" style="background:#059669; color:#fff; border:none; padding:8px 14px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer;">Sync Semua ke Google Sheets</button>
                                <button type="submit" style="background:#0b233e; color:#fff; border:none; padding:8px 16px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer;">Simpan Pengaturan</button>
                            </div>
                        </form>
                        <form id="form-sync-all-gsheets" method="POST" action="{{ route('pengaturan-sistem.sync-all') }}" style="display:none;">@csrf</form>

                        <div style="border-top:1px solid #e2e8f0; padding-top:14px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                <div style="font-size:13px; font-weight:700; color:#0f172a;">Script Google Apps Script (<code>kode.gs</code>)</div>
                                <button type="button" onclick="copyKodeGs(this)" style="background:#eff6ff; color:#1d4ed8; border:1px solid #93c5fd; padding:5px 12px; border-radius:5px; font-size:11.5px; font-weight:700; cursor:pointer;">Copy kode.gs</button>
                            </div>
                            <textarea id="kode-gs-textarea" readonly rows="12" style="width:100%; font-family:monospace; font-size:11px; background:#0f172a; color:#e2e8f0; border-radius:8px; padding:12px; border:1px solid #334155; line-height:1.45;">const SPREADSHEET_ID = '{{ $spreadsheetId }}';
const DRIVE_FOLDER_ID = '{{ $driveFolderId }}';

function doGet(e) {
  const sheetName = (e && e.parameter && e.parameter.sheet) ? e.parameter.sheet : 'Profile';
  const ss = SpreadsheetApp.openById(SPREADSHEET_ID);
  const sheet = ss.getSheetByName(sheetName);
  if (!sheet) {
    return ContentService.createTextOutput(JSON.stringify({ success: false, message: 'Sheet not found' }))
      .setMimeType(ContentService.MimeType.JSON);
  }
  const values = sheet.getDataRange().getValues();
  return ContentService.createTextOutput(JSON.stringify({ success: true, sheet: sheetName, data: values }))
    .setMimeType(ContentService.MimeType.JSON);
}

function doPost(e) {
  try {
    const payload = JSON.parse(e.postData.contents);
    // Upload Foto Profil atau PDF Dokumentasi Pelatihan/Sertifikasi ke Google Drive
    if (payload.action === 'upload_file' && payload.base64) {
      const folder = DriveApp.getFolderById(DRIVE_FOLDER_ID);
      const bytes = Utilities.base64Decode(payload.base64);
      const blob = Utilities.newBlob(bytes, payload.mimeType || 'application/octet-stream', payload.filename || 'file');
      const file = folder.createFile(blob);
      file.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
      const fileId = file.getId();
      const url = (payload.mimeType || '').startsWith('image/')
        ? 'https://drive.google.com/uc?export=view&id=' + fileId
        : 'https://drive.google.com/file/d/' + fileId + '/view';
      return ContentService.createTextOutput(JSON.stringify({ success: true, fileId: fileId, url: url }))
        .setMimeType(ContentService.MimeType.JSON);
    }
    return ContentService.createTextOutput(JSON.stringify({ success: false, message: 'Unknown action' }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService.createTextOutput(JSON.stringify({ success: false, message: err.toString() }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script src="{{ asset('js/map-in.js') }}?v={{ filemtime(public_path('js/map-in.js')) }}"></script>
    <script>
        // Clear any leftover Google Translate cookie and keep English default
        document.cookie = 'googtrans=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT';
        localStorage.setItem('mapin_app_lang', 'en');
        localStorage.setItem('mapin_template_lang', 'id');

        function openAccountProfileModal(e) {
            if (e) e.stopPropagation();
            const dd = document.getElementById('user-dropdown-menu');
            if (dd) dd.classList.remove('show');
            const modal = document.getElementById('modal-account-profile');
            if (modal) {
                const el = document.getElementById('account-profile-active-lang');
                if (el) el.textContent = 'English (EN)';
                modal.style.display = 'flex';
            }
        }
        function closeAccountProfileModal() {
            const modal = document.getElementById('modal-account-profile');
            if (modal) modal.style.display = 'none';
        }
        function openSystemSettingsModal(e) {
            if (e) e.stopPropagation();
            const dd = document.getElementById('user-dropdown-menu');
            if (dd) dd.classList.remove('show');
            const modal = document.getElementById('modal-system-settings');
            if (modal) modal.style.display = 'flex';
        }
        function closeSystemSettingsModal() {
            const modal = document.getElementById('modal-system-settings');
            if (modal) modal.style.display = 'none';
        }
        function copyKodeGs(btn) {
            const ta = document.getElementById('kode-gs-textarea');
            if (!ta) return;
            ta.select();
            navigator.clipboard.writeText(ta.value).then(() => {
                const orig = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = orig; }, 1500);
            });
        }
    </script>

    @stack('scripts')
</body>
</html>
