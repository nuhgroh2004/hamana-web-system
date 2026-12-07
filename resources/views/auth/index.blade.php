<x-layouts.auth title="Masuk · Hamana Works Indonesia">
<div class="wrap">
    <header>
        <a class="brand" href="#" aria-label="HWI">
            <svg xmlns="http://www.w3.org/2000/svg" width="135" height="54" viewBox="0 0 135 54" aria-hidden="true">
                <defs>
                    <style>
                        .cls-1 {
                            fill: #004098;
                            fill-rule: evenodd;
                        }
                    </style>
                </defs>
                <path id="logo.svg" class="cls-1" d="M112.5,82C74.648,82,45,70.141,45,55s29.65-27,67.5-27S180,39.86,180,55,150.351,82,112.5,82Zm0-51.6C77.211,30.4,47.4,41.665,47.4,55s29.813,24.6,65.1,24.6S177.6,68.335,177.6,55,147.789,30.4,112.5,30.4ZM91.717,55.773h4.658L94.456,40h-4.67L81.159,55.773h4.656l0.667-1.218h5.086Zm-3.169-4.995,2.1-3.832,0.466,3.832H88.548ZM124.2,55.773h4.657L126.939,40h-4.67l-8.626,15.777H118.3l0.666-1.218h5.087Zm-3.17-4.995,2.1-3.832,0.466,3.832h-2.562Zm33.537,4.995h4.656L157.306,40h-4.669l-8.628,15.777h4.657l0.667-1.218h5.086Zm-3.17-4.995,2.1-3.832,0.466,3.832H151.4ZM78.877,40.053l-1.225,5.761H73l1.225-5.761H69.87l-3.342,15.72h4.355l1.192-5.606h4.652l-1.192,5.606h4.355l3.342-15.72H78.877Zm63.3,0-1.72,8.087-2.893-8.087H133.17l-3.342,15.72h4.354l1.733-8.154,2.919,8.154h4.354l3.342-15.72h-4.354Zm-26.826,0L115.381,40H111.9l-0.031.057h-0.058l-0.037.173-5.663,10.358L104.85,40.226l0.037-.173h-0.059L104.822,40h-3.484l0.007,0.057h-0.813L97.19,55.773h4.354l1.089-5.124,0.624,5.124h3.5l2.8-5.124-1.09,5.124h4.355l3.342-15.72H115.35Zm17.485,32.787,5.444,0.041-4.24-9.464,7.581-6.253-6.294-.024-5.444,4.522,0.957-4.507h-4.42l-3.331,15.67h4.421l1.038-4.88,1.6-1.319ZM90.918,57.155l-3.03,6.957-0.1-6.957H83.943l-3.026,6.953-0.071-6.953H76.425l0.159,15.67H81l3.056-7.108L84.1,72.825h4.421l6.82-15.67h-4.42Zm11.763-.41c-4.745,0-8.477,3.2-9.533,8.164-1.082,5.093,1.276,8.275,6.093,8.275,4.561,0,8.407-3.384,9.459-8.331C109.746,59.925,107.389,56.745,102.681,56.745ZM99.959,69.376c-1.968,0-2.822-1.692-2.232-4.467,0.586-2.759,2.13-4.395,4.134-4.395,1.986,0,2.815,1.635,2.221,4.432C103.5,67.7,101.945,69.376,99.959,69.376Zm21.582,0.584c-0.707-3.77-.772-3.9-2.021-4.338a4.807,4.807,0,0,0,3.6-4.027c0.594-2.8-.846-4.413-3.936-4.413l-7.99-.043-3.347,15.744,4.595-.035,1.168-5.537h1.324c1.287,0,1.544.35,1.876,2.594a14.887,14.887,0,0,1,.269,2.978h5.111C121.96,71.965,121.772,71.119,121.541,69.96Zm-4.812-6.435h-2.317l0.563-2.648h2.317a0.977,0.977,0,0,1,1.106,1.287A1.626,1.626,0,0,1,116.729,63.525Zm26.061,4.032c-0.094,1.305.51,1.93,1.871,1.93a1.914,1.914,0,0,0,2.115-1.305c0.2-.919,0-1.03-2.817-1.71-1.874-.441-2.335-0.606-2.918-1.066a3.649,3.649,0,0,1-1.133-3.843c0.645-3.035,3.445-4.873,7.381-4.873,3.659,0,5.33,1.4,5.4,4.522l-4.8.5a1.226,1.226,0,0,0-1.482-1.416,1.732,1.732,0,0,0-1.875,1.121c-0.168.792-.168,0.792,3.573,1.619,2.867,0.7,3.98,2.3,3.417,4.945-0.712,3.346-3.477,5.205-7.763,5.205-4.211,0-5.9-1.583-5.587-5.205Z" transform="translate(-45 -28)"/>
            </svg>
        </a>
        <nav class="pill" aria-label="Navigasi"><a href="#">Privasi dan ketentuan</a><a href="#">FAQ</a></nav>
    </header>

    <main class="grid">
        <section>
            <h1>Selamat datang di <span>Hamana Works Indonesia</span></h1>

            <form id="f" method="POST" action="{{ route('login.post') }}" novalidate>
                @csrf
                <div class="row">
                    <label class="lbl" for="email">Email</label>
                    <input class="fld @error('email') bad @enderror"
                           id="email"
                           name="email"
                           type="email"
                           autocomplete="email"
                           placeholder="email@gmail.com"
                           value="{{ old('email') }}">
                </div>
                <div class="row">
                    <label class="lbl" for="pw">Password</label>
                    <div class="fld-wrap">
                        <input class="fld @error('password') bad @enderror"
                               id="pw"
                               name="password"
                               type="password"
                               autocomplete="current-password"
                               placeholder="Masukkan password">
                        <button class="eye" id="toggle-pw" type="button" aria-label="Tampilkan password" aria-pressed="false">
                            <svg class="eye-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>
                <label class="rem" for="remember">
                    <input type="hidden" name="remember" value="0">
                    <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember', true))>
                    <span>Ingat saya</span>
                </label>
                <div class="err" id="err" role="alert" aria-live="polite">@if ($errors->any()){{ $errors->first() }}@endif</div>
                <button class="go" id="go" type="submit">
                    <span>Login</span>
                </button>
            </form>
        </section>

        <aside class="hero" aria-hidden="true">
            <img src="{{ asset('assets/hero-login.png') }}" alt="">
        </aside>
    </main>
</div>
</x-layouts.auth>
