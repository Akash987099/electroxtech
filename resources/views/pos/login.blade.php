<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POS Staff Login</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; color: #0a1e4d; background: #f8faff; font-family: "Segoe UI", Arial, sans-serif; }
        .header { height: 76px; display: flex; align-items: center; justify-content: space-between; padding: 0 max(24px, calc((100% - 1180px) / 2)); background: #fff; border-bottom: 1px solid #e2eaf5; }
        .header img { display: block; width: 175px; max-height: 54px; object-fit: contain; }
        .header a { color: #0d6efd; text-decoration: none; font-size: 14px; font-weight: 600; }
        .page { min-height: calc(100vh - 76px); display: grid; place-items: center; padding: 32px 20px; }
        .login-layout { display: grid; grid-template-columns: 1fr 1fr; width: min(900px, 100%); overflow: hidden; border: 1px solid #e2eaf5; border-radius: 22px; background: #fff; box-shadow: 0 24px 60px rgba(10,30,77,.10); }
        .welcome { display: flex; flex-direction: column; justify-content: space-between; min-height: 440px; padding: 48px; color: #fff; background: #0a1e4d; }
        .eyebrow { color: #8fbdff; font-size: 11px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; }
        .welcome h1 { margin: 20px 0 16px; max-width: 310px; font-size: clamp(30px, 3vw, 40px); line-height: 1.16; letter-spacing: -.03em; }
        .welcome p { max-width: 300px; margin: 0; color: #c5d7f3; font-size: 15px; line-height: 1.7; }
        .welcome-note { color: #c5d7f3; font-size: 13px; }
        .form-panel { align-self: center; padding: 42px 48px; }
        .tag { display: inline-block; margin-bottom: 16px; padding: 7px 11px; border-radius: 50px; color: #0d6efd; background: #eaf4ff; font-size: 11px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
        h2 { margin: 0 0 9px; font-size: 27px; line-height: 1.2; }
        .intro { margin: 0 0 26px; color: #6b7280; font-size: 14px; line-height: 1.5; }
        .field { margin-bottom: 18px; }
        label { display: block; margin-bottom: 8px; font-size: 13px; font-weight: 600; }
        input { width: 100%; min-height: 48px; padding: 12px 14px; border: 1px solid #dbe5f3; border-radius: 10px; background: #fff; color: #1f2937; font: inherit; font-size: 14px; }
        input:focus { outline: none; border-color: #0d6efd; box-shadow: 0 0 0 3px rgba(13,110,253,.12); }
        button { width: 100%; min-height: 49px; border: 0; border-radius: 10px; background: #0d6efd; color: #fff; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; }
        button:hover { background: #095bd4; }
        button:focus-visible, a:focus-visible { outline: 3px solid #80b4ff; outline-offset: 3px; }
        .secure-note { margin: 20px 0 0; padding-top: 18px; border-top: 1px solid #edf1f7; color: #6b7280; text-align: center; font-size: 12px; }
        @media (max-width: 700px) {
            .header { padding: 0 20px; }
            .header img { width: 145px; }
            .page { padding: 22px 16px; }
            .login-layout { grid-template-columns: 1fr; max-width: 460px; }
            .welcome { min-height: 0; padding: 26px 28px; }
            .welcome h1 { max-width: none; margin: 10px 0; font-size: 25px; }
            .welcome p { max-width: none; font-size: 13px; line-height: 1.5; }
            .welcome-note { display: none; }
            .form-panel { padding: 28px; }
        }
    </style>
</head>
<body>
    <header class="header">
        <a href="{{ route('home') }}" aria-label="ElectroxTech home"><img src="{{ asset(setting('web_name')->image ?? '') }}" alt="ElectroxTech"></a>
        <a href="{{ route('home') }}">&larr; Back to store</a>
    </header>
    <main class="page">
        <div id="alert-container" aria-live="polite"></div>
        <div class="login-layout">
            <aside class="welcome">
                <div>
                    <span class="eyebrow">ElectroxTech POS</span>
                    <h1>Welcome to your workspace.</h1>
                    <p>Sign in to access your point of sale and continue with your work.</p>
                </div>
                <span class="welcome-note">Your tools, all in one place.</span>
            </aside>
            <section class="form-panel">
                <span class="tag">POS staff access</span>
                <h2>Sign in to POS</h2>
                <p class="intro">Enter your staff details to continue.</p>
                <form id="loginForm" method="POST" action="{{ route('pos.logins') }}">
                    @csrf
                    <div class="field">
                        <label for="login">Staff ID, mobile or email</label>
                        <input type="text" name="login" id="login" required autocomplete="username" placeholder="Enter your staff ID, mobile or email">
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" required autocomplete="current-password" placeholder="Enter your password">
                    </div>
                    <button type="submit">Sign in</button>
                </form>
                <p class="secure-note">Secure POS staff access</p>
            </section>
        </div>
    </main>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        var adminLoginUrl = "{{ route('pos.logins') }}";
        var adminIndexUrl = "{{ route('pos.index') }}";
    </script>
    <script src="{{ asset('assets/js/login.js') }}"></script>
</body>
</html>
