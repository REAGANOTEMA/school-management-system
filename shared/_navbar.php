<header class="premium-navbar stripe-horizontal">
  <div class="container">
    <div class="logo">
      <a href="./index.php" class="logo-link">
        <img src="./images/school-logo.png" alt="Iganga School of Nursing and Midwifery" class="school-logo" />
        <div class="school-name">
          <h2>I<span class="text-yellow">S</span>NM</h2>
          <span>Iganga School of Nursing & Midwifery</span>
        </div>
      </a>
    </div>

    <div class="nav-container">
      <nav class="main-nav">
        <ul class="nav-links">
          <li class="nav-item">
            <a href="./index.php" class="nav-link active">
              <i class="fas fa-home"></i>
              <span>Home</span>
            </a>
          </li>
          <li class="nav-item">
            <a href="./about-us.php" class="nav-link">
              <i class="fas fa-info-circle"></i>
              <span>About Us</span>
            </a>
          </li>
          <li class="nav-item dropdown">
            <a href="#" class="nav-link dropdown-toggle">
              <i class="fas fa-graduation-cap"></i>
              <span>Academics</span>
              <i class="fas fa-chevron-down"></i>
            </a>
            <ul class="dropdown-menu">
              <li><a href="./programs.php"><i class="fas fa-book"></i> Programs</a></li>
              <li><a href="./admissions.php"><i class="fas fa-user-plus"></i> Admissions</a></li>
              <li><a href="./facilities.php"><i class="fas fa-hospital"></i> Facilities</a></li>
              <li><a href="./faculty.php"><i class="fas fa-chalkboard-teacher"></i> Faculty</a></li>
            </ul>
          </li>
          <li class="nav-item dropdown">
            <a href="#" class="nav-link dropdown-toggle">
              <i class="fas fa-users"></i>
              <span>Student Portal</span>
              <i class="fas fa-chevron-down"></i>
            </a>
            <ul class="dropdown-menu">
              <li><a href="./student_panel/index.php"><i class="fas fa-sign-in-alt"></i> Student Login</a></li>
              <li><a href="./student_panel/timetable.php"><i class="fas fa-calendar"></i> Timetable</a></li>
              <li><a href="./student_panel/fee-payment.php"><i class="fas fa-credit-card"></i> Fee Payment</a></li>
              <li><a href="./student_panel/exam.php"><i class="fas fa-file-alt"></i> Exams</a></li>
            </ul>
          </li>
          <li class="nav-item">
            <a href="./contact.php" class="nav-link">
              <i class="fas fa-envelope"></i>
              <span>Contact</span>
            </a>
          </li>
          <li class="nav-item">
            <a href="./bursar_panel/login.php" class="nav-link bursar-link">
              <i class="fas fa-coins"></i>
              <span>Bursar</span>
            </a>
          </li>
        </ul>
      </nav>

      <div class="nav-actions">
        <div class="search-bar">
          <input type="text" placeholder="Search..." class="search-input">
          <button class="search-btn">
            <i class="fas fa-search"></i>
          </button>
        </div>
        <div class="auth-buttons">
          <a href="./login.php" class="btn btn-outline">
            <i class="fas fa-sign-in-alt"></i>
            Login
          </a>
          <a href="./register.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i>
            Register
          </a>
        </div>
      </div>
    </div>

    <!-- Mobile Menu Toggle -->
    <div class="mobile-menu-toggle">
      <button class="hamburger-menu">
        <span class="bar"></span>
        <span class="bar"></span>
        <span class="bar"></span>
      </button>
    </div>

    <!-- Mobile Menu -->
    <div class="mobile-nav">
      <div class="mobile-nav-header">
        <div class="mobile-logo">
          <img src="./images/school-logo.png" alt="School Logo">
          <h3 class="text-yellow">I<span class="text-yellow">S</span>NM</h3>
        </div>
        <button class="mobile-close">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <ul class="mobile-nav-links">
        <li><a href="./index.php"><i class="fas fa-home"></i> Home</a></li>
        <li><a href="./about-us.php"><i class="fas fa-info-circle"></i> About Us</a></li>
        <li class="mobile-dropdown">
          <a href="#" class="mobile-dropdown-toggle">
            <i class="fas fa-graduation-cap"></i> Academics
            <i class="fas fa-chevron-down"></i>
          </a>
          <ul class="mobile-submenu">
            <li><a href="./programs.php"><i class="fas fa-book"></i> Programs</a></li>
            <li><a href="./admissions.php"><i class="fas fa-user-plus"></i> Admissions</a></li>
            <li><a href="./facilities.php"><i class="fas fa-hospital"></i> Facilities</a></li>
            <li><a href="./faculty.php"><i class="fas fa-chalkboard-teacher"></i> Faculty</a></li>
          </ul>
        </li>
        <li class="mobile-dropdown">
          <a href="#" class="mobile-dropdown-toggle">
            <i class="fas fa-users"></i> Student Portal
            <i class="fas fa-chevron-down"></i>
          </a>
          <ul class="mobile-submenu">
            <li><a href="./student_panel/index.php"><i class="fas fa-sign-in-alt"></i> Student Login</a></li>
            <li><a href="./student_panel/timetable.php"><i class="fas fa-calendar"></i> Timetable</a></li>
            <li><a href="./student_panel/fee-payment.php"><i class="fas fa-credit-card"></i> Fee Payment</a></li>
            <li><a href="./student_panel/exam.php"><i class="fas fa-file-alt"></i> Exams</a></li>
          </ul>
        </li>
        <li><a href="./contact.php"><i class="fas fa-envelope"></i> Contact</a></li>
        <li><a href="./bursar_panel/login.php"><i class="fas fa-coins"></i> Bursar Portal</a></li>
      </ul>
      <div class="mobile-auth">
        <a href="./login.php" class="btn btn-outline">Login</a>
        <a href="./register.php" class="btn btn-primary">Register</a>
      </div>
    </div>
  </div>
</header>