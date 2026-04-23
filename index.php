<?php 
include('shared/_header.php');
echo '<link rel="stylesheet" href="css/home-enhanced.css" />';
echo '<link rel="stylesheet" href="css/premium-theme.css" />';
?>

  <main>
    <div class="big-wrapper light">
      <img src="./images/shape.png" alt="" class="shape" />

     <?php include('shared/_navbar.php'); ?>
     
     <!-- Premium Hero Section -->
     <section class="home-hero stripe-diagonal">
        <div class="hero-particles stripe-pattern"></div>
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-12 col-md-6 hero-content">
                    <div class="hero-badge animate-fade-in gold-glow">
                        <img src="./images/school-logo.png" alt="School Logo" class="badge-logo red-glow" />
                        <span class="badge-premium">Excellence in Healthcare Education</span>
                    </div>
                    <div class="hero-text">
                        <h1 class="hero-title animate-slide-up">
                            Iganga School of<br>
                            <span class="highlight gold-glow">Nursing & Midwifery</span>
                        </h1>
                        <p class="hero-mission animate-slide-up">
                            "To produce world class and competitive health workers through the use of modern teaching methods, technology and research"
                        </p>
                        <div class="hero-motto animate-fade-in red-glow">
                            <img src="./images/school-logo.png" alt="School Logo" class="motto-logo gold-glow" />
                            <span class="badge-premium">Chosen to serve</span>
                        </div>
                        <div class="hero-stats animate-fade-in">
                            <div class="stat-item stripe-horizontal red-glow">
                                <span class="stat-number gold-glow">315+</span>
                                <span class="stat-label">Students</span>
                            </div>
                            <div class="stat-item stripe-vertical red-glow">
                                <span class="stat-number gold-glow">100%</span>
                                <span class="stat-label">Midwifery Pass Rate</span>
                            </div>
                            <div class="stat-item stripe-diagonal red-glow">
                                <span class="stat-number gold-glow">85%+</span>
                                <span class="stat-label">Nursing Pass Rate</span>
                            </div>
                        </div>
                        <div class="hero-cta animate-slide-up">
                            <a href="login.php" class="btn btn-primary btn-lg gold-glow">
                                <i class="fa-solid fa-graduation-cap"></i>
                                Get Started
                            </a>
                            <a href="about-us.php" class="btn btn-outline-primary btn-lg red-glow">
                                <i class="fa-solid fa-info-circle"></i>
                                Learn More
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 hero-image">
                    <div class="image-container animate-float stripe-rotate">
                        <div class="image-frame red-glow">
                            <img src="./images/children.png" alt="Nursing Students" class="person" />
                            <div class="image-overlay stripe-pattern">
                                <div class="overlay-content">
                                    <i class="fa-solid fa-stethoscope gold-glow"></i>
                                    <span class="badge-premium">Professional Healthcare Training</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
     </section>


  <?php include('shared/feature-cards.php'); ?>
      

      <div class="container mt-3">
        <hr>
      </div>

      <div class="container mt-3 carousel-box">

        <div id="carouselExample" class="carousel slide">
          <div class="carousel-inner">
            <div class="carousel-item active">
              <img src="images/carousel1.jpg" class="d-block w-100" alt="...">
            </div>
            <div class="carousel-item">
              <img src="images/carousel2.jpg" class="d-block w-100" alt="...">
            </div>
            <div class="carousel-item">
              <img src="images/carousel3.jpg" class="d-block w-100" alt="...">
            </div>
          </div>
          <button class="carousel-control-prev" type="button" data-bs-target="#carouselExample" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#carouselExample" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
          </button>
        </div>

      </div>
    </div>


  </main>




  <?php include('shared/_footer.php'); ?>
