@extends('layouts.app')
@section('content')
<div class="row justify-content-center emc-auth">
  <div class="col-md-7 col-lg-6">
    <section class="card emc-auth-card">
      <div class="card-body">
        <p class="emc-eyebrow">Staff access</p>
        <h1 class="emc-auth-title"><x-icon name="book-open" /> Teacher sign in</h1>
        <p class="emc-auth-copy">Sign in to enter marks and open your assigned class tools.</p>
        <form method="post" action="{{ route('teacher.authenticate') }}">
          @csrf
          <div class="mb-3">
            <label class="form-label" for="teacher-username">Username</label>
            <input id="teacher-username" class="form-control" name="username" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label" for="teacher-password">Password</label>
            <input id="teacher-password" class="form-control" type="password" name="password" autocomplete="current-password" required>
          </div>
          <button class="btn btn-primary emc-icon-button w-100" type="submit"><x-icon name="log-in" />Sign in</button>
        </form>
        <aside class="emc-auth-help" aria-label="Teacher login help">
          <p><strong>What you need:</strong> your username and password from the school administrator. Your administrator also needs to assign your classes or subjects for them to appear after sign-in.</p>
          <p>If you do not have your login details or have forgotten your password, ask the administrator to create your account or reset your password. Change the temporary password after signing in.</p>
        </aside>
        <a class="emc-icon-label mt-3" href="{{ route('home') }}"><x-icon name="arrow-left" />Back to home</a>
      </div>
    </section>
  </div>
</div>
@endsection
