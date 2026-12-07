<!-- Left navbar links --> 
<ul class="navbar-nav"> 
    <li class="nav-item"> 
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i 
class="fas fa-bars"></i></a> 
    </li> 
</ul> 
 
<!-- Right navbar links --> 
<ul class="navbar-nav ml-auto"> 
    <li class="nav-item d-flex align-items-center">
        <button type="button" class="btn btn-link nav-link theme-toggle" data-theme-toggle
            aria-label="Aktifkan tema gelap" aria-pressed="false" title="Aktifkan tema gelap">
            <i class="fas fa-moon" aria-hidden="true"></i>
        </button>
    </li>
    <!-- Profile Dropdown Menu --> 
    <li class="nav-item dropdown d-flex align-items-center"> 
    <a class="nav-link dropdown-toggle d-inline-flex align-items-center py-1 profile-menu-toggle" href="#" 
        id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria
expanded="false"> 
        <b class="profile-menu-name">{{ Auth::user()->nama }}</b>
        <img src="{{ asset('storage/' . (Auth::user()->image ?: 'profil-pic/default.jpg')) }}"
            class="rounded-circle profile-menu-avatar" alt="Foto profil {{ Auth::user()->nama }}" loading="lazy" />
    </a> 
    <div class="dropdown-menu dropdown-menu-right">
            <a class="dropdown-item" href="{{ route('admin.profil') }}">
                <i class="fas fa-solid fa-user nav-icon"></i>&nbsp; Profil Saya
            </a>
            <a class="dropdown-item" href="{{ route('admin.ganti-password') }}">
                <i class="fas fa-solid fa-lock nav-icon"></i>&nbsp; Ganti Password
            </a>
            <div class="dropdown-divider"></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item">
                    <i class="fas fa-sign-out-alt nav-icon"></i>&nbsp; Logout
                </button>
            </form>
        </div>
    </li> 
</ul> 