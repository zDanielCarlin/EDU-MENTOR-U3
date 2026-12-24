<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title','Acceso') · EduMentor RAG</title>
<link rel="stylesheet" href="{{ asset('assets/app.css') }}">
<script defer src="{{ asset('assets/app.js') }}"></script></head>
<body class="auth-body">
<div class="auth-layout">
 <aside class="auth-showcase">
   <a class="brand brand-large" href="{{ route('login') }}"><span class="brand-mark">✦</span><span><strong>EduMentor</strong><small>RAG / Campus</small></span></a>
   <div class="auth-showcase-body"><span class="eyebrow bright">EDUCACIÓN · CONOCIMIENTO · IA</span>
     <h1>Aprender es<br><em>conectar</em> ideas.</h1>
     <p>Una plataforma donde tus cursos, recursos y preguntas se encuentran en un solo lugar.</p>
     <div class="showcase-visual"><div class="visual-top"><span class="mini-dot"></span> Materiales autorizados <span>● ● ●</span></div><div class="visual-row">▤ <span>Sistemas Distribuidos</span><b>ACTIVO</b></div><div class="visual-row">✦ <span>Respuestas con fuentes</span><b>IA</b></div><div class="visual-line"></div><div class="visual-line short"></div></div>
   </div>
   <div class="auth-showcase-foot">Universidad Nacional del Santa · Unidad III</div>
 </aside>
 <main class="auth-panel"><div class="auth-panel-inner">
   <div class="auth-mobile-brand">✦ EduMentor RAG</div>
   @if(session('success'))<div class="alert alert-success">{{session('success')}}</div>@endif
   @if($errors->any())<div class="alert alert-error">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>@endif
   @yield('content')
   <p class="auth-copyright">© {{ date('Y') }} EduMentor RAG · Entorno académico</p>
 </div></main>
</div></body></html>
