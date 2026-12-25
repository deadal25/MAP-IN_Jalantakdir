{{-- Modal Component Definitions --}}

{{-- 1. Modal Tambah Riwayat Karir --}}
<div id="modal-tambah-karir" class="modal-backdrop">
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Riwayat Karir
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form action="{{ route('karyawan.career-history.store', ['nik' => $employee->nik]) }}" method="POST">
            @csrf
            <div class="modal-body">
                {{-- Tanggal Efektif (Bulan & Tahun Dropdown) --}}
                <div class="form-group">
                    <label class="form-label">Tanggal Efektif <span style="color:#ef4444;">*</span></label>
                    <div style="display: flex; gap: 8px;">
                        <select id="add-karir-month" class="form-control" style="flex: 1.2;" required>
                            <option value="">-- Pilih Bulan --</option>
                            <option value="Januari">Januari</option>
                            <option value="Februari">Februari</option>
                            <option value="Maret">Maret</option>
                            <option value="April">April</option>
                            <option value="Mei">Mei</option>
                            <option value="Juni">Juni</option>
                            <option value="Juli">Juli</option>
                            <option value="Agustus">Agustus</option>
                            <option value="September">September</option>
                            <option value="Oktober">Oktober</option>
                            <option value="November">November</option>
                            <option value="Desember">Desember</option>
                        </select>
                        <select id="add-karir-year" class="form-control" style="flex: 1;" required>
                            <option value="">-- Pilih Tahun --</option>
                            @for($y = (int)date('Y') + 5; $y >= 1990; $y--)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <input type="hidden" id="add-karir-date" name="effective_date" value="" required>
                </div>

                {{-- Job Class & Grade Dropdown --}}
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Job Class <span style="color:#ef4444;">*</span></label>
                        <select name="job_class" id="add-karir-jobclass" class="form-control select-jobclass" required>
                            <option value="">-- Pilih Job Class --</option>
                            @foreach(\App\Services\TalentCalculatorService::getJobClassList() as $kj)
                                <option value="{{ $kj }}">{{ $kj }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Grade <span style="color:#ef4444;">*</span></label>
                        <select name="grade" id="add-karir-grade" class="form-control select-grade" required>
                            <option value="">-- Pilih Grade --</option>
                        </select>
                    </div>
                </div>

                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" name="division" class="form-control" value="{{ $employee->division ?? '' }}" placeholder="Contoh: FINANCE" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen</label>
                        <input type="text" name="department" class="form-control" value="{{ $employee->department ?? '' }}" placeholder="Contoh: ACCOUNTING" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" name="section" class="form-control" value="{{ $employee->section ?? '' }}" placeholder="Contoh: ACCOUNTING 1" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jabatan</label>
                        <select name="position" class="form-control" required>
                            <option value="">-- Pilih Jabatan --</option>
                            @foreach(\App\Services\TalentCalculatorService::getPositionStandards() as $pos)
                                <option value="{{ $pos }}">{{ $pos }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Perubahan</label>
                        <select name="change_type" class="form-control" required>
                            <option value="Kenaikan Pangkat Reguler">Kenaikan Pangkat Reguler</option>
                            <option value="Promosi">Promosi</option>
                            <option value="Rotasi">Rotasi</option>
                            <option value="Mutasi">Mutasi</option>
                            <option value="Demosi">Demosi</option>
                            <option value="Penempatan Awal">Penempatan Awal</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="notes" class="form-control" placeholder="Contoh: Supervisor → Section Head atau -">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

{{-- 2. Modal Edit Riwayat Karir --}}
<div id="modal-edit-karir" class="modal-backdrop">
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Riwayat Karir
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form id="form-edit-karir" action="" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Pilih Data yang Ingin Diedit</label>
                    <select id="edit-select-karir" class="form-control">
                        @foreach($employee->careerHistories as $ch)
                            <option value="{{ $ch->id }}" 
                                    data-date="{{ $ch->effective_date }}"
                                    data-dept="{{ $ch->department_section }}"
                                    data-pos="{{ $ch->position }}"
                                    data-jobclass="{{ $ch->job_class }}"
                                    data-grade="{{ $ch->grade }}"
                                    data-gradefull="{{ $ch->job_class_grade }}"
                                    data-type="{{ $ch->change_type }}"
                                    data-notes="{{ $ch->notes }}">
                                {{ $ch->effective_date }} - {{ $ch->position }} ({{ $ch->job_class }} / {{ $ch->grade }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Tanggal Efektif (Bulan & Tahun Dropdown) --}}
                <div class="form-group">
                    <label class="form-label">Tanggal Efektif <span style="color:#ef4444;">*</span></label>
                    <div style="display: flex; gap: 8px;">
                        <select id="edit-karir-month" class="form-control" style="flex: 1.2;" required>
                            <option value="">-- Pilih Bulan --</option>
                            <option value="Januari">Januari</option>
                            <option value="Februari">Februari</option>
                            <option value="Maret">Maret</option>
                            <option value="April">April</option>
                            <option value="Mei">Mei</option>
                            <option value="Juni">Juni</option>
                            <option value="Juli">Juli</option>
                            <option value="Agustus">Agustus</option>
                            <option value="September">September</option>
                            <option value="Oktober">Oktober</option>
                            <option value="November">November</option>
                            <option value="Desember">Desember</option>
                        </select>
                        <select id="edit-karir-year" class="form-control" style="flex: 1;" required>
                            <option value="">-- Pilih Tahun --</option>
                            @for($y = (int)date('Y') + 5; $y >= 1990; $y--)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <input type="hidden" id="edit-karir-date" name="effective_date" value="" required>
                </div>

                {{-- Job Class & Grade Dropdown --}}
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Job Class <span style="color:#ef4444;">*</span></label>
                        <select name="job_class" id="edit-karir-jobclass" class="form-control select-jobclass" required>
                            <option value="">-- Pilih Job Class --</option>
                            @foreach(\App\Services\TalentCalculatorService::getJobClassList() as $kj)
                                <option value="{{ $kj }}">{{ $kj }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Grade <span style="color:#ef4444;">*</span></label>
                        <select name="grade" id="edit-karir-grade" class="form-control select-grade" required>
                            <option value="">-- Pilih Grade --</option>
                        </select>
                    </div>
                </div>

                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" id="edit-divisi" name="division" class="form-control" value="{{ $employee->division ?? '' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen</label>
                        <input type="text" id="edit-dept" name="department" class="form-control" value="{{ $employee->department ?? '' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" id="edit-seksi" name="section" class="form-control" value="{{ $employee->section ?? '' }}" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jabatan</label>
                        <select id="edit-pos" name="position" class="form-control" required>
                            <option value="">-- Pilih Jabatan --</option>
                            @foreach(\App\Services\TalentCalculatorService::getPositionStandards() as $pos)
                                <option value="{{ $pos }}">{{ $pos }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Perubahan</label>
                        <select id="edit-type" name="change_type" class="form-control" required>
                            <option value="Kenaikan Pangkat Reguler">Kenaikan Pangkat Reguler</option>
                            <option value="Promosi">Promosi</option>
                            <option value="Rotasi">Rotasi</option>
                            <option value="Mutasi">Mutasi</option>
                            <option value="Demosi">Demosi</option>
                            <option value="Penempatan Awal">Penempatan Awal</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <input type="text" id="edit-notes" name="notes" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Perbarui Data</button>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

{{-- 3. Modal Hapus Riwayat Karir --}}
<div id="modal-hapus-karir" class="modal-backdrop">
    <div class="modal-card" style="max-width:460px;">
        <div class="modal-header" style="background:#b91c1c;">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                Hapus Riwayat Karir
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form id="form-hapus-karir" action="" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Pilih Data yang Akan Dihapus</label>
                    <select id="delete-select-karir" class="form-control">
                        @foreach($employee->careerHistories as $ch)
                            <option value="{{ $ch->id }}">
                                {{ $ch->effective_date }} - {{ $ch->position }} ({{ $ch->job_class }} / {{ $ch->grade }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:8px;">
                    Perhatian: Data yang dihapus tidak dapat dikembalikan.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger-outline" style="background:#dc2626; color:#ffffff; border-color:#dc2626;">Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

{{-- =========================================================================
     MODAL GRUP: RIWAYAT PELATIHAN (TAMBAH, EDIT, HAPUS)
   ========================================================================= --}}

{{-- Modal Tambah Riwayat Pelatihan --}}
<div id="modal-tambah-pelatihan" class="modal-backdrop">
    <div class="modal-card" style="max-width: 680px;">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Riwayat Pelatihan
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form action="{{ route('karyawan.training-history.store', ['nik' => $employee->nik]) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body" style="max-height:75vh; overflow-y:auto; padding: 16px 20px 10px 20px;">
                {{-- Nama Pelatihan --}}
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label">Nama Pelatihan <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="training_name" class="form-control" placeholder="Contoh: Problem Solving & Decision Making (PSDM)" required>
                </div>

                {{-- Kategori, Jenis Pelatihan, Penyelenggara --}}
                <div class="form-row" style="margin-bottom: 12px; gap: 12px;">
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Kategori <span style="color:#ef4444;">*</span></label>
                        <select name="category" class="form-control" required>
                            <option value="Manajerial">Manajerial</option>
                            <option value="Technical">Technical</option>
                            <option value="Functional">Functional</option>
                            <option value="Managerial">Managerial</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Jenis Pelatihan <span style="color:#ef4444;">*</span></label>
                        <select name="training_type" class="form-control" required>
                            <option value="Offline">Offline</option>
                            <option value="Online">Online</option>
                            <option value="Seminar">Seminar</option>
                            <option value="Workshop">Workshop</option>
                            <option value="Classroom">Classroom</option>
                            <option value="On the Job">On the Job</option>
                            <option value="E-Learning">E-Learning</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Penyelenggara</label>
                        <input type="text" name="organizer" class="form-control" placeholder="Contoh: Internal / Lembaga">
                    </div>
                </div>

                {{-- Tanggal Mulai, Tanggal Selesai & Durasi( Jam) --}}
                <div class="form-row" style="margin-bottom: 12px; gap: 12px;">
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Tanggal Mulai <span style="color:#ef4444;">*</span></label>
                        <input type="date" id="add-training-start-date" name="start_date" class="form-control" style="cursor:pointer;" onclick="this.showPicker && this.showPicker()" required>
                    </div>
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" id="add-training-end-date" name="end_date" class="form-control" style="cursor:pointer;" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group" style="flex: 0.8; margin-bottom: 0;">
                        <label class="form-label">Durasi( Jam) <span style="color:#ef4444;">*</span></label>
                        <input type="number" step="0.5" min="0.5" name="duration_hours" class="form-control" placeholder="Contoh: 16" required>
                    </div>
                </div>
                <div id="add-training-date-preview" style="font-size:11.5px; color:#2563eb; font-weight:600; margin-top:-6px; margin-bottom:10px; display:none;">
                    📅 Format Tampilan: <span id="add-training-date-preview-text"></span>
                </div>
                <input type="hidden" id="add-training-date" name="training_date" value="">

                {{-- Catatan --}}
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
                </div>

                {{-- Bukti Dokumentasi URL --}}
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label">Bukti Dokumentasi URL <span style="color:#64748b; font-weight:400;">(Opsional)</span></label>
                    <input type="file" name="documentation" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                    <span style="font-size:11px; color:#64748b; margin-top:4px; display:block;">
                        Format yang didukung: <strong>PDF, PNG, JPG, JPEG, WEBP</strong> (Maksimal 10 MB).
                    </span>
                </div>

                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-submit">Tambah</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

{{-- Modal Edit Riwayat Pelatihan --}}
<div id="modal-edit-pelatihan" class="modal-backdrop">
    <div class="modal-card" style="max-width: 680px; max-height: 88vh; display: flex; flex-direction: column;">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Riwayat Pelatihan
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form id="form-edit-pelatihan" action="" method="POST" enctype="multipart/form-data" data-base-action="{{ url('/karyawan/' . $employee->nik . '/training-history') }}">
            @csrf
            @method('PUT')
            <div class="modal-body" style="max-height:75vh; overflow-y:auto; padding: 16px 20px 10px 20px;">
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label" style="font-weight: 600;">Pilih Data yang Ingin Diedit</label>
                    <select id="edit-select-pelatihan" class="form-control" style="background:#f8fafc; font-weight:600; color:#1e293b;">
                        @foreach($employee->trainingHistories as $th)
                            <option value="{{ $th->id }}"
                                    data-name="{{ $th->training_name }}"
                                    data-start="{{ (!empty($th->start_date) && $th->start_date !== '-') ? (function($d){ try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); } catch (\Throwable $e) { return ''; } })($th->start_date) : '' }}"
                                    data-end="{{ (!empty($th->end_date) && $th->end_date !== '-') ? (function($d){ try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); } catch (\Throwable $e) { return ''; } })($th->end_date) : '' }}"
                                    data-date="{{ $th->training_date }}"
                                    data-cat="{{ $th->category }}"
                                    data-type="{{ $th->training_type }}"
                                    data-org="{{ $th->organizer }}"
                                    data-dur="{{ $th->duration_hours }}"
                                    data-notes="{{ $th->notes }}"
                                    data-doc="{{ $th->documentation }}"
                                    data-is-image="{{ $th->is_image ? '1' : '0' }}"
                                    data-is-pdf="{{ $th->is_pdf ? '1' : '0' }}">
                                {{ $th->training_date ?: '-' }} - {{ $th->training_name }} ({{ $th->category }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Nama Pelatihan --}}
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label">Nama Pelatihan <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit-training-name" name="training_name" class="form-control" placeholder="Contoh: Problem Solving & Decision Making (PSDM)" required>
                </div>

                {{-- Kategori, Jenis Pelatihan, Penyelenggara --}}
                <div class="form-row" style="margin-bottom: 12px; gap: 12px;">
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Kategori <span style="color:#ef4444;">*</span></label>
                        <select id="edit-training-category" name="category" class="form-control" required>
                            <option value="Manajerial">Manajerial</option>
                            <option value="Technical">Technical</option>
                            <option value="Functional">Functional</option>
                            <option value="Managerial">Managerial</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Jenis Pelatihan <span style="color:#ef4444;">*</span></label>
                        <select id="edit-training-type" name="training_type" class="form-control" required>
                            <option value="Offline">Offline</option>
                            <option value="Online">Online</option>
                            <option value="Seminar">Seminar</option>
                            <option value="Workshop">Workshop</option>
                            <option value="Classroom">Classroom</option>
                            <option value="On the Job">On the Job</option>
                            <option value="E-Learning">E-Learning</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Penyelenggara</label>
                        <input type="text" id="edit-training-organizer" name="organizer" class="form-control" placeholder="Contoh: Internal / Lembaga">
                    </div>
                </div>

                {{-- Tanggal Mulai, Tanggal Selesai & Durasi( Jam) --}}
                <div class="form-row" style="margin-bottom: 12px; gap: 12px;">
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Tanggal Mulai <span style="color:#ef4444;">*</span></label>
                        <input type="date" id="edit-training-start-date" name="start_date" class="form-control" style="cursor:pointer;" onclick="this.showPicker && this.showPicker()" required>
                    </div>
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" id="edit-training-end-date" name="end_date" class="form-control" style="cursor:pointer;" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group" style="flex: 0.8; margin-bottom: 0;">
                        <label class="form-label">Durasi( Jam) <span style="color:#ef4444;">*</span></label>
                        <input type="number" step="0.5" min="0.5" id="edit-training-duration" name="duration_hours" class="form-control" placeholder="Contoh: 16" required>
                    </div>
                </div>
                <div id="edit-training-date-preview" style="font-size:11.5px; color:#2563eb; font-weight:600; margin-top:-6px; margin-bottom:10px; display:none;">
                    📅 Format Tampilan: <span id="edit-training-date-preview-text"></span>
                </div>
                <input type="hidden" id="edit-training-date" name="training_date" value="">

                {{-- Catatan --}}
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label">Catatan</label>
                    <textarea id="edit-training-notes" name="notes" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
                </div>

                {{-- Bukti Dokumentasi URL --}}
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label">Bukti Dokumentasi URL <span style="color:#64748b; font-weight:400;">(Opsional)</span></label>
                    <input type="file" name="documentation" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                    <span style="font-size:11px; color:#64748b; margin-top:4px; display:block;">
                        Format yang didukung: <strong>PDF, PNG, JPG, JPEG, WEBP</strong> (Maksimal 10 MB).
                    </span>
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-between">
                    <button type="button" class="btn-modal-action btn-modal-delete" id="btn-delete-pelatihan-from-edit">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Hapus
                    </button>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

{{-- Modal Hapus Riwayat Pelatihan --}}
<div id="modal-hapus-pelatihan" class="modal-backdrop">
    <div class="modal-card" style="max-width:460px;">
        <div class="modal-header" style="background:#b91c1c;">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                Hapus Riwayat Pelatihan
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form id="form-hapus-pelatihan" action="" method="POST" data-base-action="{{ url('/karyawan/' . $employee->nik . '/training-history') }}">
            @csrf
            @method('DELETE')
            <div class="modal-body" style="padding: 16px 20px 10px 20px;">
                <div class="form-group">
                    <label class="form-label">Pilih Data yang Akan Dihapus</label>
                    <select id="delete-select-pelatihan" class="form-control">
                        @foreach($employee->trainingHistories as $th)
                            <option value="{{ $th->id }}">
                                {{ $th->training_date ?: '-' }} - {{ $th->training_name }} ({{ $th->category }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:8px;">
                    Perhatian: Data pelatihan beserta berkas dokumentasi yang dihapus tidak dapat dikembalikan.
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-danger-submit">Hapus Permanen</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

{{-- =========================================================================
     MODAL GRUP: SERTIFIKASI (BAGIAN C RIWAYAT PELATIHAN)
   ========================================================================= --}}

{{-- Modal Tambah Sertifikasi --}}
<div id="modal-tambah-sertifikasi" class="modal-backdrop">
    <div class="modal-card" style="max-width: 680px;">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Sertifikasi
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form id="form-tambah-sertifikasi" action="{{ route('karyawan.certification.store', ['nik' => $employee->nik]) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body" style="max-height:75vh; overflow-y:auto; padding: 16px 20px 10px 20px;">
                {{-- Nama Sertifikasi & Lembaga Penyelenggara --}}
                <div class="form-row" style="margin-bottom: 12px; gap: 12px;">
                    <div class="form-group" style="flex: 1.2; margin-bottom: 0;">
                        <label class="form-label">Nama Sertifikasi <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Certified Supply Chain Professional (CSCP)" required>
                    </div>
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Lembaga Penyelenggara</label>
                        <input type="text" name="issuer" class="form-control" placeholder="Contoh: APICS / BNSP / PMI">
                    </div>
                </div>

                {{-- Diperoleh & Tanggal Berakhir --}}
                <div class="form-row" style="margin-bottom: 12px; gap: 12px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Diperoleh <span style="color:#ef4444;">*</span></label>
                        <input type="date" id="add-cert-obtained" name="obtained_date" class="form-control" style="cursor:pointer;" onclick="this.showPicker && this.showPicker()" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Tanggal Berakhir</label>
                        <input type="date" id="add-cert-valid" name="valid_until" class="form-control" style="cursor:pointer;" onclick="this.showPicker && this.showPicker()">
                    </div>
                </div>

                {{-- Bukti Sertifikat (Opsional) --}}
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">
                        Bukti Sertifikat <span style="color:#64748b; font-weight:400;">(Opsional)</span>
                    </label>
                    <input type="file" id="add-cert-doc-file" name="documentation" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                    <span style="font-size:11px; color:#64748b; margin-top:4px; display:block;">
                        Format yang didukung: <strong>PDF, PNG, JPG, JPEG, WEBP</strong> (Maksimal 10 MB).
                    </span>
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-submit">Tambah</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

{{-- Modal Edit Sertifikasi --}}
<div id="modal-edit-sertifikasi" class="modal-backdrop">
    <div class="modal-card" style="max-width: 680px; max-height: 88vh; display: flex; flex-direction: column;">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Sertifikasi
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form id="form-edit-sertifikasi" action="" method="POST" enctype="multipart/form-data" data-base-action="{{ url('/karyawan/' . $employee->nik . '/certification') }}">
            @csrf
            @method('PUT')
            <div class="modal-body" style="max-height:75vh; overflow-y:auto; padding: 16px 20px 10px 20px;">
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label" style="font-weight: 600;">Pilih Sertifikasi yang Ingin Diedit</label>
                    <select id="edit-select-sertifikasi" class="form-control" style="background:#f8fafc; font-weight:600; color:#1e293b;">
                        @foreach($employee->certifications as $cert)
                            <option value="{{ $cert->id }}"
                                    data-name="{{ $cert->name }}"
                                    data-issuer="{{ $cert->issuer }}"
                                    data-obtained="{{ $cert->obtained_date }}"
                                    data-obtained-iso="{{ $cert->obtained_date_iso }}"
                                    data-valid="{{ $cert->valid_until }}"
                                    data-valid-iso="{{ $cert->valid_until_iso }}"
                                    data-is-lifetime="{{ strtolower(trim($cert->valid_until ?? '')) === 'seumur hidup' ? '1' : '0' }}"
                                    data-active="{{ $cert->is_active ? '1' : '0' }}"
                                    data-doc="{{ $cert->documentation }}"
                                    data-is-image="{{ $cert->is_image ? '1' : '0' }}"
                                    data-is-pdf="{{ $cert->is_pdf ? '1' : '0' }}">
                                {{ $cert->name }} ({{ $cert->issuer ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Nama Sertifikasi & Lembaga Penyelenggara --}}
                <div class="form-row" style="margin-bottom: 12px; gap: 12px;">
                    <div class="form-group" style="flex: 1.2; margin-bottom: 0;">
                        <label class="form-label">Nama Sertifikasi <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-cert-name" name="name" class="form-control" placeholder="Contoh: Certified Supply Chain Professional (CSCP)" required>
                    </div>
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label">Lembaga Penyelenggara</label>
                        <input type="text" id="edit-cert-issuer" name="issuer" class="form-control" placeholder="Contoh: APICS / BNSP / PMI">
                    </div>
                </div>

                {{-- Diperoleh & Tanggal Berakhir --}}
                <div class="form-row" style="margin-bottom: 12px; gap: 12px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Diperoleh <span style="color:#ef4444;">*</span></label>
                        <input type="date" id="edit-cert-obtained" name="obtained_date" class="form-control" style="cursor:pointer;" onclick="this.showPicker && this.showPicker()" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Tanggal Berakhir</label>
                        <input type="date" id="edit-cert-valid" name="valid_until" class="form-control" style="cursor:pointer;" onclick="this.showPicker && this.showPicker()">
                    </div>
                </div>

                {{-- Bukti Sertifikat (Opsional) --}}
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">
                        Bukti Sertifikat <span style="color:#64748b; font-weight:400;">(Opsional)</span>
                    </label>
                    <div id="edit-cert-doc-current" style="margin-bottom:6px; font-size:12px; padding:6px 10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; display:none;">
                    </div>
                    <input type="file" id="edit-cert-doc-file" name="documentation" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                    <span style="font-size:11px; color:#64748b; margin-top:4px; display:block;">
                        Format yang didukung: <strong>PDF, PNG, JPG, JPEG, WEBP</strong> (Maksimal 10 MB).
                    </span>
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-between">
                    <button type="button" class="btn-modal-action btn-modal-delete" id="btn-delete-sertifikasi-from-edit">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Hapus
                    </button>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

{{-- Modal Hapus Sertifikasi --}}
<div id="modal-hapus-sertifikasi" class="modal-backdrop">
    <div class="modal-card" style="max-width:460px;">
        <div class="modal-header" style="background:#b91c1c;">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                Hapus Sertifikasi
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form id="form-hapus-sertifikasi" action="" method="POST" data-base-action="{{ url('/karyawan/' . $employee->nik . '/certification') }}">
            @csrf
            @method('DELETE')
            <div class="modal-body" style="padding: 16px 20px 10px 20px;">
                <div class="form-group">
                    <label class="form-label">Pilih Sertifikasi yang Akan Dihapus</label>
                    <select id="delete-select-sertifikasi" class="form-control">
                        @foreach($employee->certifications as $cert)
                            <option value="{{ $cert->id }}">
                                {{ $cert->name }} ({{ $cert->issuer ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:8px;">
                    Perhatian: Sertifikasi beserta berkas dokumen yang dihapus tidak dapat dikembalikan dan akan mengurangi total sertifikasi.
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-danger-submit">Hapus Permanen</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

{{-- =========================================================================
     MODAL GRUP 1: TALENT SNAPSHOT (6 FORMS DENGAN PILIHAN BAGIAN)
   ========================================================================= --}}

{{-- 1.1 Modal TAMBAH Talent Snapshot (Mendukung Lengkap C1 sampai C6) --}}
<div id="modal-tambah-talent-snapshot" class="modal-backdrop">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Data Talent Snapshot
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto;">
            {{-- Pilihan Bagian yang Ingin Ditambah --}}
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian yang Ingin Ditambah:
                </label>
                <select id="select-tambah-talent-section" class="form-control section-switcher" data-container="container-tambah-talent">
                    <option value="c1-perf" selected>C1. Performance 3 Tahun Terakhir</option>
                    <option value="c2-potass">C2. Potential Assessment (POTASS)</option>
                    <option value="c3-hav">C3. HAV 16 Box & Talent Pool</option>
                    <option value="c4-strength">C4. Kekuatan Utama (Key Strength)</option>
                    <option value="c5-risk">C5. Flying Risk Assessment</option>
                    <option value="c6-potass">C6. Riwayat POTASS Assessment</option>
                </select>
            </div>

            {{-- Form C1: Tambah / Input Nilai Performance Appraisal Tahunan --}}
            <form id="form-tambah-c1" class="dynamic-subform" data-section="c1-perf" action="{{ route('karyawan.performance-appraisal.store', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <input type="hidden" name="tab" value="{{ $tab ?? 'talent-snapshot' }}">

                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; gap:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="#000000" class="bi bi-graph-up-arrow" viewBox="0 0 16 16">
                        <path fill-rule="evenodd" d="M0 0h1v15h15v1H0zm10 3.5a.5.5 0 0 1 .5-.5h4a.5.5 0 0 1 .5.5v4a.5.5 0 0 1-1 0V4.707l-4.146 4.147a.5.5 0 0 1-.708 0L7 6.707l-5.146 5.147a.5.5 0 0 1-.708-.708l5.5-5.5a.5.5 0 0 1 .708 0L9.5 7.793 13.293 4H10.5a.5.5 0 0 1-.5-.5"/>
                    </svg>
                    <span>Formulir C1: Tambah Nilai Performance Appraisal Tahunan</span>
                </div>

                <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:6px; padding:10px 14px; font-size:11.5px; color:#0369a1; margin-bottom:14px;">
                    📊 <strong>Sinkronisasi Otomatis:</strong> Nilai yang Anda input akan disimpan ke database riwayat kinerja karyawan, otomatis menjadi bagian dari penilaian 3 tahun terakhir (C1), dan memperbarui baris matriks HAV 16 Box (C3).
                </div>

                @php
                    $suggestedYear = (int)($employee->performanceAppraisals->max('year') ?: 2026) + 1;
                @endphp

                <div class="form-row" style="grid-template-columns: 160px 1fr; gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Tahun Penilaian <span style="color:#ef4444;">*</span></label>
                        <select name="year" id="add-c1-year" class="form-control" required style="font-weight:700;">
                            @for($y = 2035; $y >= 2020; $y--)
                                <option value="{{ $y }}" {{ $y == $suggestedYear ? 'selected' : '' }}>
                                    {{ $y }} (FY{{ substr((string)$y, -2) }})
                                </option>
                            @endfor
                        </select>
                        <small style="color:#64748b; font-size:10.5px; display:block; margin-top:3px;">Pilih tahun evaluasi</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Predikat / Nilai Kinerja <span style="color:#ef4444;">*</span></label>
                        <select name="rating" id="add-c1-rating" class="form-control" required style="font-weight:700;">
                            <option value="S">S – Istimewa (8 Poin)</option>
                            <option value="AS">AS – Amat Sangat Baik (7 Poin)</option>
                            <option value="A" selected>A – Sangat Baik (6 Poin)</option>
                            <option value="B+">B+ – Baik Plus (5 Poin)</option>
                            <option value="B">B – Baik (4 Poin)</option>
                            <option value="C">C – Cukup (2 Poin)</option>
                            <option value="K">K – Kurang (1 Poin)</option>
                        </select>
                        <small style="color:#64748b; font-size:10.5px; display:block; margin-top:3px;">Pilih skala predikat kinerja</small>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan / Keterangan Penilaian</label>
                    <input type="text" name="notes" id="add-c1-notes" class="form-control" placeholder="Contoh: Pencapaian target KPI tahunan 105%, evaluasi Q4 sangat memuaskan...">
                    <small style="color:#64748b; font-size:10.5px; display:block; margin-top:3px;">Opsional</small>
                </div>

                {{-- Ringkasan 3 Tahun Terkini yang Sedang Aktif --}}
                @php
                    if (method_exists($employee, 'getThreeYearPerformances')) {
                        $threeYearsC1 = $employee->getThreeYearPerformances();
                    } else {
                        $perfRowC1 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $employee->nik)->first();
                        $perfColsC1 = \Illuminate\Support\Facades\DB::select('PRAGMA table_info("Performance")');
                        $yrColsC1 = collect($perfColsC1)
                            ->pluck('name')
                            ->filter(fn($c) => preg_match('/^\d{4}$/', (string) $c))
                            ->map(fn($c) => (int) $c)
                            ->sort()
                            ->values();
                        $latest3YrsC1 = $yrColsC1->count() >= 3 ? $yrColsC1->slice(-3)->values() : collect([2024, 2025, 2026]);
                        $threeYearsC1 = $latest3YrsC1->map(function ($yr) use ($perfRowC1) {
                            $col = (string) $yr;
                            $val = $perfRowC1 ? ($perfRowC1->{$col} ?? '-') : '-';
                            return ['year' => $col, 'rating' => ($val !== null && $val !== '') ? $val : '-'];
                        })->all();
                    }
                @endphp
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:14px;">
                    <span style="font-size:11px; font-weight:700; color:#475569; display:block; margin-bottom:6px;">Data 3 Tahun Aktif Saat Ini di Dashboard:</span>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        @foreach($threeYearsC1 as $itemC1)
                            <div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:4px; padding:4px 10px; font-size:11px; display:flex; align-items:center; gap:6px;">
                                <span style="color:#64748b;">{{ $itemC1['year'] }}:</span>
                                <strong style="color:#0b2545;">{{ $itemC1['rating'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Nilai Performance (C1)</button>
                </div>
            </form>

            {{-- Form C2: Tambah / Input Potential Assessment (POTASS) --}}
            <form id="form-tambah-c2" class="dynamic-subform" data-section="c2-potass" style="display:none;" action="{{ route('karyawan.talent-snapshot.potass.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; gap:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="#000000" class="bi bi-bullseye" viewBox="0 0 16 16">
                        <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
                        <path d="M8 13A5 5 0 1 1 8 3a5 5 0 0 1 0 10m0 1A6 6 0 1 0 8 2a6 6 0 0 0 0 12"/>
                        <path d="M8 11a3 3 0 1 1 0-6 3 3 0 0 1 0 6m0 1a4 4 0 1 0 0-8 4 4 0 0 0 0 8"/>
                        <path d="M9.5 8a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/>
                    </svg>
                    <span>Formulir C2: Input Potential Assessment (POTASS)</span>
                </div>

                <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:6px; padding:10px 14px; font-size:11.5px; color:#0369a1; margin-bottom:14px;">
                    🔗 <strong>Terhubung Otomatis dengan C3:</strong> Mengisi data asesmen ini akan langsung memperbarui kartu C2 dan kolom kuadran pada matriks 16 HAV Box (C3).
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:12px;">
                    {{-- Kolom Asesmen Sebelumnya --}}
                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px;">
                        <div style="font-weight:700; font-size:12px; color:#475569; margin-bottom:8px;">ASESMEN SEBELUMNYA (Pembanding)</div>
                        <div class="form-group">
                            <label class="form-label">Periode <span style="color:#ef4444;">*</span></label>
                            @php
                                $addPrevParts = explode('-', $employee->potass_period_prev ?: 'Aug-24');
                                $addPrevM = $addPrevParts[0] ?? 'Aug';
                                $addPrevY = substr($addPrevParts[1] ?? '24', -2);
                            @endphp
                            <div style="display:flex; gap:6px; align-items:center;">
                                <select class="form-control period-month-select" id="add-c2-prev-month" style="flex:1;">
                                    @foreach(['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'] as $m)
                                        <option value="{{ $m }}" {{ $m === $addPrevM ? 'selected' : '' }}>{{ $m }}</option>
                                    @endforeach
                                </select>
                                <span style="color:#94a3b8; font-weight:700;">-</span>
                                <select class="form-control period-year-select" id="add-c2-prev-year" style="width:85px;">
                                    @for($y = 20; $y <= 35; $y++)
                                        @php $yStr = sprintf('%02d', $y); @endphp
                                        <option value="{{ $yStr }}" {{ $yStr === $addPrevY ? 'selected' : '' }}>{{ $yStr }}</option>
                                    @endfor
                                </select>
                            </div>
                            <input type="hidden" name="potass_period_prev" id="add-c2-prev-val" value="{{ $employee->potass_period_prev ?: 'Aug-24' }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Score POTASS <span style="color:#ef4444;">*</span></label>
                            <input type="text" name="potass_score_prev" class="form-control" value="{{ $employee->potass_score_prev ?: '94%' }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Standar Jabatan <span style="color:#ef4444;">*</span></label>
                            <select name="potass_position_prev" class="form-control" required>
                                @php
                                    $curPrevPosAdd = $employee->potass_position_prev ?: 'SECTION HEAD';
                                    $posListAdd = \App\Services\TalentCalculatorService::getPositionStandards();
                                @endphp
                                @foreach($posListAdd as $pos)
                                    <option value="{{ $pos }}" {{ strcasecmp(trim($pos), trim($curPrevPosAdd)) === 0 ? 'selected' : '' }}>{{ $pos }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kategori <span style="color:#ef4444;">*</span></label>
                            <select name="potass_category_prev" class="form-control" required>
                                <option value="High" {{ ($employee->potass_category_prev ?: 'Average') === 'High' ? 'selected' : '' }}>High</option>
                                <option value="Average" {{ ($employee->potass_category_prev ?: 'Average') === 'Average' ? 'selected' : '' }}>Average</option>
                                <option value="Below Average" {{ ($employee->potass_category_prev ?: 'Average') === 'Below Average' ? 'selected' : '' }}>Below Average</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Assessor <span style="color:#ef4444;">*</span></label>
                            <input type="text" name="potass_assessor_prev" class="form-control" value="{{ $employee->potass_assessor_prev ?: 'HR Development' }}" required>
                        </div>
                    </div>

                    {{-- Kolom Asesmen Terakhir --}}
                    <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; padding:12px;">
                        <div style="font-weight:700; font-size:12px; color:#1d4ed8; margin-bottom:8px;">ASESMEN TERAKHIR (Data Baru)</div>
                        <div class="form-group">
                            <label class="form-label">Periode <span style="color:#ef4444;">*</span></label>
                            @php
                                $addLastParts = explode('-', $employee->potass_period_last ?: 'Aug-26');
                                $addLastM = $addLastParts[0] ?? 'Aug';
                                $addLastY = substr($addLastParts[1] ?? '26', -2);
                            @endphp
                            <div style="display:flex; gap:6px; align-items:center;">
                                <select class="form-control period-month-select" id="add-c2-last-month" style="flex:1;">
                                    @foreach(['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'] as $m)
                                        <option value="{{ $m }}" {{ $m === $addLastM ? 'selected' : '' }}>{{ $m }}</option>
                                    @endforeach
                                </select>
                                <span style="color:#94a3b8; font-weight:700;">-</span>
                                <select class="form-control period-year-select" id="add-c2-last-year" style="width:85px;">
                                    @for($y = 20; $y <= 35; $y++)
                                        @php $yStr = sprintf('%02d', $y); @endphp
                                        <option value="{{ $yStr }}" {{ $yStr === $addLastY ? 'selected' : '' }}>{{ $yStr }}</option>
                                    @endfor
                                </select>
                            </div>
                            <input type="hidden" name="potass_period_last" id="add-c2-last-val" value="{{ $employee->potass_period_last ?: 'Aug-26' }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Score POTASS <span style="color:#ef4444;">*</span></label>
                            <input type="text" name="potass_score_last" class="form-control" value="{{ $employee->potass_score_last ?: '106%' }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Standar Jabatan <span style="color:#ef4444;">*</span></label>
                            <select name="potass_position_last" class="form-control" required>
                                @php
                                    $curLastPosAdd = $employee->potass_position_last ?: 'MANAGER';
                                @endphp
                                @foreach($posListAdd as $pos)
                                    <option value="{{ $pos }}" {{ strcasecmp(trim($pos), trim($curLastPosAdd)) === 0 ? 'selected' : '' }}>{{ $pos }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kategori <span style="color:#ef4444;">*</span></label>
                            <select name="potass_category_last" class="form-control" required>
                                <option value="High" {{ ($employee->potass_category_last ?: 'High') === 'High' ? 'selected' : '' }}>High</option>
                                <option value="Average" {{ ($employee->potass_category_last ?: 'High') === 'Average' ? 'selected' : '' }}>Average</option>
                                <option value="Below Average" {{ ($employee->potass_category_last ?: 'High') === 'Below Average' ? 'selected' : '' }}>Below Average</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Assessor <span style="color:#ef4444;">*</span></label>
                            <input type="text" name="potass_assessor_last" class="form-control" value="{{ $employee->potass_assessor_last ?: 'HR Development' }}" required>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Data POTASS (C2)</button>
                </div>
            </form>

            {{-- Form C3: Tambah / Atur HAV 16 Box & Talent Pool --}}
            <form id="form-tambah-c3" class="dynamic-subform" data-section="c3-hav" style="display:none;" action="{{ route('karyawan.talent-snapshot.hav-box.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; gap:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="#000000" class="bi bi-grid-3x3-gap-fill" viewBox="0 0 16 16">
                        <path d="M1 2a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1zM1 7a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1zM1 12a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1zm5 0a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1z"/>
                    </svg>
                    <span>Formulir C3: Atur Posisi HAV 16 Box & Talent Pool</span>
                </div>

                @php
                    $havCalcAdd = method_exists($employee, 'getHavBoxDetails')
                        ? $employee->getHavBoxDetails()
                        : [
                            'active_box_number' => (int) str_replace('Box ', '', $employee->hav_box_current ?? '0'),
                            'box_number' => (int) str_replace('Box ', '', $employee->hav_box_current ?? '0'),
                            'box_label' => $employee->hav_box_current ?? '-',
                            'category' => $employee->hav_box_category ?? '-',
                            'talent_pool' => $employee->talent_pool_status ?? '-',
                            'badge_class' => ($employee->talent_pool_status ?? '') === 'YA' ? 'badge-green' : 'badge-blue',
                        ];
                    $matrixMapAdd = \App\Services\TalentCalculatorService::getHavMatrixMap();
                    $flatBoxesAdd = [];
                    foreach($matrixMapAdd as $rKey => $cols) {
                        foreach($cols as $cKey => $cell) {
                            $flatBoxesAdd[$cell['box']] = $cell;
                        }
                    }
                    ksort($flatBoxesAdd);
                @endphp

                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:6px; padding:10px 14px; margin-bottom:14px; font-size:11.5px; color:#166534;">
                    🎯 <strong>Rekomendasi Rumus HAV (C1 & C6):</strong> {{ $havCalcAdd['box_label'] }} – {{ $havCalcAdd['category'] }} 
                    (Talent Pool: <strong>{{ $havCalcAdd['talent_pool'] }}</strong>)
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Posisi HAV 16 Box <span style="color:#ef4444;">*</span></label>
                        <select name="hav_box_current" id="select-hav-box-add" class="form-control" required>
                            @foreach($flatBoxesAdd as $bNum => $bInfo)
                                <option value="Box {{ $bNum }}" 
                                        data-name="{{ $bInfo['name'] }}" 
                                        data-tp="{{ $bInfo['talent_pool'] }}"
                                        {{ ($employee->hav_box_current ?: $havCalcAdd['box_label']) === 'Box ' . $bNum ? 'selected' : '' }}>
                                    Box {{ $bNum }} – {{ $bInfo['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Talent Pool <span style="color:#ef4444;">*</span></label>
                        <select name="talent_pool_status" id="select-hav-tp-add" class="form-control" required>
                            <option value="YA" {{ ($employee->talent_pool_status ?: $havCalcAdd['talent_pool']) === 'YA' ? 'selected' : '' }}>YA (Masuk Talent Pool)</option>
                            <option value="TIDAK" {{ ($employee->talent_pool_status ?: $havCalcAdd['talent_pool']) === 'TIDAK' ? 'selected' : '' }}>TIDAK</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Label / Kategori Box <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="hav_box_category" id="input-hav-cat-add" class="form-control" value="{{ $employee->hav_box_category ?: $havCalcAdd['category'] }}" required>
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Posisi HAV Box (C3)</button>
                </div>
            </form>

            {{-- Form C4: Tambah Kekuatan Utama --}}
            <form id="form-tambah-c4" class="dynamic-subform" data-section="c4-strength" style="display:none;" action="{{ route('karyawan.key-strength.store', ['nik' => $employee->nik]) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; gap:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="#000000" class="bi bi-star-fill" viewBox="0 0 16 16">
                        <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/>
                    </svg>
                    <span>Formulir C4: Tambah Data Kekuatan Utama</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Kekuatan <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="strength" class="form-control" placeholder="Contoh: Strategic Thinking / Technical Problem Solving" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi Singkat <span style="color:#ef4444;">*</span></label>
                    <textarea name="short_description" class="form-control" rows="2" placeholder="Jelaskan bukti atau manifestasi kekuatan ini..." required></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Sumber Validasi <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="source" class="form-control" placeholder="Contoh: PA, POTASS, Rekomendasi Atasan" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Dokumentasi (Foto / Gambar / PDF)</label>
                    <input type="file" name="documentation" class="form-control" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf">
                    <small style="display:block; color:#64748b; font-size:11px; margin-top:3px;">Format yang didukung: JPG, PNG, WEBP, GIF, PDF (Maksimal 10MB)</small>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Kekuatan Utama (C4)</button>
                </div>
            </form>

            {{-- Form C5: Tambah / Input Flying Risk Assessment --}}
            <form id="form-tambah-c5" class="dynamic-subform" data-section="c5-risk" style="display:none;" action="{{ route('karyawan.talent-snapshot.flying-risk.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; gap:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="#000000" class="bi bi-exclamation-triangle-fill" viewBox="0 0 16 16">
                        <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                    </svg>
                    <span>Formulir C5: Input Flying Risk Assessment (C5flyrisk.png)</span>
                </div>

                @php
                    $riskDetailsAdd = method_exists($employee, 'getFlyingRiskDetails')
                        ? $employee->getFlyingRiskDetails()
                        : [
                            'career_growth' => $employee->career_growth_potential ?? '',
                            'job_market' => $employee->job_market_demand ?? '',
                            'market_demand' => $employee->job_market_demand ?? '',
                            'compensation' => $employee->compensation_competitiveness ?? '',
                            'risk_level' => $employee->flying_risk ?? '-',
                            'badge_class' => $employee->flying_risk_badge_class ?? 'badge-blue',
                            'total_score' => $employee->flying_risk_score ?? '-',
                            'reason' => $employee->flying_risk_reason ?? '-',
                            'interpretation' => $employee->flying_risk_reason ?? '-',
                            'factors' => [],
                        ];
                @endphp

                <div class="form-group">
                    <label class="form-label">1. Factor: Career Growth Potential <span style="color:#ef4444;">*</span></label>
                    <select name="flying_risk_career_growth" id="add-c5-growth" class="form-control c5-factor-select-add" required>
                        <option value="No clear advancement path" data-pts="2" {{ $riskDetailsAdd['career_growth'] === 'No clear advancement path' ? 'selected' : '' }}>
                            No clear advancement path (2 Poin)
                        </option>
                        <option value="Some opportunities, but limited" data-pts="1" {{ $riskDetailsAdd['career_growth'] === 'Some opportunities, but limited' ? 'selected' : '' }}>
                            Some opportunities, but limited (1 Poin)
                        </option>
                        <option value="Clear advancement opportunities" data-pts="0" {{ $riskDetailsAdd['career_growth'] === 'Clear advancement opportunities' ? 'selected' : '' }}>
                            Clear advancement opportunities (0 Poin)
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">2. Factor: Job Market Demand for Role <span style="color:#ef4444;">*</span></label>
                    <select name="flying_risk_job_market" id="add-c5-market" class="form-control c5-factor-select-add" required>
                        <option value="High demand for similar roles in industry" data-pts="2" {{ $riskDetailsAdd['job_market'] === 'High demand for similar roles in industry' ? 'selected' : '' }}>
                            High demand for similar roles in industry (2 Poin)
                        </option>
                        <option value="Moderate demand" data-pts="1" {{ $riskDetailsAdd['job_market'] === 'Moderate demand' ? 'selected' : '' }}>
                            Moderate demand (1 Poin)
                        </option>
                        <option value="Low demand" data-pts="0" {{ $riskDetailsAdd['job_market'] === 'Low demand' ? 'selected' : '' }}>
                            Low demand (0 Poin)
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">3. Factor: Compensation Competitiveness <span style="color:#ef4444;">*</span></label>
                    <select name="flying_risk_compensation" id="add-c5-comp" class="form-control c5-factor-select-add" required>
                        <option value="Below industry standard" data-pts="2" {{ $riskDetailsAdd['compensation'] === 'Below industry standard' ? 'selected' : '' }}>
                            Below industry standard (2 Poin)
                        </option>
                        <option value="At industry standard" data-pts="1" {{ $riskDetailsAdd['compensation'] === 'At industry standard' ? 'selected' : '' }}>
                            At industry standard (1 Poin)
                        </option>
                        <option value="Above industry standard" data-pts="0" {{ $riskDetailsAdd['compensation'] === 'Above industry standard' ? 'selected' : '' }}>
                            Above industry standard (0 Poin)
                        </option>
                    </select>
                </div>

                {{-- Live Flying Risk Preview Box --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px; margin-bottom:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <span style="font-size:11.5px; font-weight:700; color:#334155;">Hasil Perhitungan Otomatis:</span>
                        <span id="add-c5-preview-badge" class="{{ $riskDetailsAdd['badge_class'] }}" style="font-size:11.5px; padding:3px 12px; font-weight:800;">
                            {{ $riskDetailsAdd['risk_level'] }}
                        </span>
                    </div>
                    <div style="font-size:11px; color:#475569; margin-bottom:6px;">
                        Total Skor: <strong id="add-c5-preview-total" style="color:#0b2545; font-size:13px;">{{ $riskDetailsAdd['total_score'] }}</strong> / 6 Poin
                    </div>
                    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:6px; padding:8px 10px; font-size:11px; color:#1e293b; font-style:italic;">
                        <span style="font-weight:700; font-style:normal; color:#475569; display:block; margin-bottom:2px;">Alasan Utama (Interpretasi):</span>
                        "<span id="add-c5-preview-interpretation">{{ $riskDetailsAdd['interpretation'] }}</span>"
                    </div>
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Flying Risk (C5)</button>
                </div>
            </form>

            {{-- Form C6: Tambah Riwayat POTASS dengan 8 Kompetensi Perilaku (C6.xlsx) --}}
            <form id="form-tambah-c6" class="dynamic-subform" data-section="c6-potass" style="display:none;" action="{{ route('karyawan.talent-assessment.store', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; gap:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="#000000" class="bi bi-clock-history" viewBox="0 0 16 16">
                        <path d="M8.515 1.019A7 7 0 0 0 8 1V0a8 8 0 0 1 .589.022zm2.004.45a7 7 0 0 0-.985-.299l.219-.976q.576.129 1.126.342zm1.37.71a7 7 0 0 0-.439-.27l.493-.87a8 8 0 0 1 .979.654l-.615.789a7 7 0 0 0-.418-.302zm1.834 1.79a7 7 0 0 0-.653-.796l.724-.69q.406.429.747.91zm.744 1.352a7 7 0 0 0-.214-.468l.893-.45a8 8 0 0 1 .45 1.088l-.95.313a7 7 0 0 0-.179-.483m.53 2.507a7 7 0 0 0-.1-1.025l.985-.17q.1.58.116 1.17zm-.131 1.538q.05-.254.081-.51l.993.123a8 8 0 0 1-.23 1.155l-.964-.267q.069-.247.12-.501m-.952 2.379q.276-.436.486-.908l.914.405q-.24.54-.555 1.038zm-.964 1.205q.183-.183.35-.378l.758.653a8 8 0 0 1-.401.432z"/>
                        <path d="M8 1a7 7 0 1 0 4.95 11.95l.707.707A8.001 8.001 0 1 1 8 0z"/>
                        <path d="M7.5 3a.5.5 0 0 1 .5.5v5.21l3.248 1.856a.5.5 0 0 1-.496.868l-3.5-2A.5.5 0 0 1 7 9V3.5a.5.5 0 0 1 .5-.5"/>
                    </svg>
                    <span>Formulir C6: Tambah Riwayat POTASS Assessment (C6.xlsx)</span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal / Periode Asesmen <span style="color:#ef4444;">*</span></label>
                        <input type="date" name="assessment_date" id="add-c6-date-val" class="form-control" onclick="this.showPicker && this.showPicker()" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Standar Jabatan <span style="color:#ef4444;">*</span></label>
                        <select name="position_standard" class="form-control" required>
                            <option value="">-- Pilih Standar Jabatan --</option>
                            @foreach(\App\Services\TalentCalculatorService::getPositionStandards() as $pos)
                                <option value="{{ $pos }}" {{ $pos === 'MANAGER' ? 'selected' : '' }}>{{ $pos }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Assessor / Penilai <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="assessor" class="form-control" value="HR Development" required>
                    </div>
                </div>

                {{-- 8 Input Kompetensi Perilaku (Sesuai C6.xlsx) --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin-bottom:14px;">
                    <div style="font-weight:700; color:#0b2545; font-size:12px; margin-bottom:10px; display:flex; justify-content:space-between; align-items:center;">
                        <span>8 Penilaian Kompetensi Perilaku (Bobot Sesuai C6.xlsx):</span>
                        <span style="font-size:11px; color:#64748b; font-weight:400;">Skala nilai: 1 – 5</span>
                    </div>

                    <div style="display:grid; grid-template-columns: repeat(2, 1fr); gap:10px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">1. Vision & Bus. Sense <span style="color:#0284c7; font-weight:700;">(15%)</span></label>
                            <input type="number" step="0.1" min="1" max="5" name="b1_vision_business" class="form-control c6-calc-input-add" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">2. Cust. Focus <span style="color:#0284c7; font-weight:700;">(15%)</span></label>
                            <input type="number" step="0.1" min="1" max="5" name="b2_customer_focus" class="form-control c6-calc-input-add" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">3. Interpers. Skill <span style="color:#0284c7; font-weight:700;">(10%)</span></label>
                            <input type="number" step="0.1" min="1" max="5" name="b3_interpersonal_skill" class="form-control c6-calc-input-add" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">4. Analysis & Judgment <span style="color:#0284c7; font-weight:700;">(10%)</span></label>
                            <input type="number" step="0.1" min="1" max="5" name="b4_analysis_judgment" class="form-control c6-calc-input-add" value="3.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">5. Plan. & Drvg Act. <span style="color:#0284c7; font-weight:700;">(10%)</span></label>
                            <input type="number" step="0.1" min="1" max="5" name="b5_planning_driving" class="form-control c6-calc-input-add" value="3.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">6. Leading & Motivating <span style="color:#0284c7; font-weight:700;">(15%)</span></label>
                            <input type="number" step="0.1" min="1" max="5" name="b6_leading_motivating" class="form-control c6-calc-input-add" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">7. Teamwork <span style="color:#0284c7; font-weight:700;">(10%)</span></label>
                            <input type="number" step="0.1" min="1" max="5" name="b7_teamwork" class="form-control c6-calc-input-add" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">8. Drive, Courg & Integ. <span style="color:#0284c7; font-weight:700;">(15%)</span></label>
                            <input type="number" step="0.1" min="1" max="5" name="b8_drive_courage_integrity" class="form-control c6-calc-input-add" value="4.0" required>
                        </div>
                    </div>
                </div>

                {{-- Live Calculation Preview Box --}}
                <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:12px; margin-bottom:14px;">
                    <div style="font-weight:700; color:#1e40af; font-size:11.5px; margin-bottom:6px;">
                        Hasil Perhitungan Otomatis (C6.xlsx):
                    </div>
                    <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:8px; text-align:center;">
                        <div style="background:#ffffff; border:1px solid #dbeafe; border-radius:6px; padding:6px;">
                            <small style="color:#64748b; font-size:10px; display:block;">Skor Tertimbang</small>
                            <strong id="add-c6-preview-weighted" style="font-size:13px; color:#0b2545;">3.70</strong>
                        </div>
                        <div style="background:#ffffff; border:1px solid #dbeafe; border-radius:6px; padding:6px;">
                            <small style="color:#64748b; font-size:10px; display:block;">Skor POTASS (%)</small>
                            <strong id="add-c6-preview-percentage" style="font-size:13px; color:#16a34a;">74.0%</strong>
                        </div>
                        <div style="background:#ffffff; border:1px solid #dbeafe; border-radius:6px; padding:6px;">
                            <small style="color:#64748b; font-size:10px; display:block;">Kolom HAV</small>
                            <strong id="add-c6-preview-kolom" style="font-size:13px; color:#0284c7;">C3</strong>
                        </div>
                        <div style="background:#ffffff; border:1px solid #dbeafe; border-radius:6px; padding:6px;">
                            <small style="color:#64748b; font-size:10px; display:block;">Kategori</small>
                            <strong id="add-c6-preview-category" style="font-size:13px; color:#16a34a;">High</strong>
                        </div>
                    </div>
                    <div style="font-size:10.5px; color:#1d4ed8; margin-top:8px;">
                        ✨ <em>Hasil ini otomatis disimpan ke riwayat C6, menjadi asesmen terakhir di C2, dan memperbarui kuadran C3 (16 HAV Box).</em>
                    </div>
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:10px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan & Sinkronkan C6 ke C2 & C3</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 1.0 Modal KELOLA & INPUT PERFORMANCE APPRAISAL TAHUNAN --}}
<div id="modal-kelola-performance" class="modal-backdrop" style="z-index: 2500;">
    <div class="modal-card modal-lg" style="box-shadow: 0 25px 60px rgba(0, 0, 0, 0.45); border: 1px solid #cbd5e1;">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                Tambah & Riwayat Data Performance Appraisal
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto;">
            {{-- Form Tambah / Perbarui Nilai Per Tahun --}}
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px; margin-bottom:20px;">
                <div style="font-weight:700; color:#0b2545; font-size:12.5px; margin-bottom:12px; display:flex; align-items:center; gap:6px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Form Input / Perbarui Nilai Performance</span>
                </div>
                
                <form action="{{ route('karyawan.performance-appraisal.store', ['nik' => $employee->nik]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="tab" value="{{ $tab ?? 'talent-snapshot' }}">

                    <div style="display:grid; grid-template-columns: 160px 140px 1fr; gap:12px; align-items:flex-start;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-weight:700;">Tahun <span style="color:#ef4444;">*</span></label>
                            @php
                                $suggestedYear = (int)($employee->performanceAppraisals->max('year') ?: 2026) + 1;
                            @endphp
                            <select name="year" id="input-modal-perf-year" class="form-control" required style="font-weight:700;">
                                @for($y = 2035; $y >= 2020; $y--)
                                    <option value="{{ $y }}" {{ $y == $suggestedYear ? 'selected' : '' }}>
                                        {{ $y }} (FY{{ substr((string)$y, -2) }})
                                    </option>
                                @endfor
                            </select>
                            <small style="color:#64748b; font-size:10.5px; display:block; margin-top:3px;">Pilih tahun penilaian</small>
                        </div>

                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-weight:700;">Nilai / Rating <span style="color:#ef4444;">*</span></label>
                            <select name="rating" id="input-modal-perf-rating" class="form-control" required style="font-weight:700;">
                                @php
                                    $perfRatingsList = ['S', 'AS', 'A', 'B+', 'B', '-', 'C', 'K'];
                                @endphp
                                @foreach($perfRatingsList as $rVal)
                                    <option value="{{ $rVal }}" {{ $rVal === 'A' ? 'selected' : '' }}>{{ $rVal }}</option>
                                @endforeach
                            </select>
                            <small style="color:#64748b; font-size:10.5px; display:block; margin-top:3px;">Pilih predikat kinerja</small>
                        </div>

                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-weight:700;">Catatan / Keterangan Penilaian</label>
                            <input type="text" name="notes" id="input-modal-perf-notes" class="form-control" placeholder="Contoh: Evaluasi tahunan pencapaian target..." value="{{ $employee->performance_notes }}">
                            <small style="color:#64748b; font-size:10.5px; display:block; margin-top:3px;">Opsional</small>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;">
                        <button type="submit" class="btn btn-primary" style="padding:6px 16px; font-size:12px; display:inline-flex; align-items:center; gap:6px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                            <span>Simpan Nilai Tahun Ini</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Riwayat Data yang Tersimpan --}}
            @php
                $appraisals = method_exists($employee, 'performanceAppraisals')
                    ? $employee->performanceAppraisals()->orderBy('year', 'desc')->get()
                    : collect();
                $threeYears = method_exists($employee, 'getThreeYearPerformances')
                    ? $employee->getThreeYearPerformances()
                    : collect([
                        ['year' => '2024', 'rating' => '-'],
                        ['year' => '2025', 'rating' => '-'],
                        ['year' => '2026', 'rating' => '-'],
                    ]);
                $displayedYearList = $threeYears->pluck('year')->toArray();
            @endphp
            <div>
                <div style="font-weight:700; color:#0b2545; font-size:12.5px; margin-bottom:8px; display:flex; justify-content:space-between; align-items:center;">
                    <span>Daftar Riwayat Data Performance ({{ $appraisals->count() }} Tahun)</span>
                    <span style="font-size:11px; font-weight:500; color:#64748b;">
                        Tahun aktif di frontend: 
                        <strong style="color:#0b2545;">{{ implode(', ', $displayedYearList) }}</strong>
                    </span>
                </div>

                <table class="table-custom" style="font-size:11.5px; width:100%;">
                    <thead>
                        <tr style="background:#f1f5f9;">
                            <th style="width:16%;">Tahun</th>
                            <th class="text-center" style="width:14%;">Rating</th>
                            <th class="text-center" style="width:12%;">Skor / Poin</th>
                            <th style="width:20%;">Status</th>
                            <th>Catatan</th>
                            <th class="text-center" style="width:16%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($appraisals as $appr)
                            @php
                                $isDisplayed = in_array($appr->year, $displayedYearList);
                                $pts = \App\Services\TalentCalculatorService::ratingToPoints($appr->rating);
                            @endphp
                            <tr>
                                <td style="font-weight:700; color:#0b2545;">
                                    {{ $appr->year }} <span style="color:#64748b; font-weight:500;">(FY{{ substr((string)$appr->year, -2) }})</span>
                                </td>
                                <td class="text-center">
                                    <span class="{{ $isDisplayed && $appr->year == max($displayedYearList) ? 'badge-green' : 'badge-table-blue' }}" style="padding:2px 8px; font-weight:700; font-size:11px;">
                                        {{ $appr->rating }}
                                    </span>
                                </td>
                                <td class="text-center" style="font-weight:800; color:#0284c7; font-size:12px;">
                                    {{ $pts }}
                                </td>
                                <td>
                                    @if($isDisplayed)
                                        <span style="color:#15803d; font-weight:600; display:inline-flex; align-items:center; gap:4px; font-size:11px;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            Aktif (3 Tahun Terakhir)
                                        </span>
                                    @else
                                        <span style="color:#64748b; font-size:11px;">Arsip Historis</span>
                                    @endif
                                </td>
                                <td style="color:#475569;">
                                    {{ $appr->notes ?: '-' }}
                                </td>
                                <td class="text-center">
                                    <div style="display:flex; justify-content:center; gap:6px;">
                                        <button type="button" class="btn-mini btn-mini-primary" title="Edit tahun ini" 
                                            onclick="prefillPerfModal('{{ $appr->year }}', '{{ $appr->rating }}', '{{ addslashes($appr->notes ?? '') }}')">
                                            Edit
                                        </button>
                                        <form action="{{ route('karyawan.performance-appraisal.destroy', ['nik' => $employee->nik, 'id' => $appr->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data performance tahun {{ $appr->year }}?');" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tab" value="{{ $tab ?? 'profil-individu' }}">
                                            <button type="submit" class="btn-mini btn-mini-danger" title="Hapus tahun ini">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center; padding:16px; color:#64748b;">
                                    Belum ada data performance tersimpan. Silakan isi form di atas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="modal-footer" style="padding:12px 16px;">
            <button type="button" class="btn btn-outline" data-modal-close>Tutup</button>
        </div>
    </div>
</div>

{{-- 1.2 Modal EDIT Talent Snapshot (Mendukung ke-6 Form C1, C2, C3, C4, C5, C6) --}}
<div id="modal-edit-talent-snapshot" class="modal-backdrop">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Data Talent Snapshot
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto;">
            {{-- Dropdown Pilih Bagian yang Ingin Diedit --}}
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian / Form yang Ingin Diedit:
                </label>
                <select id="select-edit-talent-section" class="form-control section-switcher" data-container="container-edit-talent">
                    <option value="edit-c1-perf">C1. Performance – 3 Tahun Terakhir</option>
                    <option value="edit-c2-potass">C2. Potential Assessment – POTASS</option>
                    <option value="edit-c3-hav">C3. HAV 16 Box & Talent Pool</option>
                    <option value="edit-c4-strength">C4. Kekuatan Utama (Key Strengths)</option>
                    <option value="edit-c5-risk">C5. Flying Risk Assessment</option>
                    <option value="edit-c6-history">C6. Riwayat POTASS Assessment</option>
                </select>
            </div>

            {{-- Form C1: Performance 3 Tahun Terakhir Berdasarkan C1.xlsx --}}
            <form id="form-edit-c1" class="dynamic-subform" data-section="edit-c1-perf" action="{{ route('karyawan.talent-snapshot.performance.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <input type="hidden" name="tab" value="{{ $tab ?? 'talent-snapshot' }}">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                    <div style="font-weight:700; color:#0b2545; font-size:12.5px;">Formulir C1: Performance Appraisal 3 Tahun Terakhir</div>
                    <button type="button" class="btn-mini btn-mini-primary" data-modal-target="modal-kelola-performance" style="font-size:11px; display:inline-flex; align-items:center; gap:5px;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah Performance</span>
                    </button>
                </div>

                @php
                    $threeYearItems = method_exists($employee, 'getThreeYearPerformances')
                        ? $employee->getThreeYearPerformances()
                        : [
                            ['label' => '2024', 'year' => '2024', 'rating' => $employee->perf_2024 ?? '-'],
                            ['label' => '2025', 'year' => '2025', 'rating' => $employee->perf_2025 ?? '-'],
                            ['label' => '2026', 'year' => '2026', 'rating' => $employee->perf_2026 ?? '-'],
                        ];
                    $ratingsList = ['S', 'AS', 'A', 'B+', 'B', '-', 'C', 'K'];
                @endphp
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:12px;">
                    @foreach($threeYearItems as $idx => $perfItem)
                        <div class="form-group">
                            <label class="form-label">Tahun {{ $perfItem['label'] }} ({{ $perfItem['year'] }}) <span style="color:#ef4444;">*</span></label>
                            <input type="hidden" name="years[{{ $idx }}]" value="{{ $perfItem['year'] }}">
                            <select name="ratings[{{ $idx }}]" id="input-c1-yr-{{ $perfItem['year'] }}" class="form-control c1-rating-select" required>
                                @foreach($ratingsList as $val)
                                    <option value="{{ $val }}" {{ strtoupper(trim($perfItem['rating'])) === $val ? 'selected' : '' }}>{{ $val }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>

                <input type="hidden" name="performance_current" id="input-c1-current" value="{{ $employee->performance_current ?: 'A' }}">

                {{-- Live C1 Calculation Summary --}}
                <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:12px; margin-bottom:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; background:#ffffff; border:1px solid #dbeafe; border-radius:6px; padding:10px 14px;">
                        <div>
                            <span style="font-size:11px; color:#64748b; display:block;">Jumlah Skor:</span>
                            <strong id="c1-preview-total" style="font-size:16px; color:#0b2545;">17</strong>
                        </div>
                        <div style="text-align:right;">
                            <span style="font-size:11px; color:#64748b; display:block;">Hasil:</span>
                            <span id="c1-preview-baris" class="badge-gold" style="font-size:13px; padding:3px 12px; font-weight:800;">R2</span>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan Hasil Penilaian Kinerja</label>
                    <input type="text" name="performance_notes" class="form-control" value="{{ $employee->performance_notes ?: 'Data berasal dari Hasil Penilaian Kinerja tahunan.' }}">
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Data Performance (C1)</button>
                </div>
            </form>

            {{-- Form C2: Potential Assessment POTASS --}}
            <form id="form-edit-c2" class="dynamic-subform" data-section="edit-c2-potass" style="display:none;" action="{{ route('karyawan.talent-snapshot.potass.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir C2: Perbandingan Potential Assessment (POTASS)</div>
                
                <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:6px; padding:8px 12px; font-size:11px; color:#0369a1; margin-bottom:14px;">
                    🔗 <strong>Terhubung Otomatis dengan C6:</strong> Ketika Anda menambah atau mengedit data riwayat C6 (8 Kompetensi Perilaku), asesmen terakhir pada C2 ini akan terisi otomatis. Anda juga dapat menyuntingnya manual di bawah jika diperlukan.
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:12px;">
                    {{-- Kolom Sebelumnya --}}
                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px;">
                        <div style="font-weight:700; font-size:12px; color:#475569; margin-bottom:8px;">ASESMEN SEBELUMNYA</div>
                        <div class="form-group">
                            <label class="form-label">Periode</label>
                            @php
                                $prevParts = explode('-', $employee->potass_period_prev ?: 'Aug-24');
                                $prevM = $prevParts[0] ?? 'Aug';
                                $prevY = substr($prevParts[1] ?? '24', -2);
                            @endphp
                            <div style="display:flex; gap:6px; align-items:center;">
                                <select class="form-control period-month-select" id="edit-c2-prev-month" style="flex:1;">
                                    @foreach(['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'] as $m)
                                        <option value="{{ $m }}" {{ $m === $prevM ? 'selected' : '' }}>{{ $m }}</option>
                                    @endforeach
                                </select>
                                <span style="color:#94a3b8; font-weight:700;">-</span>
                                <select class="form-control period-year-select" id="edit-c2-prev-year" style="width:85px;">
                                    @for($y = 20; $y <= 35; $y++)
                                        @php $yStr = sprintf('%02d', $y); @endphp
                                        <option value="{{ $yStr }}" {{ $yStr === $prevY ? 'selected' : '' }}>{{ $yStr }}</option>
                                    @endfor
                                </select>
                            </div>
                            <input type="hidden" name="potass_period_prev" id="edit-c2-prev-val" value="{{ $employee->potass_period_prev ?: 'Aug-24' }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Score POTASS</label>
                            <input type="text" name="potass_score_prev" class="form-control" value="{{ $employee->potass_score_prev ?: '94%' }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Standar Jabatan</label>
                            <select name="potass_position_prev" class="form-control" required>
                                @php
                                    $curPrevPos = $employee->potass_position_prev ?: 'SECTION HEAD';
                                    $posList = \App\Services\TalentCalculatorService::getPositionStandards();
                                    $hasMatchPrev = false;
                                    foreach($posList as $p) {
                                        if (strcasecmp(trim($p), trim($curPrevPos)) === 0) {
                                            $hasMatchPrev = true;
                                            break;
                                        }
                                    }
                                @endphp
                                @if(!$hasMatchPrev && $curPrevPos)
                                    <option value="{{ $curPrevPos }}" selected>{{ $curPrevPos }}</option>
                                @endif
                                @foreach($posList as $pos)
                                    <option value="{{ $pos }}" {{ strcasecmp(trim($pos), trim($curPrevPos)) === 0 ? 'selected' : '' }}>{{ $pos }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kategori</label>
                            <input type="text" name="potass_category_prev" class="form-control" value="{{ $employee->potass_category_prev ?: 'Average' }}" readonly style="background:#f1f5f9; cursor:not-allowed;" title="Kategori otomatis dihitung dari Score POTASS">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Assessor</label>
                            <input type="text" name="potass_assessor_prev" class="form-control" value="{{ $employee->potass_assessor_prev ?: 'HR Development' }}" required>
                        </div>
                    </div>

                    {{-- Kolom Terakhir --}}
                    <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; padding:12px;">
                        <div style="font-weight:700; font-size:12px; color:#1d4ed8; margin-bottom:8px;">ASESMEN TERAKHIR (Hasil dari C6)</div>
                        <div class="form-group">
                            <label class="form-label">Periode</label>
                            @php
                                $lastParts = explode('-', $employee->potass_period_last ?: 'Aug-26');
                                $lastM = $lastParts[0] ?? 'Aug';
                                $lastY = substr($lastParts[1] ?? '26', -2);
                            @endphp
                            <div style="display:flex; gap:6px; align-items:center;">
                                <select class="form-control period-month-select" id="edit-c2-last-month" style="flex:1;">
                                    @foreach(['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'] as $m)
                                        <option value="{{ $m }}" {{ $m === $lastM ? 'selected' : '' }}>{{ $m }}</option>
                                    @endforeach
                                </select>
                                <span style="color:#94a3b8; font-weight:700;">-</span>
                                <select class="form-control period-year-select" id="edit-c2-last-year" style="width:85px;">
                                    @for($y = 20; $y <= 35; $y++)
                                        @php $yStr = sprintf('%02d', $y); @endphp
                                        <option value="{{ $yStr }}" {{ $yStr === $lastY ? 'selected' : '' }}>{{ $yStr }}</option>
                                    @endfor
                                </select>
                            </div>
                            <input type="hidden" name="potass_period_last" id="edit-c2-last-val" value="{{ $employee->potass_period_last ?: 'Aug-26' }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Score POTASS</label>
                            <input type="text" name="potass_score_last" class="form-control" value="{{ $employee->potass_score_last ?: '106%' }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Standar Jabatan</label>
                            <select name="potass_position_last" class="form-control" required>
                                @php
                                    $curLastPos = $employee->potass_position_last ?: 'MANAGER';
                                    $posList = \App\Services\TalentCalculatorService::getPositionStandards();
                                    $hasMatchLast = false;
                                    foreach($posList as $p) {
                                        if (strcasecmp(trim($p), trim($curLastPos)) === 0) {
                                            $hasMatchLast = true;
                                            break;
                                        }
                                    }
                                @endphp
                                @if(!$hasMatchLast && $curLastPos)
                                    <option value="{{ $curLastPos }}" selected>{{ $curLastPos }}</option>
                                @endif
                                @foreach($posList as $pos)
                                    <option value="{{ $pos }}" {{ strcasecmp(trim($pos), trim($curLastPos)) === 0 ? 'selected' : '' }}>{{ $pos }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kategori</label>
                            <input type="text" name="potass_category_last" class="form-control" value="{{ $employee->potass_category_last ?: 'High' }}" readonly style="background:#f1f5f9; cursor:not-allowed;" title="Kategori otomatis dihitung dari Score POTASS">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Assessor</label>
                            <input type="text" name="potass_assessor_last" class="form-control" value="{{ $employee->potass_assessor_last ?: 'HR Development' }}" required>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Data POTASS (C2)</button>
                </div>
            </form>

            {{-- Form C3: HAV 16 Box & Talent Pool --}}
            <form id="form-edit-c3" class="dynamic-subform" data-section="edit-c3-hav" style="display:none;" action="{{ route('karyawan.talent-snapshot.hav-box.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir C3: HAV 16 Box & Status Talent Pool</div>
                
                @php
                    $havCalc = method_exists($employee, 'getHavBoxDetails')
                        ? $employee->getHavBoxDetails()
                        : [
                            'active_box_number' => (int) str_replace('Box ', '', $employee->hav_box_current ?? '0'),
                            'box_number' => (int) str_replace('Box ', '', $employee->hav_box_current ?? '0'),
                            'box_label' => $employee->hav_box_current ?? '-',
                            'category' => $employee->hav_box_category ?? '-',
                            'talent_pool' => $employee->talent_pool_status ?? '-',
                            'badge_class' => ($employee->talent_pool_status ?? '') === 'YA' ? 'badge-green' : 'badge-blue',
                        ];
                    $matrixMap = \App\Services\TalentCalculatorService::getHavMatrixMap();
                    $flatBoxes = [];
                    foreach($matrixMap as $rKey => $cols) {
                        foreach($cols as $cKey => $cell) {
                            $flatBoxes[$cell['box']] = $cell;
                        }
                    }
                    ksort($flatBoxes);
                @endphp
                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:6px; padding:10px 14px; margin-bottom:14px; font-size:11.5px; color:#166534;">
                    🎯 <strong>Rekomendasi Rumus HAV (C1 & C6):</strong> {{ $havCalc['box_label'] }} – {{ $havCalc['category'] }} 
                    (Talent Pool: <strong>{{ $havCalc['talent_pool'] }}</strong>)
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Posisi HAV 16 Box <span style="color:#ef4444;">*</span></label>
                        <select name="hav_box_current" id="select-hav-box-edit" class="form-control" required>
                            @foreach($flatBoxes as $bNum => $bInfo)
                                <option value="Box {{ $bNum }}" 
                                        data-name="{{ $bInfo['name'] }}" 
                                        data-tp="{{ $bInfo['talent_pool'] }}"
                                        {{ ($employee->hav_box_current ?: $havCalc['box_label']) === 'Box ' . $bNum ? 'selected' : '' }}>
                                    Box {{ $bNum }} – {{ $bInfo['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Talent Pool <span style="color:#ef4444;">*</span></label>
                        <select name="talent_pool_status" id="select-hav-tp-edit" class="form-control" required>
                            <option value="YA" {{ ($employee->talent_pool_status ?: $havCalc['talent_pool']) === 'YA' ? 'selected' : '' }}>YA (Masuk Talent Pool)</option>
                            <option value="TIDAK" {{ ($employee->talent_pool_status ?: $havCalc['talent_pool']) === 'TIDAK' ? 'selected' : '' }}>TIDAK</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Label / Kategori Box <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="hav_box_category" id="input-hav-cat-edit" class="form-control" value="{{ $employee->hav_box_category ?: $havCalc['category'] }}" required>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Data HAV Box (C3)</button>
                </div>
            </form>

            {{-- Form C4: Edit Kekuatan Utama (Pilih item yang diedit) --}}
            <form id="form-edit-c4" class="dynamic-subform" data-section="edit-c4-strength" style="display:none;" action="" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir C4: Edit Data Kekuatan Utama</div>
                <div class="form-group">
                    <label class="form-label">Pilih Kekuatan yang Ingin Diedit:</label>
                    <select id="select-edit-c4-item" class="form-control">
                        @foreach($employee->keyStrengths as $st)
                            <option value="{{ $st->id }}" 
                                    data-strength="{{ $st->strength }}" 
                                    data-desc="{{ $st->short_description }}" 
                                    data-source="{{ $st->source }}"
                                    data-doc="{{ $st->documentation ?? '' }}"
                                    data-doc-url="{{ $st->documentation ? asset($st->documentation) : '' }}"
                                    data-doc-ext="{{ $st->file_extension ?? '' }}">
                                #{{ $st->order_no }} - {{ $st->strength }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Kekuatan <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit-c4-strength" name="strength" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi Singkat <span style="color:#ef4444;">*</span></label>
                    <textarea id="edit-c4-desc" name="short_description" class="form-control" rows="2" required></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Sumber Validasi <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit-c4-source" name="source" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Dokumentasi (Foto / Gambar / PDF)</label>
                    <div id="edit-c4-doc-current-wrap" style="margin-bottom:8px; display:none; padding:8px 10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px;">
                        <div style="font-size:11px; color:#64748b; margin-bottom:4px; font-weight:600;">File dokumentasi saat ini:</div>
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                            <a id="edit-c4-doc-link" href="#" target="_blank" style="font-size:12px; color:#2563eb; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">
                                <span>Lihat Dokumen</span>
                            </a>
                            <label style="font-size:11px; color:#dc2626; margin:0; display:inline-flex; align-items:center; gap:4px; cursor:pointer;">
                                <input type="checkbox" name="remove_documentation" id="edit-c4-remove-doc" value="1">
                                <span>Hapus File</span>
                            </label>
                        </div>
                    </div>
                    <input type="file" id="edit-c4-doc" name="documentation" class="form-control" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf">
                    <small style="display:block; color:#64748b; font-size:11px; margin-top:3px;">Biarkan kosong jika tidak ingin mengubah dokumentasi. Format: JPG, PNG, WEBP, GIF, PDF (Maks. 10MB)</small>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px; display:flex; justify-content:space-between; align-items:center;">
                    <button type="button" id="btn-delete-c4-from-edit" class="btn btn-danger" style="background:#dc2626; color:#ffffff; font-size:12px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px; border:none; border-radius:6px; cursor:pointer;" title="Hapus item kekuatan yang dipilih">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        <span>Hapus Kekuatan Ini</span>
                    </button>
                    <div style="display:flex; gap:8px;">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-primary">Perbarui Kekuatan Utama (C4)</button>
                    </div>
                </div>
            </form>

            {{-- Hidden Form Delete C4 Direct from Edit --}}
            <form id="form-delete-c4-direct" method="POST" style="display:none;">
                @csrf
                @method('DELETE')
            </form>

            {{-- Form C5: Flying Risk Assessment Berdasarkan C5flyrisk.png --}}
            <form id="form-edit-c5" class="dynamic-subform" data-section="edit-c5-risk" style="display:none;" action="{{ route('karyawan.talent-snapshot.flying-risk.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir C5: Flying Risk Assessment (C5flyrisk.png)</div>
                
                @php
                    $riskDetails = method_exists($employee, 'getFlyingRiskDetails')
                        ? $employee->getFlyingRiskDetails()
                        : [
                            'career_growth' => $employee->career_growth_potential ?? '',
                            'job_market' => $employee->job_market_demand ?? '',
                            'market_demand' => $employee->job_market_demand ?? '',
                            'compensation' => $employee->compensation_competitiveness ?? '',
                            'risk_level' => $employee->flying_risk ?? '-',
                            'badge_class' => $employee->flying_risk_badge_class ?? 'badge-blue',
                            'total_score' => $employee->flying_risk_score ?? '-',
                            'reason' => $employee->flying_risk_reason ?? '-',
                            'interpretation' => $employee->flying_risk_reason ?? '-',
                            'factors' => [],
                        ];
                @endphp

                <div class="form-group">
                    <label class="form-label">1. Factor: Career Growth Potential <span style="color:#ef4444;">*</span></label>
                    <select name="flying_risk_career_growth" id="edit-c5-growth" class="form-control c5-factor-select" required>
                        <option value="No clear advancement path" data-pts="2" {{ $riskDetails['career_growth'] === 'No clear advancement path' ? 'selected' : '' }}>
                            No clear advancement path (2 Poin)
                        </option>
                        <option value="Some opportunities, but limited" data-pts="1" {{ $riskDetails['career_growth'] === 'Some opportunities, but limited' ? 'selected' : '' }}>
                            Some opportunities, but limited (1 Poin)
                        </option>
                        <option value="Clear advancement opportunities" data-pts="0" {{ $riskDetails['career_growth'] === 'Clear advancement opportunities' ? 'selected' : '' }}>
                            Clear advancement opportunities (0 Poin)
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">2. Factor: Job Market Demand for Role <span style="color:#ef4444;">*</span></label>
                    <select name="flying_risk_job_market" id="edit-c5-market" class="form-control c5-factor-select" required>
                        <option value="High demand for similar roles in industry" data-pts="2" {{ $riskDetails['job_market'] === 'High demand for similar roles in industry' ? 'selected' : '' }}>
                            High demand for similar roles in industry (2 Poin)
                        </option>
                        <option value="Moderate demand" data-pts="1" {{ $riskDetails['job_market'] === 'Moderate demand' ? 'selected' : '' }}>
                            Moderate demand (1 Poin)
                        </option>
                        <option value="Low demand" data-pts="0" {{ $riskDetails['job_market'] === 'Low demand' ? 'selected' : '' }}>
                            Low demand (0 Poin)
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">3. Factor: Compensation Competitiveness <span style="color:#ef4444;">*</span></label>
                    <select name="flying_risk_compensation" id="edit-c5-comp" class="form-control c5-factor-select" required>
                        <option value="Below industry standard" data-pts="2" {{ $riskDetails['compensation'] === 'Below industry standard' ? 'selected' : '' }}>
                            Below industry standard (2 Poin)
                        </option>
                        <option value="At industry standard" data-pts="1" {{ $riskDetails['compensation'] === 'At industry standard' ? 'selected' : '' }}>
                            At industry standard (1 Poin)
                        </option>
                        <option value="Above industry standard" data-pts="0" {{ $riskDetails['compensation'] === 'Above industry standard' ? 'selected' : '' }}>
                            Above industry standard (0 Poin)
                        </option>
                    </select>
                </div>

                {{-- Live Flying Risk Preview Box --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px; margin-bottom:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <span style="font-size:11.5px; font-weight:700; color:#334155;">Hasil Perhitungan Otomatis:</span>
                        <span id="c5-preview-badge" class="{{ $riskDetails['badge_class'] }}" style="font-size:11.5px; padding:3px 12px; font-weight:800;">
                            {{ $riskDetails['risk_level'] }}
                        </span>
                    </div>
                    <div style="font-size:11px; color:#475569; margin-bottom:6px;">
                        Total Skor: <strong id="c5-preview-total" style="color:#0b2545; font-size:13px;">{{ $riskDetails['total_score'] }}</strong> / 6 Poin
                    </div>
                    <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:6px; padding:8px 10px; font-size:11px; color:#1e293b; font-style:italic;">
                        <span style="font-weight:700; font-style:normal; color:#475569; display:block; margin-bottom:2px;">Alasan Utama (Interpretasi):</span>
                        "<span id="c5-preview-interpretation">{{ $riskDetails['interpretation'] }}</span>"
                    </div>
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Flying Risk (C5)</button>
                </div>
            </form>

            {{-- Form C6: Edit Riwayat POTASS dengan 8 Kompetensi Perilaku --}}
            <form id="form-edit-c6" class="dynamic-subform" data-section="edit-c6-history" style="display:none;" action="" method="POST">
                @csrf
                @method('PUT')
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir C6: Edit Riwayat POTASS Assessment (C6.xlsx)</div>
                <div class="form-group">
                    <label class="form-label">Pilih Baris Riwayat yang Ingin Diedit:</label>
                    <select id="select-edit-c6-item" class="form-control">
                        @foreach(method_exists($employee, 'getSortedTalentAssessments') ? $employee->getSortedTalentAssessments() : ($employee->talentAssessments ?? collect()) as $ta)
                            <option value="{{ $ta->id }}" 
                                    data-date="{{ $ta->assessment_date }}" 
                                    data-pos="{{ $ta->position_standard }}" 
                                    data-score="{{ $ta->potass_score }}" 
                                    data-cat="{{ $ta->category }}" 
                                    data-assessor="{{ $ta->assessor }}"
                                    data-b1="{{ $ta->b1_vision_business ?? 4.0 }}"
                                    data-b2="{{ $ta->b2_customer_focus ?? 4.0 }}"
                                    data-b3="{{ $ta->b3_interpersonal_skill ?? 4.0 }}"
                                    data-b4="{{ $ta->b4_analysis_judgment ?? 3.0 }}"
                                    data-b5="{{ $ta->b5_planning_driving ?? 3.0 }}"
                                    data-b6="{{ $ta->b6_leading_motivating ?? 4.0 }}"
                                    data-b7="{{ $ta->b7_teamwork ?? 4.0 }}"
                                    data-b8="{{ $ta->b8_drive_courage_integrity ?? 4.0 }}">
                                {{ $ta->assessment_date }} - {{ $ta->position_standard }} ({{ $ta->potass_score }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Asesmen <span style="color:#ef4444;">*</span></label>
                        <input type="date" id="edit-c6-date" name="assessment_date" class="form-control" onclick="this.showPicker && this.showPicker()" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Standar Jabatan <span style="color:#ef4444;">*</span></label>
                        <select id="edit-c6-pos" name="position_standard" class="form-control" required>
                            <option value="">-- Pilih Standar Jabatan --</option>
                            @foreach(\App\Services\TalentCalculatorService::getPositionStandards() as $pos)
                                <option value="{{ $pos }}">{{ $pos }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Assessor <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-c6-assessor" name="assessor" class="form-control" required>
                    </div>
                </div>

                {{-- 8 Input Kompetensi Perilaku --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px; margin-bottom:12px;">
                    <div style="font-weight:700; color:#0b2545; font-size:11.5px; margin-bottom:8px;">
                        8 Penilaian Kompetensi Perilaku (Bobot Sesuai C6.xlsx):
                    </div>
                    <div style="display:grid; grid-template-columns: repeat(2, 1fr); gap:10px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">1. Vision & Bus. Sense (15%)</label>
                            <input type="number" step="0.1" min="1" max="5" id="edit-c6-b1" name="b1_vision_business" class="form-control c6-calc-input-edit" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">2. Cust. Focus (15%)</label>
                            <input type="number" step="0.1" min="1" max="5" id="edit-c6-b2" name="b2_customer_focus" class="form-control c6-calc-input-edit" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">3. Interpers. Skill (10%)</label>
                            <input type="number" step="0.1" min="1" max="5" id="edit-c6-b3" name="b3_interpersonal_skill" class="form-control c6-calc-input-edit" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">4. Analysis & Judgment (10%)</label>
                            <input type="number" step="0.1" min="1" max="5" id="edit-c6-b4" name="b4_analysis_judgment" class="form-control c6-calc-input-edit" value="3.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">5. Plan. & Drvg Act. (10%)</label>
                            <input type="number" step="0.1" min="1" max="5" id="edit-c6-b5" name="b5_planning_driving" class="form-control c6-calc-input-edit" value="3.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">6. Leading & Motivating (15%)</label>
                            <input type="number" step="0.1" min="1" max="5" id="edit-c6-b6" name="b6_leading_motivating" class="form-control c6-calc-input-edit" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">7. Teamwork (10%)</label>
                            <input type="number" step="0.1" min="1" max="5" id="edit-c6-b7" name="b7_teamwork" class="form-control c6-calc-input-edit" value="4.0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11px;">8. Drive, Courg & Integ. (15%)</label>
                            <input type="number" step="0.1" min="1" max="5" id="edit-c6-b8" name="b8_drive_courage_integrity" class="form-control c6-calc-input-edit" value="4.0" required>
                        </div>
                    </div>
                </div>

                {{-- Live Edit C6 Calculation Box --}}
                <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:12px; margin-bottom:14px;">
                    <div style="font-weight:700; color:#1e40af; font-size:11.5px; margin-bottom:6px;">
                        Hasil Perhitungan Otomatis:
                    </div>
                    <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:8px; text-align:center;">
                        <div style="background:#ffffff; border:1px solid #dbeafe; border-radius:6px; padding:6px;">
                            <small style="color:#64748b; font-size:10px; display:block;">Skor Tertimbang</small>
                            <strong id="edit-c6-preview-weighted" style="font-size:13px; color:#0b2545;">3.70</strong>
                        </div>
                        <div style="background:#ffffff; border:1px solid #dbeafe; border-radius:6px; padding:6px;">
                            <small style="color:#64748b; font-size:10px; display:block;">Skor POTASS (%)</small>
                            <strong id="edit-c6-preview-percentage" style="font-size:13px; color:#16a34a;">74.0%</strong>
                        </div>
                        <div style="background:#ffffff; border:1px solid #dbeafe; border-radius:6px; padding:6px;">
                            <small style="color:#64748b; font-size:10px; display:block;">Kolom HAV</small>
                            <strong id="edit-c6-preview-kolom" style="font-size:13px; color:#0284c7;">C3</strong>
                        </div>
                        <div style="background:#ffffff; border:1px solid #dbeafe; border-radius:6px; padding:6px;">
                            <small style="color:#64748b; font-size:10px; display:block;">Kategori</small>
                            <strong id="edit-c6-preview-category" style="font-size:13px; color:#16a34a;">High</strong>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px; display:flex; justify-content:space-between; align-items:center;">
                    <button type="button" id="btn-delete-c6-from-edit" class="btn btn-danger" style="background:#dc2626; color:#ffffff; font-size:12px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px; border:none; border-radius:6px; cursor:pointer;" title="Hapus riwayat asesmen yang dipilih">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        <span>Hapus Riwayat Ini</span>
                    </button>
                    <div style="display:flex; gap:8px;">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-primary">Perbarui & Sinkronkan C6 ke C2 & C3</button>
                    </div>
                </div>
            </form>

            {{-- Hidden Form Delete C6 Direct from Edit --}}
            <form id="form-delete-c6-direct" method="POST" style="display:none;">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</div>

{{-- 1.3 Modal HAPUS Talent Snapshot (Pilihan C4 atau C6) --}}
<div id="modal-hapus-talent-snapshot" class="modal-backdrop">
    <div class="modal-card" style="max-width:480px;">
        <div class="modal-header" style="background:#b91c1c;">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                Hapus Data Talent Snapshot
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body">
            {{-- Pilihan Bagian yang Ingin Dihapus --}}
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian yang Ingin Dihapus:
                </label>
                <select id="select-hapus-talent-section" class="form-control section-switcher" data-container="container-hapus-talent">
                    <option value="del-c4-strength">C4. Kekuatan Utama</option>
                    <option value="del-c6-history">C6. Riwayat POTASS Assessment</option>
                </select>
            </div>

            {{-- Form Hapus C4 --}}
            <form id="form-hapus-c4" class="dynamic-subform" data-section="del-c4-strength" action="" method="POST">
                @csrf
                @method('DELETE')
                <div class="form-group">
                    <label class="form-label">Pilih Data Kekuatan Utama yang Akan Dihapus:</label>
                    <select id="select-del-c4-item" class="form-control">
                        @foreach($employee->keyStrengths as $st)
                            <option value="{{ $st->id }}">
                                #{{ $st->order_no }} - {{ $st->strength }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:10px;">
                    Perhatian: Data kekuatan utama yang dihapus tidak dapat dipulihkan.
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger-outline" style="background:#dc2626; color:#ffffff; border-color:#dc2626;">Hapus Kekuatan Ini</button>
                </div>
            </form>

            {{-- Form Hapus C6 --}}
            <form id="form-hapus-c6" class="dynamic-subform" data-section="del-c6-history" style="display:none;" action="" method="POST">
                @csrf
                @method('DELETE')
                <div class="form-group">
                    <label class="form-label">Pilih Riwayat POTASS yang Akan Dihapus:</label>
                    <select id="select-del-c6-item" class="form-control">
                        @foreach(method_exists($employee, 'getSortedTalentAssessments') ? $employee->getSortedTalentAssessments() : ($employee->talentAssessments ?? collect()) as $ta)
                            <option value="{{ $ta->id }}">
                                {{ $ta->assessment_date }} - {{ $ta->position_standard }} ({{ $ta->potass_score }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:10px;">
                    Perhatian: Data asesmen yang dihapus tidak dapat dipulihkan.
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger-outline" style="background:#dc2626; color:#ffffff; border-color:#dc2626;">Hapus Asesmen Ini</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 1.4 Modal Riwayat Assessment POTASS (Viewer) --}}
<div id="modal-riwayat-assessment" class="modal-backdrop">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                Histori Riwayat Assessment POTASS – {{ $employee->name }}
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <table class="table-custom text-center">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Standar Jabatan</th>
                        <th>Score POTASS</th>
                        <th>Kategori</th>
                        <th>Assessor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(method_exists($employee, 'getSortedTalentAssessments') ? $employee->getSortedTalentAssessments() : ($employee->talentAssessments ?? collect()) as $ta)
                        <tr>
                            @php
                                $histDate = trim((string)($ta->assessment_date ?? ''));
                                if ($histDate !== '' && $histDate !== '-') {
                                    try {
                                        $histDate = \Carbon\Carbon::parse($histDate)->format('d F Y');
                                    } catch (\Throwable $e) {}
                                } else {
                                    $histDate = '-';
                                }
                            @endphp
                            <td style="font-weight:600; white-space:nowrap;">{{ $histDate }}</td>
                            <td>{{ $ta->position_standard }}</td>
                            <td class="{{ (int)$ta->potass_score >= 100 ? 'text-success text-bold' : '' }}">{{ $ta->potass_score }}</td>
                            <td>
                                @if($ta->category === 'High')
                                    <span class="badge-table-green">High</span>
                                @elseif($ta->category === 'Below Average')
                                    <span class="badge-table-red">Below Average</span>
                                @else
                                    <span class="badge-table-blue">Average</span>
                                @endif
                            </td>
                            <td>{{ $ta->assessor }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-modal-close>Tutup</button>
        </div>
    </div>
</div>

{{-- =========================================================================
     MODAL GRUP 2: INDIVIDUAL CAREER PLAN (ICP) (D1 & D2)
   ========================================================================= --}}

{{-- 2.1 Modal Tambah ICP (D1 Arah Karir atau D2 Job Class Plan) --}}
<div id="modal-tambah-icp" class="modal-backdrop">
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Data Individual Career Plan (ICP)
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body">
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian ICP yang Ingin Ditambah / Diatur:
                </label>
                <select id="select-tambah-icp-section" class="form-control section-switcher" data-container="container-tambah-icp">
                    <option value="d2-plan">D2. Rencana Job Class & Grade (Proyeksi)</option>
                    <option value="d1-career">D1. Arah Karir & Posisi Target</option>
                </select>
            </div>

            {{-- Form D2: Tambah Rencana Job Class --}}
            <form id="form-tambah-d2" class="dynamic-subform" data-section="d2-plan" action="{{ route('karyawan.job-class-plan.store', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tahun Rencana <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="plan_year" class="form-control" placeholder="Contoh: 2029" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Usia Proyeksi <span style="color:#ef4444;">*</span></label>
                        <input type="number" name="projected_age" class="form-control" placeholder="Contoh: 44" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Job Class <span style="color:#ef4444;">*</span></label>
                        <select name="job_class" id="add-d2-jobclass" class="form-control select-jobclass" required>
                            <option value="">-- Pilih Job Class --</option>
                            @foreach(\App\Services\TalentCalculatorService::getJobClassList() as $kj)
                                <option value="{{ $kj }}">{{ $kj }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Grade <span style="color:#ef4444;">*</span></label>
                        <select name="grade" id="add-d2-grade" class="form-control select-grade" required>
                            <option value="">-- Pilih Grade --</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Jenis Perubahan <span style="color:#ef4444;">*</span></label>
                    <select name="change_type" class="form-control" required>
                        <option value="Kenaikan Pangkat Reguler">Kenaikan Pangkat Reguler</option>
                        <option value="Promosi">Promosi</option>
                        <option value="Saat Ini">Saat Ini</option>
                        <option value="Rotasi">Rotasi</option>
                        <option value="Pensiun">Pensiun</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Target Jabatan</label>
                        <input type="text" name="target_position" class="form-control" placeholder="Contoh: Engineering Manager">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Departemen / Fungsi</label>
                        <input type="text" name="target_department" class="form-control" placeholder="Contoh: Manufacturing Engineering">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="notes" class="form-control" placeholder="Keterangan tambahan rencana karir">
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Rencana Job Class (D2)</button>
                </div>
            </form>

            {{-- Form D1: Tambah / Atur Arah Karir --}}
            <form id="form-tambah-d1" class="dynamic-subform" data-section="d1-career" style="display:none;" action="{{ route('karyawan.career-path.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label">Pilihan Jalur Karir <span style="color:#ef4444;">*</span></label>
                    <select name="career_path_choice" class="form-control" required>
                        <option value="Managerial" {{ ($employee->career_path_choice ?: 'Managerial') === 'Managerial' ? 'selected' : '' }}>Managerial (Jalur Struktural/Manajemen)</option>
                        <option value="Specialist" {{ $employee->career_path_choice === 'Specialist' ? 'selected' : '' }}>Specialist (Jalur Fungsional/Ahli)</option>
                        <option value="Cross Function" {{ $employee->career_path_choice === 'Cross Function' ? 'selected' : '' }}>Cross Function (Lintas Fungsi)</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Posisi Target Akhir <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="target_position_title" class="form-control" value="{{ $employee->target_position_title ?: 'Engineering Manager' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Job Class & Grade Target <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="target_job_class_grade" class="form-control" value="{{ $employee->target_job_class_grade ?: 'JC5 / G5-1' }}" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jangka Waktu Pencapaian <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="target_timeframe" class="form-control" value="{{ $employee->target_timeframe ?? '-' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tingkat Kesiapan <span style="color:#ef4444;">*</span></label>
                        <select name="target_readiness" class="form-control" required>
                            <option value="Siap Sekarang">Siap Sekarang</option>
                            <option value="1–2 Tahun">1–2 Tahun</option>
                            <option value="3–5 Tahun" selected>3–5 Tahun</option>
                            <option value=">5 Tahun">>5 Tahun</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Arah Karir (D1)</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 2.2 Modal Edit ICP (Pilihan D1 atau D2) --}}
<div id="modal-edit-icp" class="modal-backdrop">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Individual Career Plan (ICP)
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto;">
            {{-- Pilihan Bagian yang Ingin Diedit --}}
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian yang Ingin Diedit:
                </label>
                <select id="select-edit-icp-section" class="form-control section-switcher" data-container="container-edit-icp">
                    <option value="edit-d1-plan">D1. Informasi Arah Karir</option>
                    <option value="edit-d2-jobclass">D2. Rencana Job Class & Grade</option>
                </select>
            </div>

            {{-- Form D1: Informasi Arah Karir --}}
            <form id="form-edit-d1" class="dynamic-subform" data-section="edit-d1-plan" action="{{ route('karyawan.career-plan.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir D1: Informasi Arah Karir</div>
                <div class="form-group">
                    <label class="form-label">Area yang Diminati Karyawan <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="interested_area" class="form-control" value="{{ $employee->careerPlan->interested_area ?? '' }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Jalur Karir yang Direkomendasikan <span style="color:#ef4444;">*</span></label>
                    <select name="recommended_career_path" class="form-control" required>
                        <option value="Managerial" {{ ($employee->careerPlan->recommended_career_path ?? '') === 'Managerial' ? 'selected' : '' }}>Managerial</option>
                        <option value="Specialist" {{ ($employee->careerPlan->recommended_career_path ?? '') === 'Specialist' ? 'selected' : '' }}>Specialist</option>
                        <option value="Both (Managerial & Specialist)" {{ ($employee->careerPlan->recommended_career_path ?? '') === 'Both (Managerial & Specialist)' ? 'selected' : '' }}>Both (Managerial & Specialist)</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kemungkinan Jabatan Berikutnya <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="next_possible_position" class="form-control" value="{{ $employee->careerPlan->next_possible_position ?? '' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen / Fungsi Berikutnya <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="next_possible_department" class="form-control" value="{{ $employee->careerPlan->next_possible_department ?? '' }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Proyeksi Puncak Karir <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="career_projection" class="form-control" value="{{ $employee->careerPlan->career_projection ?? '' }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan Arah Karir</label>
                    <textarea name="notes" class="form-control" rows="2">{{ $employee->careerPlan->notes ?? '' }}</textarea>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Arah Karir (D1)</button>
                </div>
            </form>

            {{-- Form D2: Edit Rencana Job Class & Grade --}}
            <form id="form-edit-d2" class="dynamic-subform" data-section="edit-d2-jobclass" style="display:none;" action="" method="POST">
                @csrf
                @method('PUT')
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir D2: Edit Rencana Job Class & Grade</div>
                <div class="form-group">
                    <label class="form-label">Pilih Data Rencana yang Ingin Diedit:</label>
                    <select id="select-edit-d2-item" class="form-control">
                        @foreach($employee->jobClassPlans as $jcp)
                            <option value="{{ $jcp->id }}"
                                    data-year="{{ $jcp->plan_year }}"
                                    data-age="{{ $jcp->projected_age }}"
                                    data-class="{{ $jcp->job_class }}"
                                    data-grade="{{ $jcp->grade }}"
                                    data-type="{{ $jcp->change_type }}"
                                    data-targetpos="{{ $jcp->target_position }}"
                                    data-targetdept="{{ $jcp->target_department }}"
                                    data-notes="{{ $jcp->notes }}">
                                #{{ $loop->iteration }} - {{ $jcp->plan_year }} ({{ $jcp->job_class }}/{{ $jcp->grade }} - {{ $jcp->change_type }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tahun Rencana <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-d2-year" name="plan_year" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Usia Proyeksi <span style="color:#ef4444;">*</span></label>
                        <input type="number" id="edit-d2-age" name="projected_age" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Job Class <span style="color:#ef4444;">*</span></label>
                        <select id="edit-d2-class" name="job_class" class="form-control select-jobclass" required>
                            <option value="">-- Pilih Job Class --</option>
                            @foreach(\App\Services\TalentCalculatorService::getJobClassList() as $kj)
                                <option value="{{ $kj }}">{{ $kj }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Grade <span style="color:#ef4444;">*</span></label>
                        <select id="edit-d2-grade" name="grade" class="form-control select-grade" required>
                            <option value="">-- Pilih Grade --</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Jenis Perubahan <span style="color:#ef4444;">*</span></label>
                    <select id="edit-d2-type" name="change_type" class="form-control" required>
                        <option value="Kenaikan Pangkat Reguler">Kenaikan Pangkat Reguler</option>
                        <option value="Promosi">Promosi</option>
                        <option value="Saat Ini">Saat Ini</option>
                        <option value="Rotasi">Rotasi</option>
                        <option value="Pensiun">Pensiun</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Target Jabatan</label>
                        <input type="text" id="edit-d2-targetpos" name="target_position" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Departemen</label>
                        <input type="text" id="edit-d2-targetdept" name="target_department" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <input type="text" id="edit-d2-notes" name="notes" class="form-control">
                </div>

                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Rencana (D2)</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 2.3 Modal Hapus ICP (D1 Arah Karir atau D2 Job Class Plan) --}}
<div id="modal-hapus-icp" class="modal-backdrop">
    <div class="modal-card" style="max-width:500px;">
        <div class="modal-header" style="background:#b91c1c;">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                Hapus Data Individual Career Plan (ICP)
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body">
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian ICP yang Ingin Dihapus / Direset:
                </label>
                <select id="select-hapus-icp-section" class="form-control section-switcher" data-container="container-hapus-icp">
                    <option value="del-d2-plan">D2. Rencana Job Class & Grade (Hapus Baris)</option>
                    <option value="del-d1-target">D1. Arah Karir & Posisi Target (Reset Nilai)</option>
                </select>
            </div>

            {{-- Form Hapus D2 --}}
            <form id="form-hapus-d2" class="dynamic-subform" data-section="del-d2-plan" action="" method="POST">
                @csrf
                @method('DELETE')
                <div class="form-group">
                    <label class="form-label">Pilih Data Rencana yang Akan Dihapus:</label>
                    <select id="select-del-d2-item" class="form-control">
                        @foreach($employee->jobClassPlans as $jcp)
                            <option value="{{ $jcp->id }}">
                                #{{ $loop->iteration }} - {{ $jcp->plan_year }} ({{ $jcp->job_class }}/{{ $jcp->grade }} - {{ $jcp->change_type }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:10px;">
                    Perhatian: Data rencana job class yang dihapus tidak dapat dipulihkan.
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger-outline" style="background:#dc2626; color:#ffffff; border-color:#dc2626;">Hapus Rencana Ini</button>
                </div>
            </form>

            {{-- Form Reset D1 --}}
            <form id="form-hapus-d1" class="dynamic-subform" data-section="del-d1-target" style="display:none;" action="{{ route('karyawan.career-path.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <input type="hidden" name="career_path_choice" value="-">
                <input type="hidden" name="target_position_title" value="-">
                <input type="hidden" name="target_job_class_grade" value="-">
                <input type="hidden" name="target_timeframe" value="-">
                <input type="hidden" name="target_readiness" value="Belum Siap">
                <div style="font-size:12.5px; color:#334155; line-height:1.6;">
                    Apakah Anda yakin ingin mereset data <strong>Arah Karir & Posisi Target (D1)</strong> menjadi kosong atau belum ditentukan?
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger-outline" style="background:#dc2626; color:#ffffff; border-color:#dc2626;">Reset Arah Karir</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- =========================================================================
     MODAL GRUP 3: STATUS SUKSESI (E1 POSISI & E2 CALON PENGGANTI)
   ========================================================================= --}}

{{-- 3.1 Modal Tambah Status Suksesi --}}
<div id="modal-tambah-suksesi" class="modal-backdrop">
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Data Status Suksesi
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body">
            {{-- Pilihan Bagian yang Ingin Ditambah --}}
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian Suksesi yang Ingin Ditambah:
                </label>
                <select id="select-tambah-suksesi-section" class="form-control section-switcher" data-container="container-tambah-suksesi">
                    <option value="e1-posisi">E1. Posisi Jabatan untuk Suksesi</option>
                    <option value="e2-calon">E2. Calon Pengganti (Suksesor)</option>
                </select>
            </div>

            {{-- Form E1: Tambah Posisi Suksesi --}}
            <form id="form-tambah-e1" class="dynamic-subform" data-section="e1-posisi" action="{{ route('karyawan.succession-position.store', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label">Jabatan yang Disiapkan <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="target_position" class="form-control" placeholder="Contoh: Plant Manager" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" name="division" class="form-control" placeholder="Contoh: Manufacturing">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="department" class="form-control" placeholder="Contoh: Operations" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" name="section" class="form-control" placeholder="Contoh: Production">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Level Jabatan <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="position_level" class="form-control" placeholder="Contoh: Manager" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Dibutuhkan Pada <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="needed_at" class="form-control" placeholder="Contoh: Jul 2028" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Aktif</label>
                        <select name="is_active" class="form-control">
                            <option value="1" selected>Aktif</option>
                            <option value="0">Tidak Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan Disiapkan untuk Suksesi</label>
                    <textarea name="reason" class="form-control" rows="2" placeholder="Jelaskan alasan strategis penyiapan posisi ini"></textarea>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Posisi Suksesi (E1)</button>
                </div>
            </form>

            {{-- Form E2: Tambah Calon Pengganti --}}
            <form id="form-tambah-e2" class="dynamic-subform" data-section="e2-calon" style="display:none;" action="{{ route('karyawan.succession-candidate.store', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">NRP Kandidat</label>
                        <input type="text" name="candidate_nrp" class="form-control" placeholder="Contoh: 123 (opsional)">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Kandidat Suksesor <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="candidate_name" class="form-control" placeholder="Contoh: Andi Pratama" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Peringkat Suksesor <span style="color:#ef4444;">*</span></label>
                        <input type="number" name="ranking" class="form-control" placeholder="1" min="1" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" name="division" class="form-control" placeholder="Contoh: Manufacturing">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="current_department" class="form-control" placeholder="Contoh: Manufacturing Engineering" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" name="section" class="form-control" placeholder="Contoh: Production Planning">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jabatan Saat Ini <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="current_position" class="form-control" placeholder="Contoh: Supervisor" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kesiapan <span style="color:#ef4444;">*</span></label>
                        <select name="readiness" class="form-control" required>
                            <option value="Siap Sekarang">Siap Sekarang</option>
                            <option value="Siap 1-2 Tahun">Siap 1-2 Tahun</option>
                            <option value="Siap 3-5 Tahun" selected>Siap 3-5 Tahun</option>
                            <option value="Siap >5 Tahun">Siap >5 Tahun</option>
                            <option value="Belum Siap">Belum Siap</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kapan Dibutuhkan <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="needed_at" class="form-control" placeholder="Contoh: Apr 2044" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <input type="text" name="notes" class="form-control" placeholder="Contoh: Kandidat internal utama / Perlu exposure">
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Calon Pengganti (E2)</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 3.2 Modal Edit Status Suksesi (E1 atau E2) --}}
<div id="modal-edit-suksesi" class="modal-backdrop">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Status Suksesi
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto;">
            {{-- Pilihan Bagian Suksesi yang Ingin Diedit --}}
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian Suksesi yang Ingin Diedit:
                </label>
                <select id="select-edit-suksesi-section" class="form-control section-switcher" data-container="container-edit-suksesi">
                    <option value="edit-e1-posisi">E1. Posisi Jabatan untuk Suksesi</option>
                    <option value="edit-e2-calon">E2. Calon Pengganti (Suksesor)</option>
                </select>
            </div>

            {{-- Form E1: Edit Posisi Suksesi --}}
            <form id="form-edit-e1" class="dynamic-subform" data-section="edit-e1-posisi" action="" method="POST">
                @csrf
                @method('PUT')
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir E1: Edit Posisi Jabatan Suksesi</div>
                <div class="form-group">
                    <label class="form-label">Pilih Posisi yang Ingin Diedit:</label>
                    <select id="select-edit-e1-item" class="form-control" onchange="(function(sel){
                        var opt = sel.options[sel.selectedIndex];
                        if (!opt) return;
                        var divEl = document.getElementById('edit-e1-division');
                        var secEl = document.getElementById('edit-e1-section');
                        var actEl = document.getElementById('edit-e1-active');
                        if (divEl) divEl.value = opt.getAttribute('data-division') || '';
                        if (secEl) secEl.value = opt.getAttribute('data-section') || '';
                        if (actEl) actEl.value = opt.getAttribute('data-active') || '1';
                    })(this)">
                        @foreach($employee->successionPositions as $pos)
                            <option value="{{ $pos->id }}"
                                    data-target="{{ $pos->target_position }}"
                                    data-division="{{ $pos->division ?? '' }}"
                                    data-dept="{{ $pos->department }}"
                                    data-section="{{ $pos->section ?? '' }}"
                                    data-level="{{ $pos->position_level }}"
                                    data-needed="{{ $pos->needed_at }}"
                                    data-active="{{ $pos->is_active ? '1' : '0' }}"
                                    data-reason="{{ $pos->reason }}">
                                #{{ $pos->order_no }} - {{ $pos->target_position }} ({{ $pos->department }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Jabatan yang Disiapkan <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit-e1-target" name="target_position" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" id="edit-e1-division" name="division" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-e1-dept" name="department" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" id="edit-e1-section" name="section" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Level Jabatan <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-e1-level" name="position_level" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Dibutuhkan Pada <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-e1-needed" name="needed_at" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Aktif</label>
                        <select id="edit-e1-active" name="is_active" class="form-control">
                            <option value="1" selected>Aktif</option>
                            <option value="0">Tidak Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan Disiapkan</label>
                    <textarea id="edit-e1-reason" name="reason" class="form-control" rows="2"></textarea>
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-between">
                    <button type="button" class="btn-modal-action btn-modal-delete" id="btn-delete-e1-from-edit">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Hapus
                    </button>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui Posisi Suksesi (E1)</button>
                    </div>
                </div>
            </form>

            {{-- Form E2: Edit Calon Pengganti --}}
            <form id="form-edit-e2" class="dynamic-subform" data-section="edit-e2-calon" style="display:none;" action="" method="POST">
                @csrf
                @method('PUT')
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir E2: Edit Calon Pengganti (Suksesor)</div>
                <div class="form-group">
                    <label class="form-label">Pilih Calon yang Ingin Diedit:</label>
                    <select id="select-edit-e2-item" class="form-control">
                        @foreach($employee->successionCandidates as $cand)
                            <option value="{{ $cand->id }}"
                                    data-nrp="{{ $cand->candidate_nrp ?? '' }}"
                                    data-name="{{ $cand->candidate_name }}"
                                    data-ranking="{{ $cand->ranking }}"
                                    data-division="{{ $cand->division }}"
                                    data-dept="{{ $cand->current_department }}"
                                    data-section="{{ $cand->section }}"
                                    data-pos="{{ $cand->current_position }}"
                                    data-readiness="{{ $cand->readiness }}"
                                    data-needed="{{ $cand->needed_at }}"
                                    data-notes="{{ $cand->notes }}">
                                Rank {{ $cand->ranking }}: {{ $cand->candidate_name }} ({{ $cand->current_position }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">NRP Kandidat</label>
                        <input type="text" id="edit-e2-nrp" name="candidate_nrp" class="form-control" placeholder="Contoh: 123 (opsional)">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Kandidat Suksesor <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-e2-name" name="candidate_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Peringkat Suksesor <span style="color:#ef4444;">*</span></label>
                        <input type="number" id="edit-e2-ranking" name="ranking" class="form-control" min="1" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" id="edit-e2-division" name="division" class="form-control" placeholder="Contoh: Manufacturing">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen Saat Ini <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-e2-dept" name="current_department" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" id="edit-e2-section" name="section" class="form-control" placeholder="Contoh: Production Planning">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jabatan Saat Ini <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-e2-pos" name="current_position" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kesiapan <span style="color:#ef4444;">*</span></label>
                        <select id="edit-e2-readiness" name="readiness" class="form-control" required>
                            <option value="Siap Sekarang">Siap Sekarang</option>
                            <option value="Siap 1-2 Tahun">Siap 1-2 Tahun</option>
                            <option value="Siap 3-5 Tahun">Siap 3-5 Tahun</option>
                            <option value="Siap >5 Tahun">Siap >5 Tahun</option>
                            <option value="Belum Siap">Belum Siap</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kapan Dibutuhkan <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-e2-needed" name="needed_at" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <input type="text" id="edit-e2-notes" name="notes" class="form-control">
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-between">
                    <button type="button" class="btn-modal-action btn-modal-delete" id="btn-delete-e2-from-edit">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Hapus
                    </button>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui Calon Pengganti (E2)</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 3.3 Modal Hapus Status Suksesi (Pilihan E1 atau E2) --}}
<div id="modal-hapus-suksesi" class="modal-backdrop">
    <div class="modal-card" style="max-width:480px;">
        <div class="modal-header" style="background:#b91c1c;">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                Hapus Data Status Suksesi
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body">
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian yang Ingin Dihapus:
                </label>
                <select id="select-hapus-suksesi-section" class="form-control section-switcher" data-container="container-hapus-suksesi">
                    <option value="del-e1-posisi">E1. Posisi Jabatan untuk Suksesi</option>
                    <option value="del-e2-calon">E2. Calon Pengganti (Suksesor)</option>
                </select>
            </div>

            {{-- Form Hapus E1 --}}
            <form id="form-hapus-e1" class="dynamic-subform" data-section="del-e1-posisi" action="" method="POST">
                @csrf
                @method('DELETE')
                <div class="form-group">
                    <label class="form-label">Pilih Posisi Suksesi yang Akan Dihapus:</label>
                    <select id="select-del-e1-item" class="form-control">
                        @foreach($employee->successionPositions as $pos)
                            <option value="{{ $pos->id }}">
                                #{{ $pos->order_no }} - {{ $pos->target_position }} ({{ $pos->department }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:10px;">
                    Perhatian: Posisi suksesi yang dihapus tidak dapat dipulihkan.
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger-outline" style="background:#dc2626; color:#ffffff; border-color:#dc2626;">Hapus Posisi Ini</button>
                </div>
            </form>

            {{-- Form Hapus E2 --}}
            <form id="form-hapus-e2" class="dynamic-subform" data-section="del-e2-calon" style="display:none;" action="" method="POST">
                @csrf
                @method('DELETE')
                <div class="form-group">
                    <label class="form-label">Pilih Calon Pengganti yang Akan Dihapus:</label>
                    <select id="select-del-e2-item" class="form-control">
                        @foreach($employee->successionCandidates as $cand)
                            <option value="{{ $cand->id }}">
                                Rank {{ $cand->ranking }}: {{ $cand->candidate_name }} ({{ $cand->current_position }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:10px;">
                    Perhatian: Calon pengganti yang dihapus tidak dapat dipulihkan.
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger-outline" style="background:#dc2626; color:#ffffff; border-color:#dc2626;">Hapus Calon Ini</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- =========================================================================
     MODAL GRUP 4: DEVELOPMENT GAP (TARGET POSISI & GAP KOMPETENSI)
   ========================================================================= --}}
@php
    $modalManajerialGaps = $employee->competencyGaps->filter(function($g) {
        return empty($g->competency_type) || strtolower($g->competency_type) === 'manajerial';
    })->values();

    $modalTechnicalGaps = $employee->competencyGaps->filter(function($g) {
        return strtolower($g->competency_type) === 'technical';
    })->values();
@endphp

{{-- 4.1 Modal Tambah Development Gap (Pilihan A, B, C) --}}
<div id="modal-tambah-gap" class="modal-backdrop">
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Data Development Gap
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body">
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian yang Ingin Ditambah / Diatur:
                </label>
                <select id="select-tambah-gap-section" class="form-control section-switcher" data-container="container-tambah-gap">
                    <option value="tambah-gap-a">A. Posisi Target & Metode Asesmen Gap</option>
                    <option value="tambah-gap-b" selected>B. Detail Gap Kompetensi Manajerial</option>
                    <option value="tambah-gap-c">C. Detail Gap Kompetensi Technical</option>
                </select>
            </div>

            {{-- Form A: Posisi Target & Metode Asesmen Gap --}}
            <form id="form-tambah-gap-a" class="dynamic-subform" data-section="tambah-gap-a" style="display:none;" action="{{ route('karyawan.development-gap.target.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">A. Formulir Posisi Target & Metode Asesmen Gap</div>
                <div class="form-group">
                    <label class="form-label">Posisi Target <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="target_position_gap" class="form-control" value="{{ $employee->target_position_gap ?: 'Engineering Manager (JC5 / GS-1)' }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Departemen / Fungsi Target <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="target_department_gap" class="form-control" value="{{ $employee->target_department_gap ?: 'Manufacturing Engineering' }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Metode Asesmen Gap <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="gap_method" class="form-control" value="{{ $employee->gap_method ?: 'Perbandingan : Posisi Saat Ini vs Posisi Target' }}" required>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Target Gap</button>
                </div>
            </form>

            {{-- Form B: Gap Kompetensi Manajerial --}}
            <form id="form-tambah-gap-b" class="dynamic-subform" data-section="tambah-gap-b" action="{{ route('karyawan.competency-gap.store', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <input type="hidden" name="competency_type" value="Manajerial">
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; justify-content:space-between;">
                    <span>B. Tambah Gap Kompetensi Manajerial</span>
                    <span class="badge-blue" style="font-size:11px; padding:2px 8px;">Manajerial</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Kompetensi Manajerial <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="competency" class="form-control" placeholder="Contoh: Strategic Orientation / Business Acumen" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Level Saat Ini (1 - 5) <span style="color:#ef4444;">*</span></label>
                        <select name="current_level" class="form-control" required>
                            @for($l = 1; $l <= 5; $l++)
                                <option value="{{ $l }}" {{ $l == 3 ? 'selected' : '' }}>Level {{ $l }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Level (1 - 5) <span style="color:#ef4444;">*</span></label>
                        <select name="standard_level" class="form-control" required>
                            @for($s = 1; $s <= 5; $s++)
                                <option value="{{ $s }}" {{ $s == 5 ? 'selected' : '' }}>Level {{ $s }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Level Saat Ini</label>
                    <input type="text" name="current_desc" class="form-control" placeholder="Deskripsi pemenuhan level manajerial saat ini">
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Target Level</label>
                    <input type="text" name="standard_desc" class="form-control" placeholder="Deskripsi tuntutan target level manajerial posisi target">
                </div>

                <div class="form-group">
                    <label class="form-label">Peningkatan yang Diharapkan <span style="color:#ef4444;">*</span></label>
                    <textarea name="expected_improvement" class="form-control" rows="2" placeholder="Uraikan output peningkatan manajerial yang diharapkan dari karyawan..." required></textarea>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Gap Manajerial</button>
                </div>
            </form>

            {{-- Form C: Gap Kompetensi Technical --}}
            <form id="form-tambah-gap-c" class="dynamic-subform" data-section="tambah-gap-c" style="display:none;" action="{{ route('karyawan.competency-gap.store', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <input type="hidden" name="competency_type" value="Technical">
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; justify-content:space-between;">
                    <span>C. Tambah Gap Kompetensi Technical</span>
                    <span class="badge-green" style="font-size:11px; padding:2px 8px;">Technical</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Kompetensi Technical <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="competency" class="form-control" placeholder="Contoh: PLC Automation / Smart Manufacturing" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Level Saat Ini (1 - 5) <span style="color:#ef4444;">*</span></label>
                        <select name="current_level" class="form-control" required>
                            @for($l = 1; $l <= 5; $l++)
                                <option value="{{ $l }}" {{ $l == 3 ? 'selected' : '' }}>Level {{ $l }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Level (1 - 5) <span style="color:#ef4444;">*</span></label>
                        <select name="standard_level" class="form-control" required>
                            @for($s = 1; $s <= 5; $s++)
                                <option value="{{ $s }}" {{ $s == 5 ? 'selected' : '' }}>Level {{ $s }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Level Saat Ini</label>
                    <input type="text" name="current_desc" class="form-control" placeholder="Deskripsi pemenuhan level teknis saat ini">
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Target Level</label>
                    <input type="text" name="standard_desc" class="form-control" placeholder="Deskripsi tuntutan target level teknis posisi target">
                </div>

                <div class="form-group">
                    <label class="form-label">Peningkatan yang Diharapkan <span style="color:#ef4444;">*</span></label>
                    <textarea name="expected_improvement" class="form-control" rows="2" placeholder="Uraikan output peningkatan teknis yang diharapkan dari karyawan..." required></textarea>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Gap Technical</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 4.2 Modal Edit Development Gap (Pilihan A, B, C dengan Tombol Hapus di Kiri Bawah) --}}
<div id="modal-edit-gap" class="modal-backdrop">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Data Development Gap
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto;">
            {{-- Hidden form for inline deletion --}}
            <form id="form-inline-hapus-gap" action="" method="POST" style="display:none;">
                @csrf
                @method('DELETE')
            </form>

            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian yang Ingin Diedit:
                </label>
                <select id="select-edit-gap-section" class="form-control section-switcher" data-container="container-edit-gap">
                    <option value="edit-gap-a">A. Posisi Target & Metode Asesmen Gap</option>
                    <option value="edit-gap-b" selected>B. Detail Gap Kompetensi Manajerial</option>
                    <option value="edit-gap-c">C. Detail Gap Kompetensi Technical</option>
                </select>
            </div>

            {{-- Form A: Target Gap --}}
            <form id="form-edit-gap-a" class="dynamic-subform" data-section="edit-gap-a" style="display:none;" action="{{ route('karyawan.development-gap.target.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">A. Formulir Posisi Target & Metode Asesmen Gap</div>
                <div class="form-group">
                    <label class="form-label">Posisi Target <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="target_position_gap" class="form-control" value="{{ $employee->target_position_gap ?: 'Engineering Manager (JC5 / GS-1)' }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Departemen / Fungsi Target <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="target_department_gap" class="form-control" value="{{ $employee->target_department_gap ?: 'Manufacturing Engineering' }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Metode Asesmen Gap <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="gap_method" class="form-control" value="{{ $employee->gap_method ?: 'Perbandingan : Posisi Saat Ini vs Posisi Target' }}" required>
                </div>
                <div class="modal-footer" style="padding:12px 0 0; margin-top:16px;">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Informasi Target Gap</button>
                </div>
            </form>

            {{-- Form B: Edit Gap Manajerial (dengan tombol hapus di kiri bawah) --}}
            <form id="form-edit-gap-b" class="dynamic-subform" data-section="edit-gap-b" action="" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="competency_type" value="Manajerial">
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; justify-content:space-between;">
                    <span>B. Formulir Edit Gap Kompetensi Manajerial</span>
                    <span class="badge-blue" style="font-size:11px; padding:2px 8px;">Manajerial</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Pilih Kompetensi Manajerial yang Ingin Diedit:</label>
                    <select id="select-edit-gap-b-item" class="form-control">
                        @forelse($modalManajerialGaps as $gap)
                            <option value="{{ $gap->id }}"
                                    data-comp="{{ $gap->competency }}"
                                    data-type="Manajerial"
                                    data-curr="{{ $gap->current_level }}"
                                    data-currdesc="{{ $gap->current_desc }}"
                                    data-std="{{ $gap->standard_level }}"
                                    data-stddesc="{{ $gap->standard_desc }}"
                                    data-improvement="{{ $gap->expected_improvement }}">
                                {{ $loop->iteration }}. {{ $gap->competency }} (Level: {{ $gap->current_level }} &rarr; Target: {{ $gap->standard_level }} | Gap: {{ $gap->gap }})
                            </option>
                        @empty
                            <option value="">Belum ada data gap kompetensi manajerial</option>
                        @endforelse
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Kompetensi Manajerial <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit-gap-b-comp" name="competency" class="form-control" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Level Saat Ini (1 - 5) <span style="color:#ef4444;">*</span></label>
                        <select id="edit-gap-b-curr" name="current_level" class="form-control" required>
                            @for($l = 1; $l <= 5; $l++)
                                <option value="{{ $l }}">Level {{ $l }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Level (1 - 5) <span style="color:#ef4444;">*</span></label>
                        <select id="edit-gap-b-std" name="standard_level" class="form-control" required>
                            @for($s = 1; $s <= 5; $s++)
                                <option value="{{ $s }}">Level {{ $s }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Level Saat Ini</label>
                    <input type="text" id="edit-gap-b-currdesc" name="current_desc" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Target Level</label>
                    <input type="text" id="edit-gap-b-stddesc" name="standard_desc" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Peningkatan yang Diharapkan <span style="color:#ef4444;">*</span></label>
                    <textarea id="edit-gap-b-improvement" name="expected_improvement" class="form-control" rows="2" required></textarea>
                </div>

                {{-- Footer Form B: Tombol Hapus di KIRI BAWAH, Batal & Simpan di KANAN --}}
                <div class="modal-footer" style="padding:14px 0 0; margin-top:16px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <button type="button" class="btn btn-outline" id="btn-hapus-gap-b" style="color:#dc2626; border-color:#fca5a5; display:inline-flex; align-items:center; gap:6px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            Hapus Gap Ini
                        </button>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-primary">Perbarui Gap Manajerial</button>
                    </div>
                </div>
            </form>

            {{-- Form C: Edit Gap Technical (dengan tombol hapus di kiri bawah) --}}
            <form id="form-edit-gap-c" class="dynamic-subform" data-section="edit-gap-c" style="display:none;" action="" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="competency_type" value="Technical">
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px; display:flex; align-items:center; justify-content:space-between;">
                    <span>C. Formulir Edit Gap Kompetensi Technical</span>
                    <span class="badge-green" style="font-size:11px; padding:2px 8px;">Technical</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Pilih Kompetensi Technical yang Ingin Diedit:</label>
                    <select id="select-edit-gap-c-item" class="form-control">
                        @forelse($modalTechnicalGaps as $gap)
                            <option value="{{ $gap->id }}"
                                    data-comp="{{ $gap->competency }}"
                                    data-type="Technical"
                                    data-curr="{{ $gap->current_level }}"
                                    data-currdesc="{{ $gap->current_desc }}"
                                    data-std="{{ $gap->standard_level }}"
                                    data-stddesc="{{ $gap->standard_desc }}"
                                    data-improvement="{{ $gap->expected_improvement }}">
                                {{ $loop->iteration }}. {{ $gap->competency }} (Level: {{ $gap->current_level }} &rarr; Target: {{ $gap->standard_level }} | Gap: {{ $gap->gap }})
                            </option>
                        @empty
                            <option value="">Belum ada data gap kompetensi technical</option>
                        @endforelse
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Kompetensi Technical <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit-gap-c-comp" name="competency" class="form-control" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Level Saat Ini (1 - 5) <span style="color:#ef4444;">*</span></label>
                        <select id="edit-gap-c-curr" name="current_level" class="form-control" required>
                            @for($l = 1; $l <= 5; $l++)
                                <option value="{{ $l }}">Level {{ $l }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Level (1 - 5) <span style="color:#ef4444;">*</span></label>
                        <select id="edit-gap-c-std" name="standard_level" class="form-control" required>
                            @for($s = 1; $s <= 5; $s++)
                                <option value="{{ $s }}">Level {{ $s }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Level Saat Ini</label>
                    <input type="text" id="edit-gap-c-currdesc" name="current_desc" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Target Level</label>
                    <input type="text" id="edit-gap-c-stddesc" name="standard_desc" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Peningkatan yang Diharapkan <span style="color:#ef4444;">*</span></label>
                    <textarea id="edit-gap-c-improvement" name="expected_improvement" class="form-control" rows="2" required></textarea>
                </div>

                {{-- Footer Form C: Tombol Hapus di KIRI BAWAH, Batal & Simpan di KANAN --}}
                <div class="modal-footer" style="padding:14px 0 0; margin-top:16px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <button type="button" class="btn btn-outline" id="btn-hapus-gap-c" style="color:#dc2626; border-color:#fca5a5; display:inline-flex; align-items:center; gap:6px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            Hapus Gap Ini
                        </button>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-primary">Perbarui Gap Technical</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- =========================================================================
     MODAL GRUP 5: INDIVIDUAL DEVELOPMENT PLAN (IDP / INDIVIDUAL GAP)
   ========================================================================= --}}

{{-- 5.1 Modal Tambah IDP Action Plan & Ringkasan --}}
@php
    $allIdpActionPlans = $employee->idpActionPlans ?? collect();
    $idpManajerialPlans = $allIdpActionPlans->filter(function($p) {
        return strtolower($p->competency_type ?? 'manajerial') !== 'technical';
    });
    $idpTechnicalPlans = $allIdpActionPlans->filter(function($p) {
        return strtolower($p->competency_type ?? '') === 'technical';
    });
    $idpManajerialCompetencies = $idpManajerialPlans->pluck('competency')->unique();
    $idpTechnicalCompetencies = $idpTechnicalPlans->pluck('competency')->unique();
    $idpPicOptions = [
        'Marketing',
        'Mentor',
        'Atasan Langsung',
        'HRD',
        'SME (Subject Matter Expert)',
        'PMO',
        'Director / Division Head',
        'Internal Trainer',
        'External Trainer / Vendor',
        'Quality / Engineering Specialist',
        'Cross-Functional Team',
    ];
@endphp
<div id="modal-tambah-idp" class="modal-backdrop">
    <div class="modal-card" style="max-width: 680px;">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Data Individual Development Plan (IDP)
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto; padding: 16px 20px 10px 20px;">
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian IDP yang Ingin Ditambah / Diatur:
                </label>
                <select id="select-tambah-idp-section" class="form-control section-switcher" data-container="container-tambah-idp">
                    <option value="tambah-idp-summary">A. Ringkasan Kesiapan & Incumbent</option>
                    <option value="tambah-idp-b">B. Rencana Pengembangan Manajerial</option>
                    <option value="tambah-idp-c">C. Rencana Pengembangan Technical</option>
                </select>
            </div>

            {{-- Form Tambah IDP Bagian B: Manajerial --}}
            <form id="form-tambah-idp-b" class="dynamic-subform" data-section="tambah-idp-b" action="{{ route('karyawan.idp-action-plan.store', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <input type="hidden" name="competency_type" value="Manajerial">
                <datalist id="datalist-tambah-idp-b-competencies">
                    @foreach($idpManajerialCompetencies as $cName)
                        <option value="{{ $cName }}"></option>
                    @endforeach
                </datalist>

                <div class="form-group">
                    <label class="form-label">Kompetensi yang Dikembangkan <span style="color:#ef4444;">*</span></label>
                    <select id="tambah-idp-b-comp-select" class="form-control" required onchange="toggleModalIdpCompOther(this, 'tambah-idp-b')">
                        <option value="">-- Pilih Kompetensi --</option>
                        <option value="Vision & Bus Sense">Vision & Bus Sense</option>
                        <option value="Cust. Focus">Cust. Focus</option>
                        <option value="Interpers. Skill">Interpers. Skill</option>
                        <option value="Analysis & Judgment">Analysis & Judgment</option>
                        <option value="Plan. & Drvg Act.">Plan. & Drvg Act.</option>
                        <option value="Leading & Motivating">Leading & Motivating</option>
                        <option value="Teamwork">Teamwork</option>
                        <option value="Drive, Courg & Integrity">Drive, Courg & Integrity</option>
                        <option value="__other__">Lainnya (Ketik Manual)</option>
                    </select>
                    <input type="text" id="tambah-idp-b-comp-other" class="form-control" placeholder="Ketik nama kompetensi..." style="display:none; margin-top:6px;" oninput="document.getElementById('tambah-idp-b-competency').value = this.value">
                    <input type="hidden" name="competency" id="tambah-idp-b-competency" value="">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Metode Pengembangan</label>
                        <input type="text" name="development_methods" id="tambah-idp-b-method" class="form-control" placeholder="Training & Project Assignment">
                    </div>
                    <div class="form-group">
                        <label class="form-label">PIC / Pendukung</label>
                        <input type="text" name="pic_supporter" id="tambah-idp-b-pic" class="form-control" placeholder="Division Head / HRD">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Aktivitas / Program</label>
                    <input type="text" name="activity_program" id="tambah-idp-b-activity" class="form-control" placeholder="Strategic Management Masterclass">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mulai</label>
                        <input type="date" name="start_date" id="tambah-idp-b-start" class="form-control" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Selesai</label>
                        <input type="date" name="end_date" id="tambah-idp-b-end" class="form-control" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Progres (%)</label>
                        <input type="number" name="progress_percent" id="tambah-idp-b-progress" class="form-control" min="0" max="100" value="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Indikator Keberhasilan</label>
                    <textarea name="success_indicator" id="tambah-idp-b-indicator" class="form-control" rows="2" placeholder="Contoh: Mampu memimpin tim lintas fungsi dan mencapai target..."></textarea>
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-submit">Tambah</button>
                </div>
            </form>

            {{-- Form Tambah IDP Bagian C: Technical --}}
            <form id="form-tambah-idp-c" class="dynamic-subform" data-section="tambah-idp-c" style="display:none;" action="{{ route('karyawan.idp-action-plan.store', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <input type="hidden" name="competency_type" value="Technical">
                <datalist id="datalist-tambah-idp-c-competencies">
                    @foreach($idpTechnicalCompetencies as $cName)
                        <option value="{{ $cName }}"></option>
                    @endforeach
                </datalist>

                <div class="form-group">
                    <label class="form-label">Kompetensi yang Dikembangkan <span style="color:#ef4444;">*</span></label>
                    <select id="tambah-idp-c-comp-select" class="form-control" required onchange="toggleModalIdpCompOther(this, 'tambah-idp-c')">
                        <option value="">-- Pilih Kompetensi --</option>
                        <option value="Vision & Bus Sense">Vision & Bus Sense</option>
                        <option value="Cust. Focus">Cust. Focus</option>
                        <option value="Interpers. Skill">Interpers. Skill</option>
                        <option value="Analysis & Judgment">Analysis & Judgment</option>
                        <option value="Plan. & Drvg Act.">Plan. & Drvg Act.</option>
                        <option value="Leading & Motivating">Leading & Motivating</option>
                        <option value="Teamwork">Teamwork</option>
                        <option value="Drive, Courg & Integrity">Drive, Courg & Integrity</option>
                        <option value="__other__">Lainnya (Ketik Manual)</option>
                    </select>
                    <input type="text" id="tambah-idp-c-comp-other" class="form-control" placeholder="Ketik nama kompetensi..." style="display:none; margin-top:6px;" oninput="document.getElementById('tambah-idp-c-competency').value = this.value">
                    <input type="hidden" name="competency" id="tambah-idp-c-competency" value="">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Metode Pengembangan</label>
                        <input type="text" name="development_methods" id="tambah-idp-c-method" class="form-control" placeholder="Training & Project Assignment">
                    </div>
                    <div class="form-group">
                        <label class="form-label">PIC / Pendukung</label>
                        <input type="text" name="pic_supporter" id="tambah-idp-c-pic" class="form-control" placeholder="Division Head / HRD">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Aktivitas / Program</label>
                    <input type="text" name="activity_program" id="tambah-idp-c-activity" class="form-control" placeholder="Strategic Management Masterclass">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mulai</label>
                        <input type="date" name="start_date" id="tambah-idp-c-start" class="form-control" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Selesai</label>
                        <input type="date" name="end_date" id="tambah-idp-c-end" class="form-control" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Progres (%)</label>
                        <input type="number" name="progress_percent" id="tambah-idp-c-progress" class="form-control" min="0" max="100" value="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Indikator Keberhasilan</label>
                    <textarea name="success_indicator" id="tambah-idp-c-indicator" class="form-control" rows="2" placeholder="Contoh: Mampu memimpin tim lintas fungsi dan mencapai target..."></textarea>
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-submit">Tambah</button>
                </div>
            </form>

            {{-- Form IDP Summary --}}
            <form id="form-tambah-idp-summary" class="dynamic-subform" data-section="tambah-idp-summary" style="display:none;" action="{{ route('karyawan.idp.summary.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Persentase Tingkat Kesiapan <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="readiness_level" class="form-control" value="{{ $employee->readiness_level ?: '68%' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Keterangan Kesiapan <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="idp_readiness_desc" class="form-control" value="{{ $employee->idp_readiness_desc ?: 'Siap dalam 1–3 Tahun' }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Tahun Pensiun Incumbent / Kapan Dibutuhkan</label>
                    <input type="text" name="retirement_year" class="form-control" value="{{ $employee->retirement_year ?: 'April 2044' }}" placeholder="Contoh: April 2044">
                </div>
                <div class="form-group">
                    <label class="form-label">Tujuan Pengembangan Utama</label>
                    <textarea name="idp_primary_goal" class="form-control" rows="3" placeholder="Mempersiapkan karyawan untuk mencapai level kompetensi target...">{{ $employee->idp_primary_goal ?: 'Mempersiapkan ' . $employee->name . ' untuk mencapai kompetensi pada level yang diharapkan untuk posisi Engineering Manager, sehingga siap menggantikan posisi Section Head saat incumbent pensiun.' }}</textarea>
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-submit">Tambah</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 5.2 Modal Edit IDP (Bagian B Manajerial, Bagian C Technical, Bagian A Ringkasan) --}}
<div id="modal-edit-idp" class="modal-backdrop">
    <div class="modal-card" style="max-width: 680px;">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Individual Development Plan (IDP)
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto; padding: 16px 20px 10px 20px;">
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian yang Ingin Diedit:
                </label>
                <select id="select-edit-idp-section" class="form-control section-switcher" data-container="container-edit-idp">
                    <option value="edit-idp-summary">A. Ringkasan Kesiapan & Fokus Pengembangan</option>
                    <option value="edit-idp-b">B. Rencana Pengembangan Manajerial</option>
                    <option value="edit-idp-c">C. Rencana Pengembangan Technical</option>
                </select>
            </div>

            {{-- Form Edit Ringkasan IDP (Bagian A) --}}
            <form id="form-edit-idp-summary" class="dynamic-subform" data-section="edit-idp-summary" action="{{ route('karyawan.idp.summary.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir Ringkasan Kesiapan & Incumbent (Bagian A)</div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Persentase Tingkat Kesiapan <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="readiness_level" class="form-control" value="{{ $employee->readiness_level ?: '68%' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Keterangan Kesiapan <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="idp_readiness_desc" class="form-control" value="{{ $employee->idp_readiness_desc ?: 'Siap dalam 1–3 Tahun' }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Tahun Pensiun Incumbent / Kapan Dibutuhkan</label>
                    <input type="text" name="retirement_year" class="form-control" value="{{ $employee->retirement_year ?: '2044' }}" placeholder="Contoh: 2044">
                </div>
                <div class="form-group">
                    <label class="form-label">Tujuan Pengembangan Utama</label>
                    <textarea name="idp_primary_goal" class="form-control" rows="3" placeholder="Mempersiapkan karyawan untuk mencapai level kompetensi posisi target...">{{ $employee->idp_primary_goal ?: 'Mempersiapkan ' . $employee->name . ' untuk mencapai kompetensi pada level yang diharapkan untuk posisi Engineering Manager, sehingga siap menggantikan posisi Section Head saat incumbent pensiun.' }}</textarea>
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-between">
                    <button type="button" id="btn-delete-from-edit-idp-summary" class="btn-modal-action btn-modal-delete">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Hapus
                    </button>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui</button>
                    </div>
                </div>
            </form>

            {{-- Form Edit Bagian B: Rencana Aksi Manajerial --}}
            <form id="form-edit-idp-b" class="dynamic-subform" data-section="edit-idp-b" style="display:none;" action="" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="competency_type" value="Manajerial">
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir Edit Rencana Aksi Manajerial (Bagian B)</div>
                <div class="form-group">
                    <label class="form-label">Pilih Rencana Aksi Manajerial yang Ingin Diedit:</label>
                    <select id="select-edit-idp-b-item" class="form-control" onchange="populateEditIdpB(this)">
                        @forelse($idpManajerialPlans as $plan)
                            <option value="{{ $plan->id }}"
                                    data-comp="{{ $plan->competency }}"
                                    data-type="Manajerial"
                                    data-goal="{{ $plan->specific_goal }}"
                                    data-methods="{{ $plan->development_methods }}"
                                    data-program="{{ $plan->activity_program }}"
                                    data-pic="{{ $plan->pic_supporter }}"
                                    data-start="{{ $plan->start_date }}"
                                    data-end="{{ $plan->end_date }}"
                                    data-indicator="{{ $plan->success_indicator }}"
                                    data-status="{{ $plan->status }}"
                                    data-progress="{{ $plan->progress_percent }}">
                                {{ $plan->competency }} &bull; {{ $plan->development_methods }}: {{ Str::limit($plan->activity_program, 28) }} ({{ $plan->status }} - {{ $plan->progress_percent }}%)
                            </option>
                        @empty
                            <option value="">Belum ada data rencana aksi manajerial</option>
                        @endforelse
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Kompetensi yang Dikembangkan <span style="color:#ef4444;">*</span></label>
                    <select id="edit-idp-b-comp-select" class="form-control" required onchange="toggleModalIdpCompOther(this, 'edit-idp-b')">
                        <option value="">-- Pilih Kompetensi --</option>
                        <option value="Vision & Bus Sense">Vision & Bus Sense</option>
                        <option value="Cust. Focus">Cust. Focus</option>
                        <option value="Interpers. Skill">Interpers. Skill</option>
                        <option value="Analysis & Judgment">Analysis & Judgment</option>
                        <option value="Plan. & Drvg Act.">Plan. & Drvg Act.</option>
                        <option value="Leading & Motivating">Leading & Motivating</option>
                        <option value="Teamwork">Teamwork</option>
                        <option value="Drive, Courg & Integrity">Drive, Courg & Integrity</option>
                        <option value="__other__">Lainnya (Ketik Manual)</option>
                    </select>
                    <input type="text" id="edit-idp-b-comp-other" class="form-control" placeholder="Ketik nama kompetensi..." style="display:none; margin-top:6px;" oninput="document.getElementById('edit-idp-b-comp').value = this.value">
                    <input type="hidden" id="edit-idp-b-comp" name="competency" value="">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Metode Pengembangan</label>
                        <input type="text" id="edit-idp-b-methods" name="development_methods" class="form-control" placeholder="Training & Project Assignment">
                    </div>
                    <div class="form-group">
                        <label class="form-label">PIC / Pendukung</label>
                        <input type="text" id="edit-idp-b-pic" name="pic_supporter" class="form-control" placeholder="Division Head / HRD">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Aktivitas / Program</label>
                    <input type="text" id="edit-idp-b-program" name="activity_program" class="form-control" placeholder="Strategic Management Masterclass">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mulai</label>
                        <input type="date" id="edit-idp-b-start" name="start_date" class="form-control" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Selesai</label>
                        <input type="date" id="edit-idp-b-end" name="end_date" class="form-control" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Progres (%)</label>
                        <input type="number" id="edit-idp-b-progress" name="progress_percent" class="form-control" min="0" max="100" value="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Indikator Keberhasilan</label>
                    <textarea id="edit-idp-b-indicator" name="success_indicator" class="form-control" rows="2" placeholder="Contoh: Mampu memimpin tim lintas fungsi dan mencapai target..."></textarea>
                </div>

                <script>
                function toIsoDateModalIdp(str) {
                    if (!str || str === '-') return '';
                    if (/^\d{4}-\d{2}-\d{2}$/.test(str.trim())) return str.trim();
                    var months = {january:'01',february:'02',march:'03',april:'04',may:'05',june:'06',july:'07',august:'08',september:'09',october:'10',november:'11',december:'12',jan:'01',feb:'02',mar:'03',apr:'04',jun:'06',jul:'07',aug:'08',sep:'09',oct:'10',nov:'11',dec:'12',des:'12',agu:'08',okt:'10',mei:'05'};
                    var m = str.trim().match(/^(\d{1,2})[-\s]([a-zA-Z]+)[-\s](\d{4})$/);
                    if (m) {
                        var mm = months[m[2].toLowerCase()] || '01';
                        return m[3] + '-' + mm + '-' + m[1].padStart(2, '0');
                    }
                    return '';
                }

                function populateEditIdpB(sel) {
                    if (!sel || !sel.options || sel.selectedIndex < 0) return;
                    var opt = sel.options[sel.selectedIndex];
                    if (!opt || !opt.value) return;

                    var form = document.getElementById('form-edit-idp-b');
                    if (form) {
                        var baseAction = "{{ url('karyawan/' . $employee->nik . '/idp-action-plan') }}";
                        form.action = baseAction + '/' + opt.value;
                    }

                    var compVal = (opt.getAttribute('data-comp') || '').trim();
                    var compSel = document.getElementById('edit-idp-b-comp-select');
                    var compOther = document.getElementById('edit-idp-b-comp-other');
                    var compHidden = document.getElementById('edit-idp-b-comp');
                    if (compSel) {
                        var matched = false;
                        for (var i = 0; i < compSel.options.length; i++) {
                            if (compSel.options[i].value === compVal) {
                                compSel.value = compVal;
                                matched = true;
                                break;
                            }
                        }
                        if (matched) {
                            compOther.style.display = 'none';
                            compOther.required = false;
                            compOther.value = '';
                            compHidden.value = compVal;
                        } else {
                            compSel.value = '__other__';
                            compOther.style.display = 'block';
                            compOther.required = true;
                            compOther.value = compVal;
                            compHidden.value = compVal;
                        }
                    }

                    var mEl = document.getElementById('edit-idp-b-methods');
                    if (mEl) mEl.value = (opt.getAttribute('data-methods') || '').replace(/^-$/, '');
                    var pEl = document.getElementById('edit-idp-b-pic');
                    if (pEl) pEl.value = (opt.getAttribute('data-pic') || '').replace(/^-$/, '');
                    var aEl = document.getElementById('edit-idp-b-program');
                    if (aEl) aEl.value = (opt.getAttribute('data-program') || '').replace(/^-$/, '');
                    var sEl = document.getElementById('edit-idp-b-start');
                    if (sEl) sEl.value = toIsoDateModalIdp(opt.getAttribute('data-start'));
                    var eEl = document.getElementById('edit-idp-b-end');
                    if (eEl) eEl.value = toIsoDateModalIdp(opt.getAttribute('data-end'));
                    var prEl = document.getElementById('edit-idp-b-progress');
                    if (prEl) prEl.value = opt.getAttribute('data-progress') || '0';
                    var iEl = document.getElementById('edit-idp-b-indicator');
                    if (iEl) iEl.value = (opt.getAttribute('data-indicator') || '').replace(/^-$/, '');
                }

                document.addEventListener('DOMContentLoaded', function() {
                    var selB = document.getElementById('select-edit-idp-b-item');
                    if (selB) populateEditIdpB(selB);
                });

                function deleteEditIdpB() {
                    var sel = document.getElementById('select-edit-idp-b-item');
                    if (!sel || !sel.value) return;
                    if (!confirm('Apakah Anda yakin ingin menghapus rencana aksi IDP ini?')) return;
                    var f = document.createElement('form');
                    f.method = 'POST';
                    f.action = "{{ url('karyawan/' . $employee->nik . '/idp-action-plan') }}/" + sel.value;
                    f.innerHTML = '<input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="DELETE">';
                    document.body.appendChild(f);
                    f.submit();
                }

                function toggleModalIdpCompOther(sel, prefix) {
                    var other = document.getElementById(prefix + '-comp-other');
                    var hidden = document.getElementById(prefix === 'edit-idp-b' ? 'edit-idp-b-comp' : prefix + '-competency');
                    if (sel.value === '__other__') {
                        other.style.display = 'block';
                        other.required = true;
                        hidden.value = other.value;
                        other.focus();
                    } else {
                        other.style.display = 'none';
                        other.required = false;
                        other.value = '';
                        hidden.value = sel.value;
                    }
                }
                </script>

                <div class="modal-footer modal-footer-standard modal-footer-between">
                    <button type="button" id="btn-delete-from-edit-idp-b" class="btn-modal-action btn-modal-delete" onclick="deleteEditIdpB()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Hapus
                    </button>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui</button>
                    </div>
                </div>
            </form>

            {{-- Form Edit Bagian C: Rencana Aksi Technical --}}
            <form id="form-edit-idp-c" class="dynamic-subform" data-section="edit-idp-c" style="display:none;" action="" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="competency_type" value="Technical">
                <div style="font-weight:700; color:#0b2545; margin-bottom:12px; font-size:12.5px;">Formulir Edit Rencana Aksi Technical (Bagian C)</div>
                <div class="form-group">
                    <label class="form-label">Pilih Rencana Aksi Technical yang Ingin Diedit:</label>
                    <select id="select-edit-idp-c-item" class="form-control" onchange="populateEditIdpC(this)">
                        @forelse($idpTechnicalPlans as $plan)
                            <option value="{{ $plan->id }}"
                                    data-comp="{{ $plan->competency }}"
                                    data-type="Technical"
                                    data-goal="{{ $plan->specific_goal }}"
                                    data-methods="{{ $plan->development_methods }}"
                                    data-program="{{ $plan->activity_program }}"
                                    data-pic="{{ $plan->pic_supporter }}"
                                    data-start="{{ $plan->start_date }}"
                                    data-end="{{ $plan->end_date }}"
                                    data-indicator="{{ $plan->success_indicator }}"
                                    data-status="{{ $plan->status }}"
                                    data-progress="{{ $plan->progress_percent }}">
                                {{ $plan->competency }} &bull; {{ $plan->development_methods }}: {{ Str::limit($plan->activity_program, 28) }} ({{ $plan->status }} - {{ $plan->progress_percent }}%)
                            </option>
                        @empty
                            <option value="">Belum ada data rencana aksi technical</option>
                        @endforelse
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Kompetensi yang Dikembangkan <span style="color:#ef4444;">*</span></label>
                    <select id="edit-idp-c-comp-select" class="form-control" required onchange="toggleModalIdpCompOther(this, 'edit-idp-c')">
                        <option value="">-- Pilih Kompetensi --</option>
                        <option value="Vision & Bus Sense">Vision & Bus Sense</option>
                        <option value="Cust. Focus">Cust. Focus</option>
                        <option value="Interpers. Skill">Interpers. Skill</option>
                        <option value="Analysis & Judgment">Analysis & Judgment</option>
                        <option value="Plan. & Drvg Act.">Plan. & Drvg Act.</option>
                        <option value="Leading & Motivating">Leading & Motivating</option>
                        <option value="Teamwork">Teamwork</option>
                        <option value="Drive, Courg & Integrity">Drive, Courg & Integrity</option>
                        <option value="__other__">Lainnya (Ketik Manual)</option>
                    </select>
                    <input type="text" id="edit-idp-c-comp-other" class="form-control" placeholder="Ketik nama kompetensi..." style="display:none; margin-top:6px;" oninput="document.getElementById('edit-idp-c-comp').value = this.value">
                    <input type="hidden" id="edit-idp-c-comp" name="competency" value="">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Metode Pengembangan</label>
                        <input type="text" id="edit-idp-c-methods" name="development_methods" class="form-control" placeholder="Training & Project Assignment">
                    </div>
                    <div class="form-group">
                        <label class="form-label">PIC / Pendukung</label>
                        <input type="text" id="edit-idp-c-pic" name="pic_supporter" class="form-control" placeholder="Division Head / HRD">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Aktivitas / Program</label>
                    <input type="text" id="edit-idp-c-program" name="activity_program" class="form-control" placeholder="Strategic Management Masterclass">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mulai</label>
                        <input type="date" id="edit-idp-c-start" name="start_date" class="form-control" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Selesai</label>
                        <input type="date" id="edit-idp-c-end" name="end_date" class="form-control" onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Progres (%)</label>
                        <input type="number" id="edit-idp-c-progress" name="progress_percent" class="form-control" min="0" max="100" value="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Indikator Keberhasilan</label>
                    <textarea id="edit-idp-c-indicator" name="success_indicator" class="form-control" rows="2" placeholder="Contoh: Mampu memimpin tim lintas fungsi dan mencapai target..."></textarea>
                </div>

                <script>
                function populateEditIdpC(sel) {
                    if (!sel || !sel.options || sel.selectedIndex < 0) return;
                    var opt = sel.options[sel.selectedIndex];
                    if (!opt || !opt.value) return;

                    var form = document.getElementById('form-edit-idp-c');
                    if (form) {
                        var baseAction = "{{ url('karyawan/' . $employee->nik . '/idp-action-plan') }}";
                        form.action = baseAction + '/' + opt.value;
                    }

                    var compVal = (opt.getAttribute('data-comp') || '').trim();
                    var compSel = document.getElementById('edit-idp-c-comp-select');
                    var compOther = document.getElementById('edit-idp-c-comp-other');
                    var compHidden = document.getElementById('edit-idp-c-comp');
                    if (compSel) {
                        var matched = false;
                        for (var i = 0; i < compSel.options.length; i++) {
                            if (compSel.options[i].value === compVal) {
                                compSel.value = compVal;
                                matched = true;
                                break;
                            }
                        }
                        if (matched) {
                            compOther.style.display = 'none';
                            compOther.required = false;
                            compOther.value = '';
                            compHidden.value = compVal;
                        } else {
                            compSel.value = '__other__';
                            compOther.style.display = 'block';
                            compOther.required = true;
                            compOther.value = compVal;
                            compHidden.value = compVal;
                        }
                    }

                    var mEl = document.getElementById('edit-idp-c-methods');
                    if (mEl) mEl.value = (opt.getAttribute('data-methods') || '').replace(/^-$/, '');
                    var pEl = document.getElementById('edit-idp-c-pic');
                    if (pEl) pEl.value = (opt.getAttribute('data-pic') || '').replace(/^-$/, '');
                    var aEl = document.getElementById('edit-idp-c-program');
                    if (aEl) aEl.value = (opt.getAttribute('data-program') || '').replace(/^-$/, '');
                    var sEl = document.getElementById('edit-idp-c-start');
                    if (sEl) sEl.value = toIsoDateModalIdp(opt.getAttribute('data-start'));
                    var eEl = document.getElementById('edit-idp-c-end');
                    if (eEl) eEl.value = toIsoDateModalIdp(opt.getAttribute('data-end'));
                    var prEl = document.getElementById('edit-idp-c-progress');
                    if (prEl) prEl.value = opt.getAttribute('data-progress') || '0';
                    var iEl = document.getElementById('edit-idp-c-indicator');
                    if (iEl) iEl.value = (opt.getAttribute('data-indicator') || '').replace(/^-$/, '');
                }

                function deleteEditIdpC() {
                    var sel = document.getElementById('select-edit-idp-c-item');
                    if (!sel || !sel.value) return;
                    if (!confirm('Apakah Anda yakin ingin menghapus rencana aksi IDP ini?')) return;
                    var f = document.createElement('form');
                    f.method = 'POST';
                    f.action = "{{ url('karyawan/' . $employee->nik . '/idp-action-plan') }}/" + sel.value;
                    f.innerHTML = '<input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="DELETE">';
                    document.body.appendChild(f);
                    f.submit();
                }

                document.addEventListener('DOMContentLoaded', function() {
                    var selC = document.getElementById('select-edit-idp-c-item');
                    if (selC) populateEditIdpC(selC);
                });
                </script>

                <div class="modal-footer modal-footer-standard modal-footer-between">
                    <button type="button" id="btn-delete-from-edit-idp-c" class="btn-modal-action btn-modal-delete" onclick="deleteEditIdpC()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Hapus
                    </button>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui</button>
                    </div>
                </div>
            </form>

            {{-- End Form Edit Bagian C --}}
        </div>
    </div>
</div>

{{-- 5.3 Modal Hapus IDP Action Plan & Summary --}}
<div id="modal-hapus-idp" class="modal-backdrop">
    <div class="modal-card" style="max-width:540px;">
        <div class="modal-header" style="background:#b91c1c;">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                Hapus Data Individual Development Plan (IDP)
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="padding: 16px 20px 10px 20px;">
            <div class="section-selector-box">
                <label>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    Pilih Bagian IDP yang Ingin Dihapus / Direset:
                </label>
                <select id="select-hapus-idp-section" class="form-control section-switcher" data-container="container-hapus-idp">
                    <option value="del-idp-summary">A. Ringkasan Kesiapan & Incumbent (Reset Nilai)</option>
                    <option value="del-idp-b">B. Rencana Pengembangan Manajerial</option>
                    <option value="del-idp-c">C. Rencana Pengembangan Technical</option>
                </select>
            </div>

            {{-- Form Hapus IDP Bagian B: Manajerial --}}
            <form id="form-hapus-idp-b" class="dynamic-subform" data-section="del-idp-b" action="" method="POST">
                @csrf
                @method('DELETE')
                <div class="form-group">
                    <label class="form-label">Pilih Rencana Aksi Manajerial yang Akan Dihapus:</label>
                    <select id="select-del-idp-b-item" class="form-control">
                        @forelse($idpManajerialPlans as $plan)
                            <option value="{{ $plan->id }}">
                                {{ $plan->competency }} &bull; {{ $plan->development_methods }}: {{ Str::limit($plan->activity_program, 28) }} ({{ $plan->status }})
                            </option>
                        @empty
                            <option value="">Belum ada data rencana aksi manajerial</option>
                        @endforelse
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:10px;">
                    Perhatian: Data rencana aksi manajerial yang dihapus tidak dapat dipulihkan.
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-danger-submit">Hapus Rencana Manajerial Ini</button>
                </div>
            </form>

            {{-- Form Hapus IDP Bagian C: Technical --}}
            <form id="form-hapus-idp-c" class="dynamic-subform" data-section="del-idp-c" style="display:none;" action="" method="POST">
                @csrf
                @method('DELETE')
                <div class="form-group">
                    <label class="form-label">Pilih Rencana Aksi Technical yang Akan Dihapus:</label>
                    <select id="select-del-idp-c-item" class="form-control">
                        @forelse($idpTechnicalPlans as $plan)
                            <option value="{{ $plan->id }}">
                                {{ $plan->competency }} &bull; {{ $plan->development_methods }}: {{ Str::limit($plan->activity_program, 28) }} ({{ $plan->status }})
                            </option>
                        @empty
                            <option value="">Belum ada data rencana aksi technical</option>
                        @endforelse
                    </select>
                </div>
                <div style="font-size:12px; color:#b91c1c; margin-top:10px;">
                    Perhatian: Data rencana aksi technical yang dihapus tidak dapat dipulihkan.
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-danger-submit">Hapus Rencana Technical Ini</button>
                </div>
            </form>

            {{-- Form Reset IDP Summary --}}
            <form id="form-reset-idp-summary" class="dynamic-subform" data-section="del-idp-summary" style="display:none;" action="{{ route('karyawan.idp.summary.update', ['nik' => $employee->nik]) }}" method="POST">
                @csrf
                <input type="hidden" name="readiness_level" value="-">
                <input type="hidden" name="idp_readiness_desc" value="-">
                <input type="hidden" name="retirement_year" value="-">
                <input type="hidden" name="idp_primary_goal" value="-">
                <div style="font-size:12.5px; color:#334155; line-height:1.6;">
                    Apakah Anda yakin ingin mereset data <strong>Ringkasan Kesiapan & Fokus IDP</strong> menjadi default/kosong?
                </div>
                <div class="modal-footer modal-footer-standard modal-footer-end">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-danger-submit">Reset Ringkasan IDP</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 6.1 Modal Tambah Hasil Pengembangan (Mendukung Bagian B, C, D, E) --}}
<div id="modal-tambah-review" class="modal-backdrop">
    <div class="modal-card" style="max-width:680px;">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Data Pengembangan
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto; padding: 16px 20px 10px 20px;">
            <div class="form-group" style="margin-bottom:18px; background:#f8fafc; padding:12px 14px; border-radius:6px; border:1px solid #e2e8f0;">
                <label class="form-label" style="font-weight:700; color:#0b2545; margin-bottom:6px;">Pilih Bagian yang Ingin Ditambahkan:</label>
                <select id="select-tambah-review-section" class="form-control section-switcher" onchange="switchTambahReviewSection(this.value)" style="font-weight:600; font-size:12.5px;">
                    <option value="B">B. Review per Kompetensi Manajerial</option>
                    <option value="C">C. Review per Kompetensi Technical</option>
                    <option value="D">D. Feedback Atasan Langsung</option>
                    <option value="E">E. Rekomendasi Tindak Lanjut</option>
                </select>
            </div>

            {{-- Form Container B: Tambah Kompetensi Manajerial --}}
            <div id="tambah-review-container-b">
                <form action="{{ route('karyawan.development-review.store', ['nik' => $employee->nik]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="competency_type" value="Manajerial">

                    <div class="form-group">
                        <label class="form-label">Nama Kompetensi Manajerial <span style="color:#ef4444;">*</span></label>
                        <select name="competency" class="form-control" required>
                            <option value="">-- Pilih Kompetensi --</option>
                            <option value="Vision & Bus Sense">Vision &amp; Bus Sense</option>
                            <option value="Cust. Focus">Cust. Focus</option>
                            <option value="Interpers. Skill">Interpers. Skill</option>
                            <option value="Analysis & Judgment">Analysis &amp; Judgment</option>
                            <option value="Plan. & Drvg Act.">Plan. &amp; Drvg Act.</option>
                            <option value="Leading & Motivating">Leading &amp; Motivating</option>
                            <option value="Teamwork">Teamwork</option>
                            <option value="Drive, Courg & Integrity">Drive, Courg &amp; Integrity</option>
                        </select>
                    </div>

                    <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                        <div class="form-group">
                            <label class="form-label">Level Sebelumnya <span style="color:#ef4444;">*</span></label>
                            <input type="number" name="previous_level" class="form-control" min="0" max="10" value="3" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi</label>
                            <input type="text" name="previous_desc" class="form-control" placeholder="Deskripsi level sebelumnya...">
                        </div>
                    </div>
                    <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                        <div class="form-group">
                            <label class="form-label">Level Saat Ini <span style="color:#ef4444;">*</span></label>
                            <input type="number" name="current_level" class="form-control" min="0" max="10" value="4" required oninput="calcReviewStatus(this.closest('form'))">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi</label>
                            <input type="text" name="current_desc" class="form-control" placeholder="Deskripsi level saat ini...">
                        </div>
                    </div>
                    <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                        <div class="form-group">
                            <label class="form-label">Level Target <span style="color:#ef4444;">*</span></label>
                            <input type="number" name="target_level" class="form-control" min="0" max="10" value="5" required oninput="calcReviewStatus(this.closest('form'))">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi</label>
                            <input type="text" name="target_desc" class="form-control" placeholder="Deskripsi level target...">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status Perkembangan</label>
                        <input type="text" name="status" class="form-control" value="Belum Meningkat" readonly style="background:#f8fafc;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan Reviewer</label>
                        <textarea name="reviewer_notes" class="form-control" rows="3" placeholder="Catatan evaluasi perkembangan kompetensi manajerial ini..."></textarea>
                    </div>

                    <div class="modal-footer modal-footer-standard modal-footer-end">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Tambah</button>
                    </div>
                </form>
            </div>

            {{-- Form Container C: Tambah Kompetensi Technical --}}
            <div id="tambah-review-container-c" style="display:none;">
                <form action="{{ route('karyawan.development-review.store', ['nik' => $employee->nik]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="competency_type" value="Technical">

                    <div class="form-group">
                        <label class="form-label">Nama Kompetensi Technical <span style="color:#ef4444;">*</span></label>
                        <select name="competency" class="form-control" required>
                            <option value="">-- Pilih Kompetensi --</option>
                            <option value="Vision & Bus Sense">Vision &amp; Bus Sense</option>
                            <option value="Cust. Focus">Cust. Focus</option>
                            <option value="Interpers. Skill">Interpers. Skill</option>
                            <option value="Analysis & Judgment">Analysis &amp; Judgment</option>
                            <option value="Plan. & Drvg Act.">Plan. &amp; Drvg Act.</option>
                            <option value="Leading & Motivating">Leading &amp; Motivating</option>
                            <option value="Teamwork">Teamwork</option>
                            <option value="Drive, Courg & Integrity">Drive, Courg &amp; Integrity</option>
                        </select>
                    </div>

                    <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                        <div class="form-group">
                            <label class="form-label">Level Sebelumnya <span style="color:#ef4444;">*</span></label>
                            <input type="number" name="previous_level" class="form-control" min="0" max="10" value="3" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi</label>
                            <input type="text" name="previous_desc" class="form-control" placeholder="Deskripsi level sebelumnya...">
                        </div>
                    </div>
                    <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                        <div class="form-group">
                            <label class="form-label">Level Saat Ini <span style="color:#ef4444;">*</span></label>
                            <input type="number" name="current_level" class="form-control" min="0" max="10" value="4" required oninput="calcReviewStatus(this.closest('form'))">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi</label>
                            <input type="text" name="current_desc" class="form-control" placeholder="Deskripsi level saat ini...">
                        </div>
                    </div>
                    <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                        <div class="form-group">
                            <label class="form-label">Level Target <span style="color:#ef4444;">*</span></label>
                            <input type="number" name="target_level" class="form-control" min="0" max="10" value="5" required oninput="calcReviewStatus(this.closest('form'))">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi</label>
                            <input type="text" name="target_desc" class="form-control" placeholder="Deskripsi level target...">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status Perkembangan</label>
                        <input type="text" name="status" class="form-control" value="Belum Meningkat" readonly style="background:#f8fafc;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan Reviewer</label>
                        <textarea name="reviewer_notes" class="form-control" rows="3" placeholder="Catatan evaluasi perkembangan kompetensi technical ini..."></textarea>
                    </div>

                    <div class="modal-footer modal-footer-standard modal-footer-end">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Tambah</button>
                    </div>
                </form>
            </div>

            {{-- Form Container D: Tambah Feedback Atasan Langsung (Mendukung Multi-Komentar) --}}
            <div id="tambah-review-container-d" style="display:none;">
                <form action="{{ route('karyawan.development-review.feedback.update', ['nik' => $employee->nik]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="feedback_action" value="add_new">
                    <div style="font-size:12px; font-weight:700; color:#0b2545; text-transform:uppercase; margin-bottom:10px; padding-bottom:4px; border-bottom:1px solid #e2e8f0;">
                        D. Feedback Atasan Langsung (Tambah Komentar / Evaluasi Baru)
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan Umpan Balik (Feedback Baru) <span style="color:#ef4444;">*</span></label>
                        <textarea name="review_feedback_text" class="form-control" rows="4" placeholder="Tulis catatan evaluasi atau apresiasi atasan yang baru..." required></textarea>
                        <span style="font-size:11px; color:#64748b; margin-top:3px; display:block;">Komentar baru ini akan ditambahkan ke daftar komentar feedback pada kartu Bagian D.</span>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nama Reviewer / Atasan <span style="color:#ef4444;">*</span></label>
                            <input type="text" name="review_reviewer_name" class="form-control" placeholder="Contoh: Rina Suryani" value="{{ (Auth::check() && Auth::user()->isDivisionHead()) ? Auth::user()->name : '' }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jabatan Reviewer <span style="color:#ef4444;">*</span></label>
                            <input type="text" name="review_reviewer_title" class="form-control" placeholder="Contoh: VP Engineering / HR Director" value="{{ (Auth::check() && Auth::user()->isDivisionHead()) ? (Auth::user()->position ?: trim((Auth::user()->division ?: Auth::user()->department ?: '') . ' Division Head')) : '' }}" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Pengisian Feedback <span style="color:#ef4444;">*</span></label>
                        <input type="date" name="review_date" class="form-control" value="{{ date('Y-m-d') }}" style="cursor:pointer;" onclick="if(this.showPicker){try{this.showPicker();}catch(e){}}" required>
                        <span style="font-size:11px; color:#64748b; margin-top:3px; display:block;">Pilih tanggal dari kalender pengisian feedback.</span>
                    </div>

                    <div class="modal-footer modal-footer-standard modal-footer-end">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Tambah</button>
                    </div>
                </form>
            </div>

            {{-- Form Container E: Tambah Rekomendasi Tindak Lanjut --}}
            <div id="tambah-review-container-e" style="display:none;">
                <form action="{{ route('karyawan.development-review.feedback.update', ['nik' => $employee->nik]) }}" method="POST">
                    @csrf
                    <div style="font-size:12px; font-weight:700; color:#0b2545; text-transform:uppercase; margin-bottom:10px; padding-bottom:4px; border-bottom:1px solid #e2e8f0;">
                        E. Rekomendasi Tindak Lanjut
                    </div>

                    <div class="form-group">
                        <label class="form-label">Poin Rekomendasi Tindak Lanjut Baru <span style="color:#ef4444;">*</span></label>
                        <textarea name="new_recommendation_item" class="form-control" rows="3" placeholder="Tuliskan poin rekomendasi tindak lanjut yang ingin ditambahkan..." required></textarea>
                        <span style="font-size:11px; color:#64748b; margin-top:4px; display:block;">Poin baru akan otomatis ditambahkan ke daftar rekomendasi tindak lanjut bercentang hijau.</span>
                    </div>

                    <div class="modal-footer modal-footer-standard modal-footer-end">
                        <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                        <button type="submit" class="btn-modal-action btn-modal-submit">Tambah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- 6.2 Modal Edit Hasil Pengembangan (Mendukung Bagian B, C, D, E & Hapus di Kiri Bawah) --}}
<div id="modal-edit-review" class="modal-backdrop">
    <div class="modal-card" style="max-width:680px;">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Data Pengembangan
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <div class="modal-body" style="max-height:75vh; overflow-y:auto; padding: 16px 20px 10px 20px;">
            <div class="form-group" style="margin-bottom:18px; background:#f8fafc; padding:12px 14px; border-radius:6px; border:1px solid #e2e8f0;">
                <label class="form-label" style="font-weight:700; color:#0b2545; margin-bottom:6px;">Pilih Bagian yang Ingin Diedit:</label>
                <select id="select-edit-review-section" class="form-control section-switcher" onchange="switchEditReviewSection(this.value)" style="font-weight:600; font-size:12.5px;">
                    <option value="B">B. Review per Kompetensi Manajerial</option>
                    <option value="C">C. Review per Kompetensi Technical</option>
                    <option value="D">D. Feedback Atasan Langsung</option>
                    <option value="E">E. Rekomendasi Tindak Lanjut</option>
                </select>
            </div>

            @php
                $manajerialReviewsList = $employee->developmentReviews->filter(function($r) {
                    return strtolower($r->competency_type ?? 'manajerial') !== 'technical';
                });
                $technicalReviewsList = $employee->developmentReviews->filter(function($r) {
                    return strtolower($r->competency_type ?? '') === 'technical';
                });

                // Parse feedback list
                $modalFeedbackList = [];
                $decodedModalFeedback = json_decode($employee->review_feedback_text ?? '', true);
                if (is_array($decodedModalFeedback) && !empty($decodedModalFeedback) && isset($decodedModalFeedback[0]['text'])) {
                    $modalFeedbackList = $decodedModalFeedback;
                } elseif (!empty($employee->review_feedback_text)) {
                    $modalFeedbackList = [
                        [
                            'text' => $employee->review_feedback_text,
                            'reviewer_name' => $employee->review_reviewer_name ?: 'Andi Wijaya',
                            'reviewer_title' => $employee->review_reviewer_title ?: 'Engineering Division Head',
                            'date' => $employee->review_date ?: '20 Mei 2027',
                        ]
                    ];
                } else {
                    $modalFeedbackList = [
                        [
                            'text' => 'Budi Santosoo menunjukkan perkembangan yang baik selama periode ini. Terlihat peningkatan dalam kepemimpinan, komunikasi, dan kemampuan eksekusi. Fokus selanjutnya adalah memperkuat kemampuan analisis strategis dan pengambilan keputusan berbasis data untuk siap menempati posisi Engineering Manager saat penugasan berikutnya.',
                            'reviewer_name' => 'Andi Wijaya',
                            'reviewer_title' => 'Engineering Division Head',
                            'date' => '20 Mei 2027',
                        ]
                    ];
                }

                $modalRecommendationItems = array_values(array_filter(array_map('trim', explode("\n", $employee->review_recommendations ?: ''))));
                if (empty($modalRecommendationItems)) {
                    $modalRecommendationItems = [
                        'Lanjutkan program pengembangan sesuai IDP dengan fokus pada Analysis & Judgement.',
                        'Berikan kesempatan memimpin proyek strategis yang berdampak lintas departemen.',
                        'Coaching/mentoring dengan Engineering Manager untuk mempercepat kesiapan.',
                        'Review berikutnya dilakukan pada Mei 2028.'
                    ];
                }

                if (!function_exists('toIsoDateReview')) {
                    function toIsoDateReview($dateStr) {
                        if (empty($dateStr)) return date('Y-m-d');
                        $dateStr = trim($dateStr);
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) return $dateStr;
                        $months = [
                            'januari' => '01', 'jan' => '01', 'februari' => '02', 'feb' => '02',
                            'maret' => '03', 'mar' => '03', 'april' => '04', 'apr' => '04',
                            'mei' => '05', 'may' => '05', 'juni' => '06', 'jun' => '06',
                            'juli' => '07', 'jul' => '07', 'agustus' => '08', 'agu' => '08', 'aug' => '08',
                            'september' => '09', 'sep' => '09', 'oktober' => '10', 'okt' => '10', 'oct' => '10',
                            'november' => '11', 'nov' => '11', 'desember' => '12', 'des' => '12', 'dec' => '12'
                        ];
                        if (preg_match('/^(\d{1,2})\s+([a-zA-Z]+)\s+(\d{4})$/', $dateStr, $matches)) {
                            $day = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
                            $monthKey = strtolower($matches[2]);
                            $month = $months[$monthKey] ?? '05';
                            $year = $matches[3];
                            return "$year-$month-$day";
                        }
                        $ts = strtotime($dateStr);
                        return $ts ? date('Y-m-d', $ts) : date('Y-m-d');
                    }
                }
            @endphp

            {{-- Form Container B: Edit Kompetensi Manajerial --}}
            <div id="edit-review-container-b">
                @if($manajerialReviewsList->isNotEmpty())
                    <form id="form-edit-review-b" action="" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="competency_type" value="Manajerial">

                        <div class="form-group">
                            <label class="form-label">Pilih Kompetensi Manajerial yang Ingin Diedit:</label>
                            <select id="select-edit-review-item-b" class="form-control">
                                @foreach($manajerialReviewsList as $rev)
                                    <option value="{{ $rev->id }}"
                                            data-comp="{{ $rev->competency }}"
                                            data-type="Manajerial"
                                            data-period="{{ $rev->period }}"
                                            data-prev="{{ $rev->previous_level }}"
                                            data-prev-desc="{{ $rev->previous_desc ?? '' }}"
                                            data-curr="{{ $rev->current_level }}"
                                            data-curr-desc="{{ $rev->current_desc ?? '' }}"
                                            data-target="{{ $rev->target_level }}"
                                            data-target-desc="{{ $rev->target_desc ?? '' }}"
                                            data-status="{{ $rev->status }}"
                                            data-notes="{{ $rev->reviewer_notes }}">
                                        #{{ $loop->iteration }} - {{ $rev->competency }} (Level {{ $rev->previous_level }} &rarr; {{ $rev->current_level }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Nama Kompetensi <span style="color:#ef4444;">*</span></label>
                            <select id="edit-review-b-comp" name="competency" class="form-control" required>
                                <option value="">-- Pilih Kompetensi --</option>
                                <option value="Vision & Bus Sense">Vision &amp; Bus Sense</option>
                                <option value="Cust. Focus">Cust. Focus</option>
                                <option value="Interpers. Skill">Interpers. Skill</option>
                                <option value="Analysis & Judgment">Analysis &amp; Judgment</option>
                                <option value="Plan. & Drvg Act.">Plan. &amp; Drvg Act.</option>
                                <option value="Leading & Motivating">Leading &amp; Motivating</option>
                                <option value="Teamwork">Teamwork</option>
                                <option value="Drive, Courg & Integrity">Drive, Courg &amp; Integrity</option>
                            </select>
                        </div>

                        <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                            <div class="form-group">
                                <label class="form-label">Level Sebelumnya <span style="color:#ef4444;">*</span></label>
                                <input type="number" id="edit-review-b-prev" name="previous_level" class="form-control" min="0" max="10" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deskripsi</label>
                                <input type="text" id="edit-review-b-prev-desc" name="previous_desc" class="form-control" placeholder="Deskripsi level sebelumnya...">
                            </div>
                        </div>
                        <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                            <div class="form-group">
                                <label class="form-label">Level Saat Ini <span style="color:#ef4444;">*</span></label>
                                <input type="number" id="edit-review-b-curr" name="current_level" class="form-control" min="0" max="10" required oninput="calcReviewStatus(this.closest('form'))">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deskripsi</label>
                                <input type="text" id="edit-review-b-curr-desc" name="current_desc" class="form-control" placeholder="Deskripsi level saat ini...">
                            </div>
                        </div>
                        <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                            <div class="form-group">
                                <label class="form-label">Level Target <span style="color:#ef4444;">*</span></label>
                                <input type="number" id="edit-review-b-target" name="target_level" class="form-control" min="0" max="10" required oninput="calcReviewStatus(this.closest('form'))">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deskripsi</label>
                                <input type="text" id="edit-review-b-target-desc" name="target_desc" class="form-control" placeholder="Deskripsi level target...">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Status Perkembangan</label>
                            <input type="text" id="edit-review-b-status" name="status" class="form-control" readonly style="background:#f8fafc;">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Catatan Reviewer</label>
                            <textarea id="edit-review-b-notes" name="reviewer_notes" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="modal-footer modal-footer-standard modal-footer-between">
                            <button type="button" class="btn-modal-action btn-modal-delete" id="btn-delete-review-b-from-edit">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                Hapus
                            </button>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                                <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui</button>
                            </div>
                        </div>
                    </form>
                @else
                    <div style="text-align:center; padding:24px; color:#64748b; font-size:12px;">
                        Belum ada review kompetensi manajerial. Silakan pilih bagian <strong>B</strong> di menu Tambah untuk menambahkan.
                    </div>
                @endif
            </div>

            {{-- Form Container C: Edit Kompetensi Technical --}}
            <div id="edit-review-container-c" style="display:none;">
                @if($technicalReviewsList->isNotEmpty())
                    <form id="form-edit-review-c" action="" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="competency_type" value="Technical">

                        <div class="form-group">
                            <label class="form-label">Pilih Kompetensi Technical yang Ingin Diedit:</label>
                            <select id="select-edit-review-item-c" class="form-control">
                                @foreach($technicalReviewsList as $rev)
                                    <option value="{{ $rev->id }}"
                                            data-comp="{{ $rev->competency }}"
                                            data-type="Technical"
                                            data-period="{{ $rev->period }}"
                                            data-prev="{{ $rev->previous_level }}"
                                            data-prev-desc="{{ $rev->previous_desc ?? '' }}"
                                            data-curr="{{ $rev->current_level }}"
                                            data-curr-desc="{{ $rev->current_desc ?? '' }}"
                                            data-target="{{ $rev->target_level }}"
                                            data-target-desc="{{ $rev->target_desc ?? '' }}"
                                            data-status="{{ $rev->status }}"
                                            data-notes="{{ $rev->reviewer_notes }}">
                                        #{{ $loop->iteration }} - {{ $rev->competency }} (Level {{ $rev->previous_level }} &rarr; {{ $rev->current_level }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Nama Kompetensi <span style="color:#ef4444;">*</span></label>
                            <select id="edit-review-c-comp" name="competency" class="form-control" required>
                                <option value="">-- Pilih Kompetensi --</option>
                                <option value="Vision & Bus Sense">Vision &amp; Bus Sense</option>
                                <option value="Cust. Focus">Cust. Focus</option>
                                <option value="Interpers. Skill">Interpers. Skill</option>
                                <option value="Analysis & Judgment">Analysis &amp; Judgment</option>
                                <option value="Plan. & Drvg Act.">Plan. &amp; Drvg Act.</option>
                                <option value="Leading & Motivating">Leading &amp; Motivating</option>
                                <option value="Teamwork">Teamwork</option>
                                <option value="Drive, Courg & Integrity">Drive, Courg &amp; Integrity</option>
                            </select>
                        </div>

                        <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                            <div class="form-group">
                                <label class="form-label">Level Sebelumnya <span style="color:#ef4444;">*</span></label>
                                <input type="number" id="edit-review-c-prev" name="previous_level" class="form-control" min="0" max="10" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deskripsi</label>
                                <input type="text" id="edit-review-c-prev-desc" name="previous_desc" class="form-control" placeholder="Deskripsi level sebelumnya...">
                            </div>
                        </div>
                        <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                            <div class="form-group">
                                <label class="form-label">Level Saat Ini <span style="color:#ef4444;">*</span></label>
                                <input type="number" id="edit-review-c-curr" name="current_level" class="form-control" min="0" max="10" required oninput="calcReviewStatus(this.closest('form'))">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deskripsi</label>
                                <input type="text" id="edit-review-c-curr-desc" name="current_desc" class="form-control" placeholder="Deskripsi level saat ini...">
                            </div>
                        </div>
                        <div class="form-row" style="grid-template-columns: 1fr 2fr; gap:10px; margin-bottom:10px;">
                            <div class="form-group">
                                <label class="form-label">Level Target <span style="color:#ef4444;">*</span></label>
                                <input type="number" id="edit-review-c-target" name="target_level" class="form-control" min="0" max="10" required oninput="calcReviewStatus(this.closest('form'))">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deskripsi</label>
                                <input type="text" id="edit-review-c-target-desc" name="target_desc" class="form-control" placeholder="Deskripsi level target...">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Status Perkembangan</label>
                            <input type="text" id="edit-review-c-status" name="status" class="form-control" readonly style="background:#f8fafc;">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Catatan Reviewer</label>
                            <textarea id="edit-review-c-notes" name="reviewer_notes" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="modal-footer modal-footer-standard modal-footer-between">
                            <button type="button" class="btn-modal-action btn-modal-delete" id="btn-delete-review-c-from-edit">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                Hapus
                            </button>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                                <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui</button>
                            </div>
                        </div>
                    </form>
                @else
                    <div style="text-align:center; padding:24px; color:#64748b; font-size:12px;">
                        Belum ada review kompetensi technical. Silakan pilih bagian <strong>C</strong> di menu Tambah untuk menambahkan.
                    </div>
                @endif
            </div>

            {{-- Form Container D: Edit Feedback Atasan Langsung --}}
            <div id="edit-review-container-d" style="display:none;">
                <form id="form-edit-review-d" action="{{ route('karyawan.development-review.feedback.update', ['nik' => $employee->nik]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="feedback_action" id="edit-feedback-action" value="update_item">
                    <input type="hidden" name="feedback_index" id="edit-feedback-index" value="0">

                    <div style="font-size:12px; font-weight:700; color:#0b2545; text-transform:uppercase; margin-bottom:10px; padding-bottom:4px; border-bottom:1px solid #e2e8f0;">
                        D. Feedback Atasan Langsung
                    </div>

                    @if(count($modalFeedbackList) > 1)
                        <div class="form-group" style="background:#f8fafc; padding:10px 12px; border-radius:6px; border:1px solid #e2e8f0; margin-bottom:12px;">
                            <label class="form-label" style="font-size:11.5px; font-weight:700; color:#475569; margin-bottom:4px;">Pilih Komentar Feedback yang Ingin Diedit / Dihapus:</label>
                            <select id="select-edit-feedback-item" class="form-control" style="font-size:12px; font-weight:600;">
                                @foreach($modalFeedbackList as $idx => $fb)
                                    <option value="{{ $idx }}"
                                            data-text="{{ $fb['text'] }}"
                                            data-reviewer="{{ $fb['reviewer_name'] }}"
                                            data-title="{{ $fb['reviewer_title'] }}"
                                            data-date="{{ toIsoDateReview($fb['date'] ?? '') }}">
                                        Komentar #{{ $loop->iteration }} - {{ $fb['reviewer_name'] }} ({{ $fb['date'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div style="font-size:11.5px; color:#64748b; margin-bottom:10px;">
                            Mengedit komentar feedback dari: <strong id="edit-feedback-active-label">{{ $modalFeedbackList[0]['reviewer_name'] ?? 'Andi Wijaya' }}</strong>
                        </div>
                    @endif

                    <div class="form-group">
                        <label class="form-label">Catatan Umpan Balik (Feedback) <span style="color:#ef4444;">*</span></label>
                        <textarea id="edit-feedback-text" name="review_feedback_text" class="form-control" rows="4" placeholder="Tulis catatan evaluasi dan apresiasi atasan terhadap capaian karyawan..." required>{{ $modalFeedbackList[0]['text'] ?? '' }}</textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nama Reviewer / Atasan</label>
                            <input type="text" id="edit-feedback-reviewer" name="review_reviewer_name" class="form-control" value="{{ $modalFeedbackList[0]['reviewer_name'] ?? 'Andi Wijaya' }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jabatan Reviewer</label>
                            <input type="text" id="edit-feedback-title" name="review_reviewer_title" class="form-control" value="{{ $modalFeedbackList[0]['reviewer_title'] ?? 'Engineering Division Head' }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Pengisian Feedback <span style="color:#ef4444;">*</span></label>
                        <input type="date" id="edit-feedback-date" name="review_date" class="form-control" value="{{ toIsoDateReview($modalFeedbackList[0]['date'] ?? '') }}" style="cursor:pointer;" onclick="if(this.showPicker){try{this.showPicker();}catch(e){}}" required>
                        <span style="font-size:11px; color:#64748b; margin-top:3px; display:block;">Pilih tanggal dari kalender pengisian feedback.</span>
                    </div>

                    <div class="modal-footer modal-footer-standard modal-footer-between">
                        <button type="button" class="btn-modal-action btn-modal-delete" id="btn-delete-feedback-from-edit">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            Hapus
                        </button>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                            <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui</button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Form Container E: Edit Rekomendasi Tindak Lanjut --}}
            <div id="edit-review-container-e" style="display:none;">
                <form id="form-edit-review-e" action="{{ route('karyawan.development-review.feedback.update', ['nik' => $employee->nik]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="recommendation_action" id="edit-rec-action" value="update_all">
                    <input type="hidden" name="delete_recommendation_index" id="delete-rec-index" value="">

                    <div style="font-size:12px; font-weight:700; color:#0b2545; text-transform:uppercase; margin-bottom:10px; padding-bottom:4px; border-bottom:1px solid #e2e8f0;">
                        E. Rekomendasi Tindak Lanjut
                    </div>

                    @if(!empty($modalRecommendationItems))
                        <div class="form-group" style="background:#f8fafc; padding:10px 12px; border-radius:6px; border:1px solid #e2e8f0; margin-bottom:12px;">
                            <label class="form-label" style="font-size:11.5px; font-weight:700; color:#475569; margin-bottom:4px;">Pilih Poin yang Ingin Dihapus Spesifik (Opsional):</label>
                            <select id="select-delete-rec-item" class="form-control" style="font-size:12px; font-weight:600;">
                                <option value="">-- Hapus Semua / Pilih Poin Spesifik di Bawah --</option>
                                @foreach($modalRecommendationItems as $idx => $recItem)
                                    <option value="{{ $idx }}" data-text="{{ $recItem }}">
                                        Poin #{{ $loop->iteration }}: {{ Str::limit($recItem, 65) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="form-group">
                        <input type="hidden" id="edit-rec-index-input" name="edit_recommendation_index" value="">
                        <label class="form-label">Daftar Rekomendasi Tindak Lanjut <span style="color:#ef4444;">*</span></label>
                        <textarea id="edit-recommendations-textarea" name="review_recommendations" class="form-control" rows="6" data-all-text="{{ $employee->review_recommendations ?: implode("\n", $modalRecommendationItems) }}" placeholder="Tulis setiap rekomendasi pada baris baru (tiap baris otomatis menjadi poin bercentang hijau)..." required>{{ $employee->review_recommendations ?: implode("\n", $modalRecommendationItems) }}</textarea>
                        <span style="font-size:11px; color:#64748b; margin-top:4px; display:block;">Tips: Tekan Enter untuk menambah baris poin rekomendasi baru.</span>
                    </div>

                    <div class="modal-footer modal-footer-standard modal-footer-between">
                        <button type="button" class="btn-modal-action btn-modal-delete" id="btn-delete-recommendation-from-edit">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            Hapus
                        </button>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                            <button type="submit" class="btn-modal-action btn-modal-submit">Perbarui</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Hidden Form Delete Review Langsung dari Modal Edit --}}
<form id="form-delete-review-direct" action="" method="POST" style="display:none;">
    @csrf
    @method('DELETE')
</form>

<script>
    (function() {
        const selRec = document.getElementById('select-delete-rec-item');
        const txtRec = document.getElementById('edit-recommendations-textarea');
        const idxInput = document.getElementById('edit-rec-index-input');
        if (selRec && txtRec) {
            selRec.addEventListener('change', function() {
                if (this.value !== '') {
                    const opt = this.options[this.selectedIndex];
                    txtRec.value = opt.getAttribute('data-text') || '';
                    if (idxInput) idxInput.value = this.value;
                } else {
                    txtRec.value = txtRec.getAttribute('data-all-text') || '';
                    if (idxInput) idxInput.value = '';
                }
            });
        }
    })();

    window.switchTambahReviewSection = function(section) {
        ['b', 'c', 'd', 'e'].forEach(function(s) {
            const el = document.getElementById('tambah-review-container-' + s);
            if (el) el.style.display = (s === section.toLowerCase()) ? 'block' : 'none';
        });
    };

    window.switchEditReviewSection = function(section) {
        ['b', 'c', 'd', 'e'].forEach(function(s) {
            const el = document.getElementById('edit-review-container-' + s);
            if (el) el.style.display = (s === section.toLowerCase()) ? 'block' : 'none';
        });
        if (section.toLowerCase() === 'b' && typeof window.updateEditReviewB === 'function') window.updateEditReviewB();
        if (section.toLowerCase() === 'c' && typeof window.updateEditReviewC === 'function') window.updateEditReviewC();
        if (section.toLowerCase() === 'd' && typeof window.updateEditReviewD === 'function') window.updateEditReviewD();
    };

    document.addEventListener('DOMContentLoaded', function() {
        const nik = '{{ $employee->nik }}';

        // Pre-fill Edit Bagian B (Manajerial)
        const selectB = document.getElementById('select-edit-review-item-b');
        const formB = document.getElementById('form-edit-review-b');
        const btnDeleteB = document.getElementById('btn-delete-review-b-from-edit');

        if (selectB && formB) {
            const updateB = function() {
                const opt = selectB.selectedOptions[0];
                if (!opt) return;
                formB.action = `/karyawan/${nik}/development-review/${opt.value}`;
                const compIn = document.getElementById('edit-review-b-comp');
                const periodIn = document.getElementById('edit-review-b-period');
                const prevIn = document.getElementById('edit-review-b-prev');
                const prevDescIn = document.getElementById('edit-review-b-prev-desc');
                const currIn = document.getElementById('edit-review-b-curr');
                const currDescIn = document.getElementById('edit-review-b-curr-desc');
                const targetIn = document.getElementById('edit-review-b-target');
                const targetDescIn = document.getElementById('edit-review-b-target-desc');
                const statusIn = document.getElementById('edit-review-b-status');
                const notesIn = document.getElementById('edit-review-b-notes');

                if (compIn) compIn.value = opt.getAttribute('data-comp') || '';
                if (periodIn) periodIn.value = opt.getAttribute('data-period') || '';
                if (prevIn) prevIn.value = opt.getAttribute('data-prev') || '0';
                if (prevDescIn) prevDescIn.value = (opt.getAttribute('data-prev-desc') || '') === '-' ? '' : (opt.getAttribute('data-prev-desc') || '');
                if (currIn) currIn.value = opt.getAttribute('data-curr') || '0';
                if (currDescIn) currDescIn.value = (opt.getAttribute('data-curr-desc') || '') === '-' ? '' : (opt.getAttribute('data-curr-desc') || '');
                if (targetIn) targetIn.value = opt.getAttribute('data-target') || '0';
                if (targetDescIn) targetDescIn.value = (opt.getAttribute('data-target-desc') || '') === '-' ? '' : (opt.getAttribute('data-target-desc') || '');
                if (statusIn) statusIn.value = opt.getAttribute('data-status') || '';
                if (notesIn) notesIn.value = opt.getAttribute('data-notes') || '';
            };
            window.updateEditReviewB = updateB;
            selectB.addEventListener('change', updateB);
            updateB();
        }

        if (btnDeleteB && selectB) {
            btnDeleteB.addEventListener('click', function() {
                const opt = selectB.selectedOptions[0];
                if (!opt) return;
                const compName = opt.getAttribute('data-comp') || opt.textContent.trim();
                if (confirm(`Apakah Anda yakin ingin menghapus review kompetensi manajerial "${compName}"?`)) {
                    const formDel = document.getElementById('form-delete-review-direct');
                    if (formDel) {
                        formDel.action = `/karyawan/${nik}/development-review/${opt.value}`;
                        formDel.submit();
                    }
                }
            });
        }

        // Pre-fill Edit Bagian C (Technical)
        const selectC = document.getElementById('select-edit-review-item-c');
        const formC = document.getElementById('form-edit-review-c');
        const btnDeleteC = document.getElementById('btn-delete-review-c-from-edit');

        if (selectC && formC) {
            const updateC = function() {
                const opt = selectC.selectedOptions[0];
                if (!opt) return;
                formC.action = `/karyawan/${nik}/development-review/${opt.value}`;
                const compIn = document.getElementById('edit-review-c-comp');
                const periodIn = document.getElementById('edit-review-c-period');
                const prevIn = document.getElementById('edit-review-c-prev');
                const prevDescIn = document.getElementById('edit-review-c-prev-desc');
                const currIn = document.getElementById('edit-review-c-curr');
                const currDescIn = document.getElementById('edit-review-c-curr-desc');
                const targetIn = document.getElementById('edit-review-c-target');
                const targetDescIn = document.getElementById('edit-review-c-target-desc');
                const statusIn = document.getElementById('edit-review-c-status');
                const notesIn = document.getElementById('edit-review-c-notes');

                if (compIn) compIn.value = opt.getAttribute('data-comp') || '';
                if (periodIn) periodIn.value = opt.getAttribute('data-period') || '';
                if (prevIn) prevIn.value = opt.getAttribute('data-prev') || '0';
                if (prevDescIn) prevDescIn.value = (opt.getAttribute('data-prev-desc') || '') === '-' ? '' : (opt.getAttribute('data-prev-desc') || '');
                if (currIn) currIn.value = opt.getAttribute('data-curr') || '0';
                if (currDescIn) currDescIn.value = (opt.getAttribute('data-curr-desc') || '') === '-' ? '' : (opt.getAttribute('data-curr-desc') || '');
                if (targetIn) targetIn.value = opt.getAttribute('data-target') || '0';
                if (targetDescIn) targetDescIn.value = (opt.getAttribute('data-target-desc') || '') === '-' ? '' : (opt.getAttribute('data-target-desc') || '');
                if (statusIn) statusIn.value = opt.getAttribute('data-status') || '';
                if (notesIn) notesIn.value = opt.getAttribute('data-notes') || '';
            };
            window.updateEditReviewC = updateC;
            selectC.addEventListener('change', updateC);
            updateC();
        }

        if (btnDeleteC && selectC) {
            btnDeleteC.addEventListener('click', function() {
                const opt = selectC.selectedOptions[0];
                if (!opt) return;
                const compName = opt.getAttribute('data-comp') || opt.textContent.trim();
                if (confirm(`Apakah Anda yakin ingin menghapus review kompetensi technical "${compName}"?`)) {
                    const formDel = document.getElementById('form-delete-review-direct');
                    if (formDel) {
                        formDel.action = `/karyawan/${nik}/development-review/${opt.value}`;
                        formDel.submit();
                    }
                }
            });
        }

        // Edit Bagian D (Feedback): Switch antar komentar & tombol Hapus
        const selectFeedbackD = document.getElementById('select-edit-feedback-item');
        const formD = document.getElementById('form-edit-review-d');
        const btnDeleteD = document.getElementById('btn-delete-feedback-from-edit');

        if (selectFeedbackD) {
            const updateD = function() {
                const opt = selectFeedbackD.selectedOptions[0];
                if (!opt) return;
                const textIn = document.getElementById('edit-feedback-text');
                const reviewerIn = document.getElementById('edit-feedback-reviewer');
                const titleIn = document.getElementById('edit-feedback-title');
                const dateIn = document.getElementById('edit-feedback-date');
                const indexIn = document.getElementById('edit-feedback-index');

                if (textIn) textIn.value = opt.getAttribute('data-text') || '';
                if (reviewerIn) reviewerIn.value = opt.getAttribute('data-reviewer') || '';
                if (titleIn) titleIn.value = opt.getAttribute('data-title') || '';
                if (dateIn) dateIn.value = opt.getAttribute('data-date') || '';
                if (indexIn) indexIn.value = opt.value;
            };
            window.updateEditReviewD = updateD;
            selectFeedbackD.addEventListener('change', updateD);
            updateD();
        }

        if (btnDeleteD && formD) {
            btnDeleteD.addEventListener('click', function() {
                const reviewerName = document.getElementById('edit-feedback-reviewer') ? document.getElementById('edit-feedback-reviewer').value : 'atasan';
                if (confirm(`Apakah Anda yakin ingin menghapus komentar feedback dari "${reviewerName}"?`)) {
                    const actionIn = document.getElementById('edit-feedback-action');
                    if (actionIn) actionIn.value = 'delete_item';
                    formD.submit();
                }
            });
        }

        // Edit Bagian E (Rekomendasi): Tombol Hapus spesifik atau seluruh rekomendasi
        const btnDeleteE = document.getElementById('btn-delete-recommendation-from-edit');
        const formE = document.getElementById('form-edit-review-e');
        const selectDeleteRecE = document.getElementById('select-delete-rec-item');

        if (btnDeleteE && formE) {
            btnDeleteE.addEventListener('click', function() {
                const actionIn = document.getElementById('edit-rec-action');
                const deleteIdxIn = document.getElementById('delete-rec-index');
                const selectedVal = selectDeleteRecE ? selectDeleteRecE.value : '';

                if (selectedVal !== '') {
                    const opt = selectDeleteRecE.selectedOptions[0];
                    const pointTitle = opt ? opt.textContent.trim() : `Poin #${parseInt(selectedVal) + 1}`;
                    if (confirm(`Apakah Anda yakin ingin menghapus ${pointTitle}?`)) {
                        if (actionIn) actionIn.value = 'delete_item';
                        if (deleteIdxIn) deleteIdxIn.value = selectedVal;
                        formE.submit();
                    }
                } else {
                    if (confirm('Apakah Anda yakin ingin menghapus / mengosongkan seluruh rekomendasi tindak lanjut?')) {
                        if (actionIn) actionIn.value = 'delete_item';
                        if (deleteIdxIn) deleteIdxIn.value = '';
                        formE.submit();
                    }
                }
            });
        }
    });
</script>

{{-- 9. Modal Riwayat Perubahan Umum --}}
<div id="modal-riwayat-perubahan" class="modal-backdrop">
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                Log Riwayat Perubahan Terakhir
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <div style="display:flex; flex-direction:column; gap:12px; font-size:12px;">
                <div style="padding:10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:4px;">
                    <div style="font-weight:700; color:#0f172a;">Pembaruan Profil & Grade</div>
                    <div style="font-size:11px; color:#64748b;">April 2026 oleh <strong>HR Admin</strong></div>
                    <div style="margin-top:4px; color:#334155;">Kenaikan grade reguler ke JC4 / G4-2 disetujui.</div>
                </div>
                <div style="padding:10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:4px;">
                    <div style="font-weight:700; color:#0f172a;">Evaluasi POTASS & Asesmen Talenta</div>
                    <div style="font-size:11px; color:#64748b;">Agustus 2026 oleh <strong>HR Development</strong></div>
                    <div style="margin-top:4px; color:#334155;">Skor POTASS meningkat ke 106% (Kategori High).</div>
                </div>
                <div style="padding:10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:4px;">
                    <div style="font-weight:700; color:#0f172a;">Penyusunan Individual Career Plan (ICP)</div>
                    <div style="font-size:11px; color:#64748b;">September 2026 oleh <strong>Division Head</strong></div>
                    <div style="margin-top:4px; color:#334155;">Jalur karir Managerial dikonfirmasi dengan target posisi Engineering Manager.</div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-modal-close>Tutup</button>
        </div>
    </div>
</div>

{{-- 10. Modal Ubah Foto Profil (Super Admin & HR Admin) --}}
<div id="modal-ubah-foto" class="modal-backdrop">
    <div class="modal-card" style="max-width: 500px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #0b233e 0%, #1e3a8a 100%);">
            <div class="modal-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>
                Ubah Foto Profil Karyawan
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form action="{{ route('karyawan.avatar.update', ['nik' => $employee->nik]) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; padding:10px 14px; margin-bottom:16px; font-size:12px; color:#1e40af; display:flex; align-items:center; gap:8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    <span>Fitur ubah foto dapat digunakan oleh <strong>Super Admin</strong> dan <strong>HR Admin</strong>.</span>
                </div>

                {{-- Current Avatar Preview --}}
                <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; margin-bottom:20px; gap:8px;">
                    <div style="position:relative;">
                        <img id="avatar-preview-display" src="{{ asset($employee->avatar ?: 'images/avatar-budi.png') }}" alt="{{ $employee->name }}" style="width:90px; height:90px; border-radius:50%; object-fit:cover; border:3px solid #2563eb; box-shadow:0 4px 10px rgba(0,0,0,0.15);">
                    </div>
                    <span style="font-size:12px; font-weight:600; color:#334155;">{{ $employee->name }} (NRP: {{ $employee->nik }})</span>
                </div>

                {{-- Option 1: File Upload --}}
                <div class="form-group" style="margin-bottom:18px;">
                    <label class="form-label" style="font-weight:700;">Unggah & Sesuaikan Foto Baru</label>
                    <input type="file" name="avatar_file" id="modal-avatar-file-input" class="form-control" accept="image/jpeg,image/png,image/webp,image/jpg" onchange="handleModalAvatarChange(this)">
                    <input type="hidden" name="cropped_avatar" id="modal-avatar-cropped-input" value="">
                    <span style="font-size:11px; color:#64748b; margin-top:4px; display:block;">Pilih foto untuk membuka alat pemotong & penyesuai posisi (zoom/pan) agar tidak terpotong.</span>
                </div>


                <div style="display:flex; align-items:center; text-align:center; margin:16px 0 12px; color:#94a3b8; font-size:11px; font-weight:700; text-transform:uppercase;">
                    <span style="flex:1; border-bottom:1px solid #e2e8f0;"></span>
                    <span style="padding:0 10px;">Atau Pilih Foto Preset</span>
                    <span style="flex:1; border-bottom:1px solid #e2e8f0;"></span>
                </div>

                {{-- Option 2: Preset Avatars --}}
                <input type="hidden" name="preset_avatar" id="input-preset-avatar" value="">
                <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:10px; margin-bottom:8px;">
                    @php
                        $presets = [
                            ['label' => 'Budi', 'path' => '/images/avatar-budi.png'],
                            ['label' => 'Siti', 'path' => '/images/avatar-siti.png'],
                            ['label' => 'Ahmad', 'path' => '/images/avatar-ahmad.png'],
                            ['label' => 'Dewi', 'path' => '/images/avatar-dewi.png'],
                        ];
                    @endphp
                    @foreach($presets as $p)
                        <div 
                            class="preset-avatar-option {{ $employee->avatar === $p['path'] ? 'active' : '' }}" 
                            onclick="selectPresetAvatar('{{ $p['path'] }}', this)"
                            style="border:2px solid #e2e8f0; border-radius:8px; padding:8px 4px; text-align:center; cursor:pointer; transition:all 0.2s;"
                        >
                            <img src="{{ asset($p['path']) }}" alt="{{ $p['label'] }}" style="width:46px; height:46px; border-radius:50%; object-fit:cover; margin:0 auto 4px; display:block;">
                            <div style="font-size:11px; font-weight:600; color:#334155;">{{ $p['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary" style="background:#0b233e;">Simpan Foto Profil</button>
            </div>
        </form>
    </div>
</div>

<script>
function calcReviewStatus(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="target_level"]');
    const statusEl = form.querySelector('[name="status"]');
    if (!currEl || !targetEl || !statusEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const diff = curr - target;
    statusEl.value = diff > 0 ? 'Meningkat' : (diff === 0 ? 'Stabil' : 'Belum Meningkat');
}
</script>

