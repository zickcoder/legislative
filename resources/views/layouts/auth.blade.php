<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title') | {{ config('app.name', 'Legislative Management System') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('build/assets/app-D8gJ3E5Q.css') }}">
    <script type="module" src="{{ asset('build/assets/app-QyadR_Lo.js') }}"></script>
    <style>
        :root {
            --civic-navy: #0A1F3D;
            --civic-blue: #1E4D8C;
            --civic-blue-light: #3B7DC4;
            --civic-gold: #C9A227;
            --civic-gold-light: #DDB94A;
            --civic-paper: #F7F8FA;
            --civic-line: #E1E7EE;
            --civic-ink: #12202E;
            --civic-muted: #596A7B;
        }

        body.auth-page {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            padding: 32px;
            color: var(--civic-ink);
            background:
                radial-gradient(ellipse at 12% 8%, rgba(59, 125, 196, .09), transparent 30rem),
                var(--civic-paper);
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .auth-shell {
            width: min(1120px, 100%);
            min-height: 650px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(390px, .88fr);
            overflow: hidden;
            background: #fff;
            border: 1px solid rgba(10, 31, 61, .08);
            border-radius: 18px;
            box-shadow: 0 24px 70px rgba(10, 31, 61, .12);
        }

        .auth-civic-panel {
            position: relative;
            isolation: isolate;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 650px;
            overflow: hidden;
            padding: 42px 48px 34px;
            color: #fff;
            background:
                radial-gradient(circle at 80% 15%, rgba(59, 125, 196, .42), transparent 23rem),
                linear-gradient(145deg, #12355F 0%, var(--civic-navy) 68%);
        }

        .auth-civic-panel::before,
        .auth-civic-panel::after {
            position: absolute;
            z-index: -1;
            content: "";
            border: 1px solid rgba(221, 185, 74, .27);
            border-radius: 50%;
        }

        .auth-civic-panel::before {
            width: 480px;
            height: 480px;
            right: -218px;
            top: 142px;
        }

        .auth-civic-panel::after {
            width: 360px;
            height: 360px;
            right: -158px;
            top: 202px;
        }

        .auth-brand {
            display: flex;
            align-items: center;
            gap: 14px;
            max-width: 360px;
        }

        .auth-brand-mark {
            display: grid;
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            place-items: center;
            color: var(--civic-gold-light);
            border: 1px solid rgba(221, 185, 74, .72);
            border-radius: 50%;
        }

        .auth-brand-mark svg { width: 27px; height: 27px; }
        .auth-brand-copy { line-height: 1.35; }
        .auth-brand-copy strong {
            display: block;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
        }
        .auth-brand-copy span {
            display: block;
            margin-top: 3px;
            color: #C5D5E8;
            font-size: 11px;
        }

        .auth-story {
            position: relative;
            z-index: 1;
            max-width: 470px;
            margin: auto 0;
            padding: 56px 0 30px;
        }

        .auth-kicker {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 18px;
            color: var(--civic-gold-light);
            font-size: 12px;
            font-weight: 600;
        }

        .auth-kicker::before {
            width: 22px;
            height: 1px;
            content: "";
            background: currentColor;
        }

        .auth-story h1 {
            max-width: 440px;
            margin: 0;
            color: #fff;
            font-family: 'Fraunces', Georgia, serif;
            font-size: clamp(38px, 4.5vw, 56px);
            font-weight: 600;
            letter-spacing: -.035em;
            line-height: 1.06;
        }

        .auth-story p {
            max-width: 390px;
            margin: 19px 0 0;
            color: #C5D5E8;
            font-size: 14px;
            line-height: 1.75;
        }

        .auth-city-art {
            width: min(100%, 390px);
            margin-top: 38px;
            color: var(--civic-gold-light);
        }

        .auth-city-art svg { display: block; width: 100%; height: auto; }

        .auth-civic-footer {
            position: relative;
            z-index: 1;
            padding-top: 18px;
            color: #AFC1D6;
            border-top: 1px solid rgba(255, 255, 255, .16);
            font-size: 11px;
            line-height: 1.6;
        }

        .auth-form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 64px clamp(32px, 5vw, 68px);
        }

        .auth-form-content { width: min(100%, 390px); }

        .auth-form-content h2 {
            margin: 0;
            color: var(--civic-navy);
            font-family: 'Fraunces', Georgia, serif;
            font-size: clamp(30px, 3vw, 37px);
            font-weight: 600;
            letter-spacing: -.025em;
            line-height: 1.15;
        }

        .auth-intro {
            margin: 11px 0 30px;
            color: var(--civic-muted);
            font-size: 14px;
            line-height: 1.65;
        }

        .auth-alert {
            margin: 0 0 19px;
            padding: 12px 14px;
            border: 1px solid transparent;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.5;
        }

        .auth-alert-success { color: #195C3B; background: #EDF7F1; border-color: #C9E8D7; }
        .auth-alert-error { color: #8B2626; background: #FFF0EF; border-color: #F2CFCC; }

        .auth-field { margin-bottom: 19px; }
        .auth-field label {
            display: block;
            margin-bottom: 8px;
            color: var(--civic-navy);
            font-size: 13px;
            font-weight: 600;
        }

        .auth-control {
            display: block;
            width: 100%;
            min-height: 49px;
            padding: 12px 14px;
            color: var(--civic-ink);
            border: 1px solid #CCD6E1;
            border-radius: 8px;
            outline: none;
            background: #fff;
            font: inherit;
            font-size: 14px;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .auth-control:focus {
            border-color: var(--civic-blue-light);
            box-shadow: 0 0 0 3px rgba(59, 125, 196, .17);
        }

        .auth-control[aria-invalid="true"] { border-color: #B84040; }

        .auth-password-wrap { position: relative; }
        .auth-password-wrap .auth-control { padding-right: 52px; }
        .auth-password-toggle {
            position: absolute;
            top: 50%;
            right: 7px;
            width: 38px;
            height: 38px;
            transform: translateY(-50%);
            color: var(--civic-muted);
            border: 0;
            border-radius: 6px;
            background: transparent;
            cursor: pointer;
        }

        .auth-password-toggle:hover { color: var(--civic-blue); background: #EEF3F9; }
        .auth-password-toggle:focus-visible,
        .auth-submit:focus-visible,
        .auth-link:focus-visible {
            outline: 3px solid rgba(59, 125, 196, .48);
            outline-offset: 3px;
        }

        .auth-field-error {
            display: block;
            margin-top: 6px;
            color: #9B2424;
            font-size: 12px;
        }

        .auth-form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 4px 0 25px;
            color: var(--civic-muted);
            font-size: 12px;
        }

        .auth-remember { display: inline-flex; align-items: center; gap: 8px; }
        .auth-remember input { accent-color: var(--civic-blue); }
        .auth-link { color: var(--civic-blue); font-weight: 600; text-decoration: none; }
        .auth-link:hover { color: var(--civic-navy); text-decoration: underline; }

        .auth-submit {
            display: flex;
            width: 100%;
            min-height: 50px;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 18px;
            color: #fff;
            border: 0;
            border-radius: 8px;
            background: var(--civic-blue);
            box-shadow: 0 5px 14px rgba(30, 77, 140, .18);
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s ease, transform .15s ease;
        }

        .auth-submit:hover { background: var(--civic-navy); transform: translateY(-1px); }
        .auth-submit:disabled { opacity: .65; cursor: wait; transform: none; }
        .auth-submit .auth-arrow { color: var(--civic-gold-light); font-size: 18px; }

        .auth-form-rule {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 26px 0 18px;
            color: #8793A0;
            font-size: 11px;
        }

        .auth-form-rule::before,
        .auth-form-rule::after { height: 1px; flex: 1; content: ""; background: var(--civic-line); }

        .auth-assurance {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            color: var(--civic-muted);
            font-size: 12px;
            line-height: 1.55;
        }

        .auth-assurance-mark {
            display: grid;
            width: 24px;
            height: 24px;
            flex: 0 0 24px;
            place-items: center;
            color: var(--civic-blue);
            border-radius: 50%;
            background: #EEF3F9;
            font-size: 12px;
            font-weight: 700;
        }

        .auth-code {
            letter-spacing: .35em;
            text-align: center;
            font-size: 22px;
            font-weight: 600;
        }

        .auth-countdown {
            margin: 16px 0 24px;
            color: var(--civic-muted);
            font-size: 12px;
            text-align: center;
        }

        .auth-countdown strong { color: var(--civic-navy); font-variant-numeric: tabular-nums; }

        @media (max-width: 820px) {
            body.auth-page { padding: 20px; }
            .auth-shell { max-width: 560px; grid-template-columns: 1fr; }
            .auth-civic-panel { min-height: 0; padding: 25px 30px 27px; }
            .auth-brand-mark { width: 42px; height: 42px; flex-basis: 42px; }
            .auth-story { padding: 34px 0 18px; }
            .auth-story h1 { max-width: 440px; font-size: clamp(31px, 8vw, 43px); }
            .auth-story p { margin-top: 12px; }
            .auth-city-art { width: min(250px, 76%); margin-top: 20px; }
            .auth-civic-footer { padding-top: 13px; }
            .auth-form-panel { padding: 38px 30px 42px; }
        }

        @media (max-width: 420px) {
            body.auth-page { padding: 0; background: #fff; }
            .auth-shell { min-height: 100vh; border: 0; border-radius: 0; box-shadow: none; }
            .auth-civic-panel { padding: 22px 22px 24px; }
            .auth-form-panel { align-items: flex-start; padding: 32px 23px; }
            .auth-form-options { align-items: flex-start; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-civic-panel" aria-label="City legislative portal">
            <div class="auth-brand">
                <span class="auth-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none">
                        <path d="M5 25h22M8 22V12h16v10M6 12l10-7 10 7M12 22v-6h8v6M4 27h24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M16 5V2m-2 1.5h4M10 12v10m12-10v10" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="auth-brand-copy">
                    <strong>City Government of San Jose del Monte</strong>
                    <span>Sangguniang Panlungsod</span>
                </span>
            </div>

            <div class="auth-story">
                <span class="auth-kicker">Legislative system portal</span>
                <h1>Public service, guided by informed legislation.</h1>
                <p>Supporting transparent, efficient, and evidence-based local governance through digital innovation.</p>
                <div class="auth-city-art" aria-hidden="true">
                    <svg viewBox="0 0 390 136" fill="none">
                        <path d="M8 121H382" stroke="currentColor" stroke-opacity=".55"/>
                        <path d="M43 120V79h32v41m0-31h18v31m0-44h32v44m0-59h39v59m0-35h29v35m0-49h32v49m0-30h23v30m0-53h36v53m0-29h26v29" stroke="currentColor" stroke-opacity=".66" stroke-width="1.3"/>
                        <path d="M151 61V43l17-12 17 12v18m-28 0V47h22v14m-34 0h46m-39 0v8m20-8v8m-47 44h65m-58-8h52" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M151 108V70m34 38V70m-24-24v15m13-15v15" stroke="currentColor" stroke-opacity=".7" stroke-width="1.2"/>
                        <circle cx="168" cy="20" r="4" fill="currentColor"/>
                        <path d="M168 3v7m0 20v7m-17-17h7m20 0h7m-29-12 5 5m14 14 5 5m0-24-5 5m-14 14-5 5" stroke="currentColor" stroke-opacity=".72" stroke-linecap="round"/>
                        <path d="M19 120h352" stroke="currentColor" stroke-width="2"/>
                    </svg>
                </div>
            </div>

            <div class="auth-civic-footer">
                Legislative research, policy analysis, and impact evaluation for San Jose del Monte.
            </div>
        </section>

        <section class="auth-form-panel">
            <div class="auth-form-content">
                @yield('auth-content')
            </div>
        </section>
    </main>
</body>
</html>
