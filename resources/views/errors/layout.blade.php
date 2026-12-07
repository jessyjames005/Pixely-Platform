{{-- Standalone error layout stays readable when the application bundle cannot load. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101b3a">
    <title>@yield('status') — @yield('title') | Pixely Platform</title>
    <style>
        :root {
            color-scheme: light dark;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
        }

        * { box-sizing: border-box; }
        body {
            display: grid;
            min-width: 320px;
            min-height: 100vh;
            place-items: center;
            margin: 0;
            padding: clamp(16px, 4vw, 48px);
            background:
                radial-gradient(circle at 88% 8%, rgb(112 41 232 / 12%), transparent 28rem),
                #f5f7fc;
            color: #101b3a;
        }

        .error-card {
            display: grid;
            width: min(940px, 100%);
            min-height: 450px;
            grid-template-columns: minmax(230px, 0.78fr) minmax(0, 1.22fr);
            overflow: hidden;
            border: 1px solid #e4e6ef;
            border-radius: 28px;
            background: #fff;
            box-shadow: 0 24px 70px rgb(16 27 58 / 12%);
        }

        .error-card__visual {
            position: relative;
            display: flex;
            min-height: 100%;
            flex-direction: column;
            overflow: hidden;
            justify-content: space-between;
            padding: clamp(28px, 4vw, 48px);
            background:
                radial-gradient(circle at 84% 78%, rgb(112 41 232 / 68%), transparent 17rem),
                linear-gradient(150deg, #101b3a, #172752 76%);
            color: #fff;
        }

        .error-card__visual::before,
        .error-card__visual::after {
            position: absolute;
            width: 250px;
            height: 250px;
            border: 1px solid rgb(255 255 255 / 13%);
            border-radius: 50%;
            content: "";
        }

        .error-card__visual::before { inset: auto -110px -100px auto; }
        .error-card__visual::after { inset: auto -72px -62px auto; }

        .error-card__symbol {
            position: relative;
            z-index: 1;
            width: 46px;
            height: 46px;
        }

        .error-card__number {
            position: relative;
            z-index: 1;
            margin: auto 0;
            color: rgb(255 255 255 / 14%);
            font-size: clamp(5.5rem, 11vw, 8.5rem);
            font-weight: 750;
            letter-spacing: -0.09em;
            line-height: 0.9;
        }

        .error-card__visual-caption {
            position: relative;
            z-index: 1;
            max-width: 14rem;
            color: #d7e1fb;
            font-size: 0.8125rem;
            line-height: 1.55;
        }

        .error-card__content {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            padding: clamp(30px, 6vw, 64px);
        }

        .error-card__brand {
            width: min(168px, 60%);
            height: auto;
            margin-bottom: clamp(44px, 7vw, 76px);
        }

        .error-card__status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 16px;
            color: #53658b;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .error-card__status::before {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #7029e8;
            content: "";
        }

        .error-card h1 {
            max-width: 18ch;
            margin: 0;
            font-size: clamp(2rem, 4vw, 2.75rem);
            font-weight: 700;
            letter-spacing: -0.045em;
            line-height: 1.1;
        }

        .error-card__message {
            max-width: 34rem;
            margin: 16px 0 0;
            color: #53658b;
            font-size: 0.9375rem;
            line-height: 1.7;
        }

        .error-card__actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 32px;
        }

        .error-card__action {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            padding: 0 18px;
            border: 1px solid transparent;
            border-radius: 12px;
            background: linear-gradient(100deg, #08b9f2, #1768f5 54%, #7029e8);
            color: #fff;
            font-size: 0.875rem;
            font-weight: 650;
            text-decoration: none;
            transition: transform 160ms ease, box-shadow 160ms ease;
        }

        .error-card__action:hover {
            box-shadow: 0 8px 20px rgb(23 104 245 / 22%);
            transform: translateY(-1px);
        }

        .error-card__action:focus-visible {
            outline: 3px solid #08b9f2;
            outline-offset: 3px;
        }

        .error-card__action--quiet {
            border-color: #e4e6ef;
            background: #fff;
            color: #101b3a;
        }

        .error-card__action--quiet:hover {
            box-shadow: 0 6px 16px rgb(16 27 58 / 8%);
        }

        @media (max-width: 760px) {
            body { padding: 16px; }
            .error-card { grid-template-columns: 1fr; }
            .error-card__visual { min-height: 150px; flex-direction: row; align-items: center; }
            .error-card__symbol { width: 38px; height: 38px; }
            .error-card__number { margin: 0; font-size: 4.25rem; }
            .error-card__visual-caption { display: none; }
            .error-card__content { padding: 28px; }
            .error-card__brand { margin-bottom: 36px; }
        }

        @media (prefers-color-scheme: dark) {
            body {
                background:
                    radial-gradient(circle at 88% 8%, rgb(157 102 255 / 16%), transparent 28rem),
                    #101b3a;
                color: #f3f4f8;
            }
            .error-card { border-color: #354875; background: #162247; }
            .error-card__status { color: #a4b5d6; }
            .error-card__message { color: #a4b5d6; }
            .error-card__action--quiet { border-color: #354875; background: #1c2c5e; color: #f3f4f8; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body>
    <main class="error-card" aria-labelledby="error-title">
        <aside class="error-card__visual" aria-hidden="true">
            <img class="error-card__symbol" src="{{ asset('brand/logos/pixely-symbol-white.svg') }}" alt="">
            <span class="error-card__number">@yield('status')</span>
            <p class="error-card__visual-caption">{{ __('errors.visual_caption') }}</p>
        </aside>

        <section class="error-card__content">
            <img class="error-card__brand" src="{{ asset('brand/logos/pixely-logo-color.svg') }}" alt="Pixely Platform">
            <p class="error-card__status">{{ __('errors.code_label', ['code' => trim($__env->yieldContent('status'))]) }} · Pixely Platform</p>
            <h1 id="error-title">@yield('title')</h1>
            <p class="error-card__message">@yield('message')</p>
            <nav class="error-card__actions" aria-label="{{ __('errors.actions_label') }}">
                <a class="error-card__action" href="{{ url('/') }}">{{ __('errors.back_home') }}</a>
                <a class="error-card__action error-card__action--quiet" href="{{ url('/login') }}">{{ __('errors.sign_in') }}</a>
            </nav>
        </section>
    </main>
</body>
</html>
