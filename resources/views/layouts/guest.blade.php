<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign In • Akshathay</title>

    {{-- Favicon & PWA --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#131110">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root{--ink:#131110;--ink2:#2a2520;--gold:#B8893E;--gold-hi:#D9B36A;--muted:#7a7268;--line:#e7e1d6;--paper:#fbf9f5}
        body{margin:0;background:var(--paper);font-size:.95rem;color:var(--ink)}
        .ag{min-height:100vh;display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr)}
        .ag-brand{position:relative;overflow:hidden;color:#fff;padding:48px 56px;display:flex;flex-direction:column;justify-content:space-between;
            background:radial-gradient(1200px 600px at 110% 110%,rgba(184,137,62,.35),transparent 60%),linear-gradient(150deg,var(--ink),#2b2219)}
        .ag-brand::after{content:"";position:absolute;inset:0;background-image:radial-gradient(rgba(255,255,255,.05) 1px,transparent 1px);background-size:22px 22px;pointer-events:none}
        .ag-logo{display:flex;align-items:center;gap:12px;position:relative;z-index:1}
        .ag-logo i{width:48px;height:48px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;background:var(--gold);color:var(--ink)}
        .ag-logo b{font-size:1.35rem;letter-spacing:.01em}.ag-logo small{display:block;font-size:.72rem;letter-spacing:.12em;text-transform:uppercase;color:var(--gold-hi)}
        .ag-pitch{position:relative;z-index:1;max-width:460px}
        .ag-pitch h1{font-size:2.4rem;font-weight:800;line-height:1.15;margin:0 0 14px}.ag-pitch h1 em{font-style:normal;color:var(--gold-hi)}
        .ag-pitch p{color:rgba(255,255,255,.7);margin:0 0 26px;font-size:1rem}
        .ag-feat{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        .ag-feat div{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:14px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);font-weight:700;font-size:.88rem}
        .ag-feat .bi{color:var(--gold-hi);font-size:1.1rem}
        .ag-foot{position:relative;z-index:1;font-size:.78rem;color:rgba(255,255,255,.45)}
        .ag-form{display:flex;align-items:center;justify-content:center;padding:40px 24px}
        .ag-card{width:100%;max-width:400px}
        .ag-mlogo{display:none}
        .ag-card h5.fw-bold{font-size:1.6rem;font-weight:800!important;margin-bottom:4px!important}
        .ag-card .text-muted{color:var(--muted)!important}
        .ag-card .form-label{font-size:.78rem!important;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
        .ag-card .form-control{min-height:50px;border-radius:12px;border:1.5px solid var(--line);background:#fff;font-size:16px;color:var(--ink)}
        .ag-card .form-control:focus{border-color:var(--gold);box-shadow:0 0 0 4px rgba(184,137,62,.15)}
        .ag-card .input-group .form-control{border-radius:12px 0 0 12px}
        .ag-card .input-group .btn{border-radius:0 12px 12px 0;border:1.5px solid var(--line);border-left:0;background:#fff;color:var(--muted)}
        .ag-card .form-check-input:checked{background-color:var(--ink);border-color:var(--ink)}
        .ag-card a{color:#8a6524;font-weight:700}
        .ag-card .btn-primary{min-height:52px;border-radius:13px;background:var(--gold);border-color:var(--gold);color:var(--ink);font-size:1rem;font-weight:800!important}
        .ag-card .btn-primary:hover,.ag-card .btn-primary:focus{background:#a77a33!important;border-color:#a77a33!important;color:var(--ink)}
        .ag-copy{margin-top:28px;text-align:center;font-size:.78rem;color:var(--muted)}
        @media (max-width:991.98px){
            .ag{grid-template-columns:1fr}
            .ag-brand{display:none}
            body{background:linear-gradient(180deg,var(--ink) 0,var(--ink) 230px,var(--paper) 230px)}
            .ag-form{align-items:flex-start;padding:32px 18px}
            .ag-mlogo{display:flex;flex-direction:column;align-items:center;gap:8px;color:#fff;margin-bottom:22px;text-align:center}
            .ag-mlogo i{width:54px;height:54px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;background:var(--gold);color:var(--ink)}
            .ag-mlogo b{font-size:1.3rem}.ag-mlogo small{font-size:.7rem;letter-spacing:.12em;text-transform:uppercase;color:var(--gold-hi)}
            .ag-box{background:#fff;border-radius:20px;padding:24px 20px;box-shadow:0 18px 40px rgba(19,17,16,.12)}
        }
    </style>
</head>
<body>
    <div class="ag">
        <aside class="ag-brand">
            <div class="ag-logo"><i class="bi bi-receipt-cutoff"></i><div><b>Akshathay</b><small>Operations</small></div></div>
            <div class="ag-pitch">
                <h1>Run the <em>hall, kitchen &amp; store</em> from one place.</h1>
                <p>Bookings, menus, purchases, stock and your team — all in one app.</p>
                <div class="ag-feat">
                    <div><i class="bi bi-calendar-event"></i> Hall &amp; events</div>
                    <div><i class="bi bi-fire"></i> Kitchen</div>
                    <div><i class="bi bi-box-seam"></i> Store &amp; purchases</div>
                    <div><i class="bi bi-people"></i> Team &amp; payroll</div>
                </div>
            </div>
            <div class="ag-foot">&copy; {{ date('Y') }} Akshathay</div>
        </aside>
        <main class="ag-form">
            <div class="ag-card">
                <div class="ag-mlogo"><i class="bi bi-receipt-cutoff"></i><b>Akshathay</b><small>Operations</small></div>
                <div class="ag-box">{{ $slot }}</div>
                <p class="ag-copy">&copy; {{ date('Y') }} Akshathay</p>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
