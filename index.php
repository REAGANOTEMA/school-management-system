<?php 
include('shared/_header.php');
echo '<link rel="stylesheet" href="css/home-enhanced.css" />';
echo '<link rel="stylesheet" href="css/premium-theme.css" />';
?>
<style>
/* Full Screen Hero Slider */
.fullscreen-hero {
    position: relative;
    width: 100vw;
    height: 100vh;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}

.hero-slider {
    position: relative;
    width: 100%;
    height: 100%;
    display: flex;
    transition: transform 0.5s ease-in-out;
}

.hero-slide {
    position: absolute;
    width: 100%;
    height: 100%;
    opacity: 0;
    transition: opacity 1s ease-in-out;
    display: flex;
    align-items: center;
    justify-content: center;
}

.hero-slide.active {
    opacity: 1;
    position: relative;
}

.hero-background {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    animation: zoomInOut 15s ease-in-out infinite;
}

.hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(10, 22, 40, 0.7) 0%, rgba(37, 99, 235, 0.5) 100%);
    z-index: 1;
}

.hero-particles {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: 
        radial-gradient(circle at 20% 20%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(37, 99, 235, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 50% 50%, rgba(6, 182, 212, 0.05) 0%, transparent 50%);
    animation: floatParticles 20s ease-in-out infinite;
    z-index: 2;
}

.hero-content-container {
    position: relative;
    z-index: 3;
}

.min-vh-100 {
    min-height: 100vh;
}

/* Slide Navigation */
.slide-navigation {
    position: absolute;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 20px;
    z-index: 10;
}

.slide-prev, .slide-next {
    background: rgba(255, 255, 255, 0.2);
    border: 2px solid rgba(255, 215, 0, 0.8);
    color: #FFD700;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.slide-prev:hover, .slide-next:hover {
    background: rgba(255, 215, 0, 0.3);
    transform: scale(1.1);
    border-color: #FFD700;
}

/* Slide Indicators */
.slide-indicators {
    position: absolute;
    bottom: 100px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 15px;
    z-index: 10;
}

.indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.3);
    border: 2px solid rgba(255, 215, 0, 0.5);
    cursor: pointer;
    transition: all 0.3s ease;
}

.indicator.active {
    background: #FFD700;
    border-color: #FFD700;
    transform: scale(1.3);
}

.indicator:hover {
    background: rgba(255, 215, 0, 0.7);
    border-color: #FFD700;
}

/* Slide Content */
.slide-badge {
    background: rgba(10, 22, 40, 0.9);
    color: #FFD700;
    padding: 10px 20px;
    border-radius: 25px;
    display: inline-block;
    margin-bottom: 20px;
    border: 2px solid #FFD700;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.slide-title {
    font-size: 3rem;
    font-weight: 700;
    color: white;
    margin-bottom: 20px;
    text-shadow: 0 4px 8px rgba(0, 0, 0, 0.5);
}

.slide-description {
    font-size: 1.2rem;
    color: rgba(255, 255, 255, 0.9);
    margin-bottom: 30px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
    max-width: 600px;
}

/* Animations */
@keyframes zoomInOut {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
}

@keyframes floatParticles {
    0%, 100% {
        transform: translateY(0) rotate(0deg);
    }
    33% {
        transform: translateY(-20px) rotate(120deg);
    }
    66% {
        transform: translateY(20px) rotate(240deg);
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .slide-title {
        font-size: 2rem;
    }
    
    .slide-description {
        font-size: 1rem;
    }
    
    .slide-navigation {
        bottom: 20px;
    }
    
    .slide-indicators {
        bottom: 70px;
    }
    
    .hero-stats {
        flex-direction: column;
        gap: 10px;
    }
    
    .stat-item {
        min-width: auto;
    }
}

/* Enhanced Existing Styles */
.hero-content {
    position: relative;
    z-index: 4;
}

.hero-badge {
    background: rgba(10, 22, 40, 0.9);
    color: #FFD700;
    padding: 15px 25px;
    border-radius: 25px;
    display: inline-block;
    margin-bottom: 20px;
    border: 2px solid #FFD700;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.hero-title {
    font-size: 3.5rem;
    font-weight: 700;
    color: white;
    margin-bottom: 20px;
    text-shadow: 0 4px 8px rgba(0, 0, 0, 0.5);
    line-height: 1.2;
}

.hero-mission {
    font-size: 1.3rem;
    color: rgba(255, 255, 255, 0.9);
    margin-bottom: 25px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
    max-width: 500px;
}

.hero-motto {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.motto-logo {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid #FFD700;
}

.hero-stats {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
}

.stat-item {
    background: rgba(10, 22, 40, 0.8);
    padding: 15px 20px;
    border-radius: 15px;
    text-align: center;
    min-width: 120px;
    border: 1px solid rgba(255, 215, 0, 0.3);
}

.stat-number {
    display: block;
    font-size: 2rem;
    font-weight: 700;
    color: #FFD700;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9rem;
    color: white;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.hero-cta {
    display: flex;
    gap: 15px;
}

.btn {
    padding: 15px 30px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.btn-primary {
    background: linear-gradient(135deg, #FFD700, #fbbf24);
    color: #0a1628;
    border: 2px solid #FFD700;
}

.btn-outline-primary {
    background: transparent;
    color: #FFD700;
    border: 2px solid #FFD700;
}

.btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(255, 215, 0, 0.3);
}

.gold-glow {
    text-shadow: 0 0 20px rgba(255, 215, 0, 0.5);
}

.highlight {
    color: #FFD700;
}

.text-center {
    text-align: center;
}
</style>

  <main>
    <div class="big-wrapper light">
      <img src="./images/school-logo.jpeg" alt="" class="shape" />

     <?php include('shared/_navbar.php'); ?>
     
     <!-- Full Screen Hero Section with Perfect Slides -->
     <section class="fullscreen-hero">
        <div class="hero-slider">
            <!-- Slide 1 -->
            <div class="hero-slide active">
                <div class="hero-background" style="background-image: url('./images/classroom-photo-certificates-in-nurses-and-diploma.jpeg')"></div>
                <div class="hero-overlay"></div>
                <div class="hero-particles"></div>
                <div class="container hero-content-container">
                    <div class="row align-items-center min-vh-100">
                        <div class="col-12 col-md-6 hero-content">
                            <div class="hero-badge animate-fade-in gold-glow">
                                <img src="./images/school-logo.png" alt="School Logo" class="badge-logo" />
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
                                <div class="hero-motto animate-fade-in">
                                    <img src="./images/school-logo.png" alt="School Logo" class="motto-logo gold-glow" />
                                    <span class="badge-premium">Chosen to serve</span>
                                </div>
                                <div class="hero-stats animate-fade-in">
                                    <div class="stat-item">
                                        <span class="stat-number gold-glow">315+</span>
                                        <span class="stat-label">Students</span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number gold-glow">100%</span>
                                        <span class="stat-label">Midwifery Pass Rate</span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number gold-glow">85%+</span>
                                        <span class="stat-label">Nursing Pass Rate</span>
                                    </div>
                                </div>
                                <div class="hero-cta animate-slide-up">
                                    <a href="login.php" class="btn btn-primary btn-lg gold-glow">
                                        <i class="fa-solid fa-graduation-cap"></i>
                                        Get Started
                                    </a>
                                    <a href="about-us.php" class="btn btn-outline-primary btn-lg">
                                        <i class="fa-solid fa-info-circle"></i>
                                        Learn More
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 2 -->
            <div class="hero-slide">
                <div class="hero-background" style="background-image: url('./images/students-in-class.jpg')"></div>
                <div class="hero-overlay"></div>
                <div class="hero-particles"></div>
                <div class="container hero-content-container">
                    <div class="row align-items-center min-vh-100">
                        <div class="col-12 hero-content text-center">
                            <div class="slide-badge animate-fade-in">
                                <span class="badge-premium">Modern Learning Environment</span>
                            </div>
                            <h2 class="slide-title animate-slide-up">
                                Interactive <span class="highlight gold-glow">Classroom Experience</span>
                            </h2>
                            <p class="slide-description animate-slide-up">
                                State-of-the-art facilities with advanced teaching methods for comprehensive healthcare education
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 3 -->
            <div class="hero-slide">
                <div class="hero-background" style="background-image: url('./images/students-in-class.jpg')"></div>
                <div class="hero-overlay"></div>
                <div class="hero-particles"></div>
                <div class="container hero-content-container">
                    <div class="row align-items-center min-vh-100">
                        <div class="col-12 hero-content text-center">
                            <div class="slide-badge animate-fade-in">
                                <span class="badge-premium">Academic Excellence</span>
                            </div>
                            <h2 class="slide-title animate-slide-up">
                                Dedicated <span class="highlight gold-glow">Healthcare Professionals</span>
                            </h2>
                            <p class="slide-description animate-slide-up">
                                Committed to producing competent and compassionate nursing and midwifery professionals
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Slide Navigation -->
        <div class="slide-navigation">
            <button class="slide-prev" onclick="changeSlide(-1)">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="slide-next" onclick="changeSlide(1)">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>

        <!-- Slide Indicators -->
        <div class="slide-indicators">
            <span class="indicator active" onclick="goToSlide(0)"></span>
            <span class="indicator" onclick="goToSlide(1)"></span>
            <span class="indicator" onclick="goToSlide(2)"></span>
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
              <img src="images/students-in-class.jpg" class="d-block w-100" alt="Students in Classroom">
              <div class="carousel-caption">
                <h3>Interactive Learning Environment</h3>
                <p>Students engaged in active learning with modern teaching methods</p>
              </div>
            </div>
            <div class="carousel-item">
              <img src="images/students-in-class.jpg" class="d-block w-100" alt="Classroom Learning">
              <div class="carousel-caption">
                <h3>Collaborative Education</h3>
                <p>Hands-on learning experiences in our modern classrooms</p>
              </div>
            </div>
            <div class="carousel-item">
              <img src="images/students-in-class.jpg" class="d-block w-100" alt="Student Engagement">
              <div class="carousel-caption">
                <h3>Academic Excellence</h3>
                <p>Dedicated students pursuing quality healthcare education</p>
              </div>
            </div>
            <div class="carousel-item">
              <img src="images/students-in-class.jpg" class="d-block w-100" alt="Classroom Activities">
              <div class="carousel-caption">
                <h3>Modern Teaching Methods</h3>
                <p>Advanced educational approaches for effective learning</p>
              </div>
            </div>
            <div class="carousel-item">
              <img src="images/students-in-class.jpg" class="d-block w-100" alt="Learning Community">
              <div class="carousel-caption">
                <h3>Supportive Learning Community</h3>
                <p>Creating an environment where students thrive and succeed</p>
              </div>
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

<script>
// Perfect Hero Slider JavaScript
let currentSlide = 0;
const slides = document.querySelectorAll('.hero-slide');
const totalSlides = slides.length;
const indicators = document.querySelectorAll('.indicator');

function showSlide(index) {
    // Hide all slides
    slides.forEach(slide => slide.classList.remove('active'));
    indicators.forEach(indicator => indicator.classList.remove('active'));
    
    // Show current slide
    slides[index].classList.add('active');
    indicators[index].classList.add('active');
    
    // Update slider position
    const slider = document.querySelector('.hero-slider');
    slider.style.transform = `translateX(-${index * 100}%)`;
}

function changeSlide(direction) {
    currentSlide += direction;
    
    // Loop slides
    if (currentSlide >= totalSlides) {
        currentSlide = 0;
    } else if (currentSlide < 0) {
        currentSlide = totalSlides - 1;
    }
    
    showSlide(currentSlide);
}

function goToSlide(index) {
    currentSlide = index;
    showSlide(currentSlide);
}

// Auto-play slider
setInterval(() => {
    changeSlide(1);
}, 5000); // Change slide every 5 seconds

// Initialize first slide
showSlide(0);

// Keyboard navigation
document.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') {
        changeSlide(-1);
    } else if (e.key === 'ArrowRight') {
        changeSlide(1);
    }
});

// Touch/Swipe support for mobile
let touchStartX = 0;
let touchEndX = 0;

document.addEventListener('touchstart', (e) => {
    touchStartX = e.changedTouches[0].screenX;
});

document.addEventListener('touchend', (e) => {
    touchEndX = e.changedTouches[0].screenX;
    handleSwipe();
});

function handleSwipe() {
    const swipeThreshold = 50;
    const diff = touchStartX - touchEndX;
    
    if (Math.abs(diff) > swipeThreshold) {
        if (diff > 0) {
            changeSlide(1); // Swipe left - next slide
        } else {
            changeSlide(-1); // Swipe right - previous slide
        }
    }
}

// Pause auto-play on hover
const heroSection = document.querySelector('.fullscreen-hero');
heroSection.addEventListener('mouseenter', () => {
    // Pause auto-play on hover
    clearInterval(autoPlayInterval);
});

heroSection.addEventListener('mouseleave', () => {
    // Resume auto-play
    autoPlayInterval = setInterval(() => {
        changeSlide(1);
    }, 5000);
});

// Enhanced animations on scroll
window.addEventListener('scroll', () => {
    const scrolled = window.pageYOffset > 50;
    heroSection.classList.toggle('scrolled', scrolled);
});
</script>

<?php include('shared/_footer.php'); ?>
