@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card">
      <div class="card-body">
        <h1 class="h3 emc-page-title">Change administrator password</h1>
        <p>Set a new password before continuing. Use at least 12 characters and do not reuse a shared or default password.</p>
        <form method="post" action="{{ route('admin.password.update') }}">
          @csrf
          @method('PUT')
          <div class="mb-3">
            <label for="current_password" class="form-label">Current password</label>
            <input id="current_password" class="form-control" type="password" name="current_password" autocomplete="current-password" required>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">New password</label>
            <input id="password" class="form-control" type="password" name="password" autocomplete="new-password" minlength="12" required>
          </div>
          <div class="mb-3">
            <label for="password_confirmation" class="form-label">Confirm new password</label>
            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
          </div>
          <button class="btn btn-primary" type="submit">Save new password</button>
        </form>
        <form class="mt-3" method="post" action="{{ route('logout') }}">@csrf
          <button class="btn btn-outline-secondary" type="submit">Log out instead</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
