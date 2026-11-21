<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1e6b52">
  <title>Early Mercy College CBT</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
  <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
</head>
<body class="bg-light">
  <a class="emc-skip-link" href="#main-content">Skip to main content</a>
  <nav class="navbar navbar-dark emc-navbar mb-4" aria-label="Main navigation">
    <div class="container">
      <a class="navbar-brand" href="{{ route('home') }}">
        <img src="{{ asset('images/logo.svg') }}" alt="" height="38">
        <span>Early Mercy College</span>
      </a>
      @if(session('admin_id'))
        <a class="emc-nav-dashboard" href="{{ route('admin.dashboard') }}"><x-icon name="school" />Dashboard</a>
        <div class="emc-nav-user">
          <span>{{ session('admin_name') }}</span>
          <form method="post" action="{{ route('logout') }}">@csrf
            <button class="btn btn-sm btn-outline-light emc-icon-button" type="submit"><x-icon name="log-out" />Logout</button>
          </form>
        </div>
      @elseif(session('teacher_id'))
        <a class="emc-nav-dashboard" href="{{ route('teacher.dashboard') }}"><x-icon name="book-open" />Dashboard</a>
        <div class="emc-nav-user">
          <span>{{ session('teacher_name') }}</span>
          <form method="post" action="{{ route('teacher.logout') }}">@csrf
            <button class="btn btn-sm btn-outline-light emc-icon-button" type="submit"><x-icon name="log-out" />Logout</button>
          </form>
        </div>
      @elseif(session('student_id'))
        <div class="emc-nav-user">
          <span>{{ session('student_name') }}</span>
          <form method="post" action="{{ route('student.logout') }}" data-clear-exam-cache>@csrf
            <button class="btn btn-sm btn-outline-light emc-icon-button" type="submit"><x-icon name="log-out" />Logout</button>
          </form>
        </div>
      @endif
    </div>
  </nav>
  <main id="main-content" class="container pb-5">
    @if(session('success'))<div class="alert alert-success emc-icon-label" role="status"><x-icon name="check-circle" />{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger emc-icon-label" role="alert"><x-icon name="alert" />{{ session('error') }}</div>@endif
    @if($errors->any())
      <div class="alert alert-danger" role="alert">
        <x-icon name="alert" />
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
      </div>
    @endif
    @yield('content')
  </main>
  @yield('scripts')
  <script>
  if('serviceWorker' in navigator&&window.isSecureContext){
    navigator.serviceWorker.register(@json(asset('service-worker.js'))).catch(error=>console.error('Offline support could not be registered.',error));
  }
  document.querySelectorAll('form[data-clear-exam-cache]').forEach(form=>form.addEventListener('submit',event=>{
    if(form.dataset.cacheCleared)return;
    event.preventDefault();
    Promise.all(('caches' in window?['emc-exam-v1','emc-shell-v1']:[]).map(name=>caches.delete(name))).then(()=>{
      Object.keys(localStorage).filter(key=>key.startsWith('emc_exam_')||key.startsWith('emc_answers_')).forEach(key=>localStorage.removeItem(key));
    }).catch(error=>console.error('Offline exam data could not be cleared.',error)).finally(()=>{
      form.dataset.cacheCleared='true';
      form.requestSubmit();
    });
  }));
  </script>
</body>
</html>
