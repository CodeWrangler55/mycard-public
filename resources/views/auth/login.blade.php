<x-layouts.app :title="'Sign In | mycard'" body-class="auth-shell">
    <section class="auth-card">
        <p class="eyebrow">Private Access</p>
        <h1>Sign in to mycard</h1>
        <p class="lede">This application is for your personal networking workflow. Public pages stay tokenized; review and history stay private.</p>

        <form method="POST" action="{{ route('login.store') }}" class="stacked-form">
            @csrf
            <label>
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                @error('email')<small>{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Password</span>
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button type="submit" class="primary-button">Enter Workspace</button>
        </form>
    </section>
</x-layouts.app>
