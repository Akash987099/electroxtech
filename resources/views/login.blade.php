<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        :root {
            --card: rgba(255, 255, 255, 0.94);
            --text: #14213d;
            --muted: #5c6b85;
            --border: #d7e0ee;
            --primary: #f97316;
            --primary-hover: #ea580c;
            --accent: #0f766e;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Trebuchet MS", "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text);
            background:
                linear-gradient(rgba(9, 16, 30, 0.52), rgba(9, 16, 30, 0.6)),
                linear-gradient(120deg, rgba(15, 118, 110, 0.22), rgba(249, 115, 22, 0.18)),
                url("https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1600&q=80") center center / cover no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .scene {
            position: relative;
            width: 100%;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 32px 20px;
        }

        .scene::before,
        .scene::after {
            content: "";
            position: absolute;
            inset: auto;
            border-radius: 999px;
            filter: blur(10px);
            opacity: 0.75;
        }

        .scene::before {
            width: 320px;
            height: 320px;
            top: -60px;
            right: -80px;
            background: rgba(249, 115, 22, 0.2);
        }

        .scene::after {
            width: 260px;
            height: 260px;
            bottom: -80px;
            left: -60px;
            background: rgba(15, 118, 110, 0.2);
        }

        .workspace-art {
            position: absolute;
            inset: 0;
            background:
                linear-gradient(90deg, rgba(255, 255, 255, 0.06) 1px, transparent 1px),
                linear-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px);
            background-size: 120px 120px;
            opacity: 0.16;
        }

        .workspace-art .panel {
            position: absolute;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 20px 60px rgba(15, 23, 42, 0.24);
            backdrop-filter: blur(6px);
        }

        .workspace-art .panel-left {
            width: 34%;
            height: 60%;
            left: 4%;
            top: 16%;
            border-radius: 28px;
            transform: rotate(-6deg);
        }

        .workspace-art .panel-right {
            width: 28%;
            height: 52%;
            right: 6%;
            top: 14%;
            border-radius: 28px;
            transform: rotate(7deg);
        }

        .workspace-art .desk {
            position: absolute;
            left: 10%;
            right: 10%;
            bottom: 10%;
            height: 18px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
        }

        .card {
            position: relative;
            width: min(100%, 420px);
            background: var(--card);
            border-radius: 18px;
            padding: 34px 28px 26px;
            box-shadow: 0 30px 70px rgba(15, 23, 42, 0.35);
            z-index: 1;
        }

        .brand-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
            padding: 8px 12px;
            border-radius: 999px;
            background: rgba(249, 115, 22, 0.12);
            color: var(--primary);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        h1 {
            margin: 0 0 10px;
            font-size: 2rem;
            line-height: 1.1;
            text-align: center;
        }

        .subtext {
            margin: 0 0 28px;
            color: var(--muted);
            text-align: center;
            font-size: 0.95rem;
        }

        .field {
            margin-bottom: 16px;
        }

        .alert-box {
            margin-bottom: 18px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #be123c;
            font-size: 0.92rem;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.95rem;
            font-weight: 600;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px 15px;
            font-size: 0.98rem;
            color: var(--text);
            background: #fff;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: rgba(249, 115, 22, 0.45);
            box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.12);
        }

        .meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 6px 0 22px;
            font-size: 0.92rem;
        }

        .remember {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
        }

        .remember input {
            width: 16px;
            height: 16px;
        }

        .link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .link:hover {
            color: var(--primary-hover);
        }

        .submit-btn {
            width: 100%;
            border: 0;
            border-radius: 10px;
            padding: 14px 18px;
            background: linear-gradient(135deg, #fb923c, #f97316);
            color: #fff;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 14px 30px rgba(249, 115, 22, 0.28);
        }

        .submit-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 18px 34px rgba(249, 115, 22, 0.34);
        }

        .signup {
            margin: 18px 0 0;
            text-align: center;
            color: var(--muted);
            font-size: 0.95rem;
        }

        @media (max-width: 640px) {
            .scene {
                padding: 18px;
            }

            .card {
                padding: 26px 20px 22px;
                border-radius: 16px;
            }

            h1 {
                font-size: 1.7rem;
            }

            .meta-row {
                flex-direction: column;
                align-items: flex-start;
            }

            .workspace-art .panel-left,
            .workspace-art .panel-right {
                display: none;
            }
        }
        /* Match the storefront's clean blue and white visual language. */
        body { font-family: "Segoe UI", Arial, sans-serif; background: #f5f8fc; overflow-x: hidden; }
        .scene { padding: 92px 20px 16px; overflow: hidden; }
        .scene::before { width: 440px; height: 440px; top: 10%; right: -180px; background: rgba(0, 112, 255, .07); }
        .scene::after { width: 340px; height: 340px; bottom: 0; left: -150px; background: rgba(0, 112, 255, .06); }
        .workspace-art { display: none; }
        .store-header { position: absolute; top: 0; left: 0; right: 0; height: 76px; background: #fff; border-bottom: 1px solid #e7edf5; display: flex; align-items: center; justify-content: space-between; padding: 0 max(24px, calc((100% - 1180px) / 2)); z-index: 2; }
        .store-header img { width: 178px; height: auto; display: block; }
        .store-header a { color: #075dc5; text-decoration: none; font-size: 14px; font-weight: 600; }
        .card { width: min(100%, 440px); background: #fff; border: 1px solid #e4ebf4; border-radius: 20px; padding: 30px 38px; box-shadow: 0 18px 55px rgba(19, 54, 100, .09); }
        .brand-tag { color: #0671ed; background: #edf5ff; letter-spacing: .12em; }
        h1 { text-align: left; color: #092653; font-size: 1.85rem; }
        .subtext { text-align: left; color: #71819a; line-height: 1.5; }
        label { color: #18335b; font-size: .9rem; }
        input[type="email"], input[type="password"] { border-color: #dbe4ef; }
        input[type="email"]:focus, input[type="password"]:focus { border-color: #1677ff; box-shadow: 0 0 0 4px rgba(22,119,255,.1); }
        .remember input { accent-color: #0875ed; }
        .submit-btn { background: #0875ed; box-shadow: 0 10px 24px rgba(8,117,237,.2); }
        .submit-btn:hover { background: #0565d2; box-shadow: 0 14px 28px rgba(8,117,237,.25); }
        @media (max-width: 640px) { .scene { padding: 92px 18px 16px; } .card { padding: 24px 22px; } .store-header { padding: 0 20px; } .store-header img { width: 150px; } }
        .scene { display: flex; align-items: center; justify-content: center; }
        .login-layout { position: relative; z-index: 1; display: grid; grid-template-columns: 1fr 1fr; width: min(920px, 100%); min-height: 450px; background: #fff; border: 1px solid #e3ebf5; border-radius: 24px; overflow: hidden; box-shadow: 0 24px 70px rgba(15, 45, 90, .12); }
        .welcome-panel { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; padding: 48px; color: #fff; background: linear-gradient(145deg, #061d48 0%, #0754ae 70%, #087bf1 100%); }
        .welcome-panel::after { content: ''; position: absolute; width: 300px; height: 300px; border: 1px solid rgba(255,255,255,.2); border-radius: 50%; right: -100px; bottom: -120px; box-shadow: 0 0 0 45px rgba(255,255,255,.05), 0 0 0 90px rgba(255,255,255,.04); }
        .welcome-panel .eyebrow { font-size: 12px; font-weight: 700; letter-spacing: .18em; color: #91c9ff; text-transform: uppercase; }
        .welcome-panel h2 { max-width: 300px; margin: 18px 0; font-size: clamp(30px, 3vw, 40px); line-height: 1.15; letter-spacing: -.03em; }
        .welcome-panel p { max-width: 300px; margin: 0; color: #c8def8; line-height: 1.7; font-size: 15px; }
        .welcome-note { position: relative; z-index: 1; font-size: 13px; color: #c8def8; }
        .card { width: 100%; border: 0; border-radius: 0; box-shadow: none; padding: 44px 48px; align-self: center; }
        .brand-tag { margin-bottom: 16px; }
        .subtext { margin-bottom: 26px; }
        .submit-btn { padding: 15px 18px; }
        @media (max-width: 700px) {
            .login-layout { grid-template-columns: 1fr; max-width: 460px; min-height: 0; }
            .welcome-panel { padding: 25px 28px; }
            .welcome-panel h2 { font-size: 25px; margin: 8px 0; max-width: none; }
            .welcome-panel p { font-size: 13px; line-height: 1.5; max-width: none; }
            .welcome-note { display: none; }
            .card { padding: 28px; }
        }
    </style>
</head>
<body>
    <main class="scene">
        <header class="store-header">
            <a href="{{ route('home') }}" aria-label="ElectroxTech home"><img src="{{ asset('setting/1797531979_logo.png') }}" alt="ElectroxTech"></a>
            {{-- <a href="{{ route('documentation') }}">View API documentation &rarr;</a> --}}
        </header>
        <div class="workspace-art" aria-hidden="true">
            <div class="panel panel-left"></div>
            <div class="panel panel-right"></div>
            <div class="desk"></div>
        </div>

        <div class="login-layout">
        <aside class="welcome-panel">
            <div>
                <span class="eyebrow">Welcome to ElectroxTech</span>
                <h2>Everything you need, all in one place.</h2>
                <p>Sign in to access your account and continue where you left off.</p>
            </div>
            <span class="welcome-note">Trusted technology. Made simple.</span>
        </aside>
        <section class="card">
            <div class="brand-tag">Secure Access</div>
            <h1>Admin sign in</h1>
            <p class="subtext">Enter your administrator credentials to continue.</p>

            <form method="POST" id="loginForm" action="{{ route('logins') }}">
                @csrf

                <div id="alert-container"></div>

                @if ($errors->any())
                    <div class="alert-box">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="field">
                    <label for="email">Your email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        placeholder="name@company.com"
                        value="{{ old('email') }}"
                        required
                    >
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >
                </div>

                <div class="meta-row">
                    <label class="remember" for="remember">
                        <input id="remember" type="checkbox" name="remember">
                        <span>Remember me</span>
                    </label>

                </div>

                <button class="submit-btn" type="submit">Log in to admin panel</button>

            </form>
        </section>
        </div>
    </main>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        var adminLoginUrl = "{{ route('logins') }}";
        var adminIndexUrl = "{{ route('index') }}";
    </script>
    <script src="{{ asset('assets/js/login.js') }}"></script>
</body>
</html>
