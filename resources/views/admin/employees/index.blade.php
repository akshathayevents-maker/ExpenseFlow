<x-admin-layout title="Employees">

@php
$hasFilters = $search || $role || $status;
$activeFilterCount = ($role ? 1 : 0) + ($status ? 1 : 0);

$roleTones = [
    'manager'  => 'gold',
    'employee' => 'neutral',
];
@endphp

@push('styles')
<style>
/* ══════════════════════════════════════════════════════════════════
   EMPLOYEES — reuses the application's existing design tokens/
   components (x-ds.hero, x-ds.kpi-card, ef-input, ef-btn, x-premium.chip
   — resources/css/app.css) rather than a page-specific palette. Only the
   employee-row layout and the compact filter panel need page-scoped
   CSS below; everything else is a shared class.
   ══════════════════════════════════════════════════════════════════ */

.ef-emp-toolbar-row { display: flex; gap: 8px; align-items: center; margin-bottom: 10px; flex-wrap: wrap; }
.ef-emp-search-wrap { position: relative; flex: 1; min-width: 220px; }
.ef-emp-search-icon {
    position: absolute; left: .8rem; top: 50%; transform: translateY(-50%);
    color: var(--ef-faint); font-size: .85rem; pointer-events: none;
}
.ef-emp-search-wrap .ef-input { padding-left: 2.2rem; }

.ef-emp-filter-toggle {
    position: relative;
}
.ef-emp-filter-badge {
    position: absolute; top: -6px; right: -6px;
    background: var(--ef-emerald); color: #fff;
    font-size: .62rem; font-weight: 800; line-height: 1;
    border-radius: 999px; min-width: 16px; height: 16px;
    display: flex; align-items: center; justify-content: center; padding: 0 3px;
}

.ef-emp-filter-panel {
    background: var(--ef-surface); border: 1px solid var(--ef-border);
    border-radius: var(--ef-radius); box-shadow: var(--ef-shadow);
    padding: 14px 16px; margin-bottom: 10px;
}
.ef-emp-filter-section + .ef-emp-filter-section { margin-top: 12px; }
.ef-emp-filter-label {
    font-size: .68rem; font-weight: 760; letter-spacing: .08em; text-transform: uppercase;
    color: var(--ef-faint); margin-bottom: 8px;
}
.ef-emp-chips { display: flex; flex-wrap: wrap; gap: 7px; }
.ef-emp-chip-btn {
    display: inline-flex; align-items: center; gap: 5px;
    min-height: 36px; padding: 6px 14px; border-radius: 20px;
    border: 1.5px solid var(--ef-border); background: var(--ef-surface-2);
    color: var(--ef-muted); font-size: .82rem; font-weight: 650; cursor: pointer;
    transition: all .15s var(--ef-ease); white-space: nowrap;
}
.ef-emp-chip-btn:hover { border-color: var(--ef-border-strong); color: var(--ef-ink); }
.ef-emp-chip-btn.--active {
    background: var(--ef-emerald); border-color: var(--ef-emerald); color: #fff;
}
.ef-emp-filter-footer { display: flex; justify-content: flex-end; margin-top: 12px; }

/* ── Employee directory list ─────────────────────────────────────── */
.ef-emp-list-head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 12px 18px; border-bottom: 1px solid var(--ef-border);
    gap: 10px;
}
.ef-emp-list-title { font-size: .68rem; font-weight: 760; letter-spacing: .1em; text-transform: uppercase; color: var(--ef-faint); }
.ef-emp-list-count { font-size: .78rem; color: var(--ef-muted); }

.ef-emp-row {
    display: flex; flex-direction: column; gap: 10px;
    padding: 14px 18px; border-bottom: 1px solid var(--ef-border);
    transition: background .14s var(--ef-ease);
}
.ef-emp-row:last-child { border-bottom: none; }
.ef-emp-row:hover { background: var(--ef-surface-2); }

.ef-emp-row-main {
    display: flex; align-items: center; gap: 12px; min-width: 0;
    text-decoration: none; color: inherit; border-radius: 8px;
}
.ef-emp-row-main:focus-visible { outline: 2px solid var(--ef-emerald); outline-offset: 2px; }
.ef-emp-avatar {
    width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
    background: linear-gradient(135deg, #1a6645, #22845a);
    color: #fff; font-size: .78rem; font-weight: 780; letter-spacing: .02em;
    display: flex; align-items: center; justify-content: center;
}
.ef-emp-identity { min-width: 0; flex: 1; }
.ef-emp-name { font-size: .92rem; font-weight: 720; color: var(--ef-ink); line-height: 1.25; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ef-emp-email { font-size: .78rem; color: var(--ef-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 1px; }

.ef-emp-row-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-left: 54px; }
.ef-emp-row-chips { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }

.ef-emp-more-btn {
    width: 36px; height: 36px; border-radius: 9px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    background: transparent; border: 1px solid var(--ef-border);
    color: var(--ef-muted); transition: all .15s var(--ef-ease);
}
.ef-emp-more-btn:hover { border-color: var(--ef-border-strong); color: var(--ef-ink); background: var(--ef-surface-2); }

@media (min-width: 640px) {
    .ef-emp-row { flex-direction: row; align-items: center; padding: 12px 18px; }
    .ef-emp-row-main { flex: 1 1 auto; }
    .ef-emp-row-foot { padding-left: 0; flex: 0 0 auto; gap: 16px; }
}

.ef-emp-pagination { display: flex; justify-content: center; margin-top: 14px; }
.ef-emp-pagination .pagination { gap: 4px; margin: 0; }
.ef-emp-pagination .page-link {
    border-radius: 10px !important; font-size: .78rem; font-weight: 650;
    height: 34px; line-height: 34px; min-width: 34px; padding: 0 9px; text-align: center;
}
.ef-emp-pagination .active .page-link { background: var(--ef-ink); border-color: var(--ef-ink); color: #fffdfa; }

/* ── redesign ── */
.em-hero{border-radius:22px;padding:20px;margin-bottom:14px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:flex;flex-direction:column;gap:14px}
.em-hero-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap}
.em-hero small{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.em-hero h1{margin:2px 0;font-size:1.6rem;font-weight:850;color:#fff}
.em-hero p{margin:0;font-size:.82rem;color:rgba(255,255,255,.65)}
.em-add{display:inline-flex;gap:8px;align-items:center;padding:10px 16px;border-radius:12px;background:var(--ef-gold);color:var(--ef-ink);font-weight:850;text-decoration:none}
.em-today{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.em-t{padding:12px 14px;border-radius:14px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);color:#fff;text-decoration:none;border-top:3px solid var(--c)}
.em-t strong{display:block;font-size:1.6rem;font-weight:850;line-height:1.1}.em-t span{font-size:.76rem;color:rgba(255,255,255,.7)}
.em-t.--hot{background:color-mix(in srgb,var(--ef-danger) 22%,transparent);border-color:color-mix(in srgb,var(--ef-danger) 50%,transparent)}
.em-meta{display:flex;flex-wrap:wrap;gap:6px 16px;font-size:.78rem;color:rgba(255,255,255,.65)}
.em-meta b{color:#fff;font-size:.9rem}.em-meta .--zero{opacity:.5}
.--ok{--c:var(--ef-emerald)}.--miss{--c:var(--ef-danger)}.--leave{--c:var(--ef-bluegray)}.--half{--c:var(--ef-gold)}.--bad{--c:var(--ef-danger)}.--off{--c:var(--ef-muted)}
.em-tools{display:flex;flex-direction:column;gap:10px;margin-bottom:14px}
.em-find{display:flex;align-items:center;gap:10px;margin:0;padding:0 14px;min-height:48px;border-radius:14px;border:1px solid var(--ef-border);background:var(--ef-surface);box-shadow:var(--ef-shadow)}
.em-find .bi{color:var(--ef-muted)}.em-find input{flex:1;border:0;outline:0;background:transparent;font-size:16px;color:var(--ef-ink);min-width:0}
.em-chips{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;align-items:center}
.em-chips a{flex:0 0 auto;padding:7px 14px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.8rem;font-weight:750;color:var(--ef-ink-2);text-decoration:none}
.em-chips a.--on{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.em-sep{flex:0 0 1px;height:20px;background:var(--ef-border);margin:0 4px}
.em-row .ef-emp-row-foot{gap:8px;align-items:center}
.em-av{position:relative}.em-av::after{content:"";position:absolute;right:-3px;bottom:-3px;width:13px;height:13px;border-radius:50%;background:var(--c);border:2.5px solid var(--ef-surface)}
.em-mgr{font-style:normal;font-size:.66rem;font-weight:800;padding:2px 7px;border-radius:999px;margin-left:6px;vertical-align:2px;background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.em-st{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:.74rem;font-weight:800;white-space:nowrap;background:color-mix(in srgb,var(--c) 12%,transparent);color:color-mix(in srgb,var(--c) 80%,#000)}
.em-st i{width:7px;height:7px;border-radius:50%;background:var(--c)}
.em-ic{width:34px;height:34px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--ef-border);color:var(--ef-ink-2);text-decoration:none}
.em-ic.--wa{color:var(--ef-emerald)}
.em-row.--inactive{opacity:.6}
@media (max-width:639.98px){.em-hero{padding:16px}.em-hero h1{font-size:1.3rem}.em-add{width:100%;justify-content:center}.em-t{padding:10px}.em-t strong{font-size:1.3rem}.em-t span{font-size:.68rem}}
.em-av{background:var(--ef-ink)!important;color:var(--ef-gold-hi)!important}
.em-row .dropdown{margin-left:auto}
.em-row .ef-emp-row-foot .em-ic+.dropdown,.em-row .ef-emp-row-foot .em-st+.dropdown{margin-left:auto}
@media (min-width:640px){.em-row .dropdown{margin-left:0}}
</style>
@endpush

@php
    $qs = fn (array $over) => route('admin.employees.index', array_filter(array_merge(['search' => $search, 'role' => $role, 'status' => $status], $over), fn ($v) => $v !== '' && $v !== null));
    $todayTone = ['present' => ['Present', 'ok'], 'half_day' => ['Half day', 'half'], 'leave' => ['On leave', 'leave'], 'half_day_leave' => ['Half leave', 'leave'], 'absent' => ['Absent', 'bad']];
@endphp
<section class="em-hero">
    <div class="em-hero-top">
        <div><small>Workforce Operations</small><h1>Employees</h1><p>{{ now()->format('l, d M') }} · who is in today</p></div>
        <a href="{{ route('admin.employees.create') }}" class="em-add"><i class="bi bi-person-plus"></i> Add Employee</a>
    </div>
    <div class="em-today">
        <a href="{{ route('admin.attendance.index') }}" class="em-t --ok"><strong>{{ $stats['present_today'] }}</strong><span>Present today</span></a>
        <a href="{{ route('admin.attendance.index') }}" class="em-t --miss {{ $stats['unmarked_today'] ? '--hot' : '' }}"><strong>{{ $stats['unmarked_today'] }}</strong><span>Not marked yet</span></a>
        <a href="{{ route('admin.attendance.index') }}" class="em-t --leave"><strong>{{ $stats['leave_today'] }}</strong><span>On leave</span></a>
    </div>
    <div class="em-meta">
        <span><b>{{ $stats['total'] }}</b> Total Workforce</span>
        <span><b>{{ $stats['managers'] }}</b> Managers</span>
        <span><b>{{ $stats['active'] }}</b> Active Staff</span>
        <span class="{{ $stats['inactive'] ? '' : '--zero' }}"><b>{{ $stats['inactive'] }}</b> Inactive</span>
        @if($stats['recent'])<span><b>{{ $stats['recent'] }}</b> joined in 30 days</span>@endif
    </div>
</section>

<form method="GET" action="{{ route('admin.employees.index') }}" class="em-tools">
    <label class="em-find"><i class="bi bi-search"></i><input type="search" name="search" value="{{ $search }}" placeholder="Search name, email or phone…" aria-label="Search employees"></label>
    @if($role)<input type="hidden" name="role" value="{{ $role }}">@endif
    @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <nav class="em-chips" aria-label="Filter">
        @foreach(['' => 'Everyone', 'employee' => 'Employees', 'manager' => 'Managers'] as $v => $l)<a href="{{ $qs(['role' => $v]) }}" class="{{ $role === $v ? '--on' : '' }}">{{ $l }}</a>@endforeach
        <i class="em-sep"></i>
        @foreach(['' => 'Any status', 'active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)<a href="{{ $qs(['status' => $v]) }}" class="{{ $status === $v ? '--on' : '' }}">{{ $l }}</a>@endforeach
    </nav>
</form>

{{-- ═══ EMPLOYEE DIRECTORY ════════════════════════════════════════════ --}}
<x-ds.card :no-pad="true">
    <div class="ef-emp-list-head">
        <span class="ef-emp-list-title">Team</span>
        <span class="ef-emp-list-count">
            {{ $employees->total() }} member{{ $employees->total() != 1 ? 's' : '' }}
        </span>
    </div>

    @forelse($employees as $employee)
    @php
        $nameParts = explode(' ', trim($employee->name));
        $initials  = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
        $tone      = $roleTones[$employee->role] ?? 'neutral';
        $waPhone   = preg_replace('/\D/', '', $employee->phone ?? '');
    @endphp

    @php $tt = $employee->is_active ? ($todayTone[$today[$employee->id] ?? ''] ?? ['Not marked', 'miss']) : ['Inactive', 'off']; @endphp
    <div class="ef-emp-row em-row {{ $employee->is_active ? '' : '--inactive' }}">
        <a href="{{ route('admin.employees.show', $employee) }}" class="ef-emp-row-main">
            <div class="ef-emp-avatar em-av --{{ $tt[1] }}">{{ $initials }}</div>
            <div class="ef-emp-identity">
                <div class="ef-emp-name">{{ $employee->name }} @if($employee->role === 'manager')<em class="em-mgr">Manager</em>@endif</div>
                <div class="ef-emp-email">{{ $employee->email }}@if($employee->phone) · {{ $employee->phone }}@endif</div>
            </div>
        </a>

        <div class="ef-emp-row-foot">
            <span class="em-st --{{ $tt[1] }}"><i></i>{{ $tt[0] }}</span>
            @if($employee->phone)
                <a href="tel:{{ $employee->phone }}" class="em-ic" aria-label="Call {{ $employee->name }}"><i class="bi bi-telephone"></i></a>
                @if($waPhone)<a href="https://wa.me/{{ strlen($waPhone) === 10 ? '91'.$waPhone : $waPhone }}" target="_blank" rel="noopener" class="em-ic --wa" aria-label="WhatsApp {{ $employee->name }}"><i class="bi bi-whatsapp"></i></a>@endif
            @endif
            <div class="dropdown">
                <button class="ef-emp-more-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions for {{ $employee->name }}" title="More actions">
                    <i class="bi bi-three-dots"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="border-color:var(--ef-border);border-radius:12px;min-width:180px">
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.employees.show', $employee) }}" style="font-size:.84rem">
                            <i class="bi bi-eye me-2 opacity-55"></i> View details
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.employees.edit', $employee) }}" style="font-size:.84rem">
                            <i class="bi bi-pencil me-2 opacity-55"></i> Edit
                        </a>
                    </li>
                    @if($employee->phone)
                    <li>
                        <a class="dropdown-item" href="tel:{{ $employee->phone }}" style="font-size:.84rem">
                            <i class="bi bi-telephone me-2 opacity-55"></i> Call
                        </a>
                    </li>
                    @if($waPhone)
                    <li>
                        <a class="dropdown-item" href="https://wa.me/{{ $waPhone }}" target="_blank" style="font-size:.84rem">
                            <i class="bi bi-whatsapp me-2 opacity-55"></i> WhatsApp
                        </a>
                    </li>
                    @endif
                    @endif
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('admin.employees.toggle-status', $employee) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="dropdown-item" style="font-size:.84rem">
                                <i class="bi bi-{{ $employee->is_active ? 'pause-circle' : 'play-circle' }} me-2 opacity-55"></i>
                                {{ $employee->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                    </li>
                    @if(auth()->id() !== $employee->id)
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <button class="dropdown-item" style="color:var(--ef-danger);font-size:.84rem"
                                data-bs-toggle="modal" data-bs-target="#delModal{{ $employee->id }}">
                            <i class="bi bi-trash me-2 opacity-65"></i> Delete
                        </button>
                    </li>
                    @endif
                </ul>
            </div>
        </div>
    </div>

    @empty
    <div class="ef-empty-state">
        <div class="ef-empty-orb">
            <i class="bi bi-{{ $hasFilters ? 'funnel' : 'people' }}"></i>
        </div>
        <h3 style="color:var(--ef-ink);font-size:1.1rem;font-weight:760;margin:0 0 8px">
            {{ $hasFilters ? 'No employees found' : 'No employees yet' }}
        </h3>
        <p style="color:var(--ef-muted);font-size:.86rem;margin:0 0 20px;max-width:300px;line-height:1.6">
            @if($hasFilters)
                Try changing your search or filters.
            @else
                Employee records and workforce operations will appear here once staff are added.
            @endif
        </p>
        @if($hasFilters)
            <a href="{{ route('admin.employees.index') }}" class="ef-btn ef-btn-dark">
                <i class="bi bi-x-circle"></i> Clear Filters
            </a>
        @else
            <a href="{{ route('admin.employees.create') }}" class="ef-btn ef-btn-dark">
                <i class="bi bi-person-plus"></i> Add Employee
            </a>
        @endif
    </div>
    @endforelse
</x-ds.card>

@if($employees->hasPages())
    <div class="ef-emp-pagination">{{ $employees->links() }}</div>
@endif

{{-- ═══ DELETE MODALS ═════════════════════════════════════════════════ --}}
@foreach($employees as $employee)
@if(auth()->id() !== $employee->id)
<div class="modal fade" id="delModal{{ $employee->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content" style="border:1px solid var(--ef-border);border-radius:16px">
            <div class="modal-header border-0">
                <h6 class="modal-title" style="color:var(--ef-ink);font-weight:760">
                    <i class="bi bi-person-x me-2" style="color:var(--ef-danger)"></i> Remove Employee
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="rounded-3 p-3 mb-3" style="background:rgba(200,75,68,.06);border:1px solid rgba(200,75,68,.16)">
                    <p class="mb-0" style="color:var(--ef-danger);font-size:.8rem;font-weight:680">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        This permanently removes the employee and all associated data.
                    </p>
                </div>
                <div style="display:flex;align-items:center;gap:12px">
                    <div class="ef-emp-avatar" style="width:36px;height:36px;border-radius:10px;font-size:.68rem">
                        @php
                            $p = explode(' ', trim($employee->name));
                            echo strtoupper(substr($p[0],0,1).(isset($p[1])?substr($p[1],0,1):''));
                        @endphp
                    </div>
                    <div>
                        <div style="color:var(--ef-ink);font-size:.9rem;font-weight:720">{{ $employee->name }}</div>
                        <div style="color:var(--ef-muted);font-size:.76rem">{{ $employee->email }}</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 gap-2">
                <button type="button" class="ef-btn" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="ef-btn" style="background:var(--ef-danger);border-color:var(--ef-danger);color:#fff">
                        Remove
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
@endforeach


</x-admin-layout>
