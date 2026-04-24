<?php 
include('shared/_header.php');
echo '<link rel="stylesheet" href="css/premium-theme.css" />';
?>

<body class="deep-blue-theme">
<?php include('shared/_navbar.php'); ?>

<!-- Page Header -->
<header class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">Our Facilities</h1>
        <p class="page-subtitle">State-of-the-art infrastructure for comprehensive healthcare education</p>
        <div class="breadcrumb">Home / Academics / Facilities</div>
    </div>
</header>

<!-- Main Content -->
<main class="main-content">
    <div class="container">
        <section class="facilities-intro">
            <p class="intro-text">Iganga School of Nursing and Midwifery is committed to providing students with modern, well-equipped facilities that enhance learning and practical training experiences.</p>
        </section>

        <section class="facilities-grid">
            <div class="facility-card">
                <div class="facility-image">
                    <img src="images/library.jpg" alt="Library" />
                </div>
                <div class="facility-content">
                    <h3>Modern Library</h3>
                    <p>Well-stocked library with thousands of medical textbooks, journals, and digital resources for comprehensive learning.</p>
                    <ul>
                        <li>Over 5,000 medical textbooks</li>
                        <li>Digital e-learning resources</li>
                        <li>24/7 study areas</li>
                        <li>Research databases access</li>
                    </ul>
                </div>
            </div>

            <div class="facility-card">
                <div class="facility-image">
                    <img src="images/laboratory.jpg" alt="Laboratory" />
                </div>
                <div class="facility-content">
                    <h3>Science Laboratories</h3>
                    <p>Fully equipped laboratories for practical training in anatomy, physiology, microbiology, and clinical skills.</p>
                    <ul>
                        <li>Anatomy and physiology lab</li>
                        <li>Microbiology lab</li>
                        <li>Clinical skills lab</li>
                        <li>Chemistry lab</li>
                    </ul>
                </div>
            </div>

            <div class="facility-card">
                <div class="facility-image">
                    <img src="images/classroom.jpg" alt="Classroom" />
                </div>
                <div class="facility-content">
                    <h3>Smart Classrooms</h3>
                    <p>Technology-enabled classrooms with modern teaching aids for interactive and engaging learning experiences.</p>
                    <ul>
                        <li>Interactive whiteboards</li>
                        <li>Multimedia projectors</li>
                        <li>Video conferencing</li>
                        <li>High-speed internet</li>
                    </ul>
                </div>
            </div>

            <div class="facility-card">
                <div class="facility-image">
                    <img src="images/dormitory.jpg" alt="Dormitory" />
                </div>
                <div class="facility-content">
                    <h3>Student Hostels</h3>
                    <p>Comfortable and secure accommodation facilities with modern amenities for both male and female students.</p>
                    <ul>
                        <li>Separate hostels for male/female</li>
                        <li>24/7 security</li>
                        <li>Study rooms</li>
                        <li>Recreational areas</li>
                    </ul>
                </div>
            </div>

            <div class="facility-card">
                <div class="facility-image">
                    <img src="images/clinical.jpg" alt="Clinical Skills" />
                </div>
                <div class="facility-content">
                    <h3>Clinical Skills Center</h3>
                    <p>Advanced simulation center for practicing clinical procedures in a controlled environment.</p>
                    <ul>
                        <li>High-fidelity mannequins</li>
                        <li>Simulation rooms</li>
                        <li>Skills practice stations</li>
                        <li>Debriefing facilities</li>
                    </ul>
                </div>
            </div>

            <div class="facility-card">
                <div class="facility-image">
                    <img src="images/cafeteria.jpg" alt="Cafeteria" />
                </div>
                <div class="facility-content">
                    <h3>Cafeteria & Dining</h3>
                    <p>Modern dining facilities serving nutritious meals to support student health and well-being.</p>
                    <ul>
                        <li>Nutritious meal plans</li>
                        <li>Hygienic food preparation</li>
                        <li>Vegetarian options</li>
                        <li>Snack bar and café</li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="sports-facilities">
            <h2 class="section-title">Sports & Recreation</h2>
            <div class="sports-grid">
                <div class="sport-item">
                    <div class="sport-icon">
                        <i class="fas fa-basketball-ball"></i>
                    </div>
                    <h4>Basketball Court</h4>
                    <p>Full-size basketball court with professional equipment</p>
                </div>
                <div class="sport-item">
                    <div class="sport-icon">
                        <i class="fas fa-volleyball-ball"></i>
                    </div>
                    <h4>Volleyball Court</h4>
                    <p>Outdoor volleyball court for recreational activities</p>
                </div>
                <div class="sport-item">
                    <div class="sport-icon">
                        <i class="fas fa-football-ball"></i>
                    </div>
                    <h4>Football Field</h4>
                    <p>Well-maintained football field for sports activities</p>
                </div>
                <div class="sport-item">
                    <div class="sport-icon">
                        <i class="fas fa-running"></i>
                    </div>
                    <h4>Running Track</h4>
                    <p>Professional running track for athletics training</p>
                </div>
            </div>
        </section>

        <section class="virtual-tour">
            <h2 class="section-title">Take a Virtual Tour</h2>
            <div class="tour-container">
                <div class="tour-placeholder">
                    <i class="fas fa-play-circle"></i>
                    <p>Virtual tour coming soon</p>
                </div>
                <div class="tour-info">
                    <h3>Experience Our Campus</h3>
                    <p>Take a virtual tour of our beautiful campus and explore our world-class facilities from the comfort of your home.</p>
                    <button class="tour-btn">Start Virtual Tour</button>
                </div>
            </div>
        </section>
    </div>
</main>

<?php include('shared/_footer.php'); ?>

<style>
.page-header {
    margin-top: 120px;
    padding: 4rem 0;
    background: linear-gradient(135deg, #0a1628 0%, #2563eb 100%);
    color: white;
    text-align: center;
}

.page-header-content {
    max-width: 800px;
    margin: 0 auto;
    padding: 0 2rem;
}

.page-title {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 1rem;
    font-family: 'Playfair Display', serif;
}

.page-subtitle {
    font-size: 1.2rem;
    margin-bottom: 1rem;
    opacity: 0.9;
}

.breadcrumb {
    font-size: 0.9rem;
    opacity: 0.8;
}

.main-content {
    padding: 4rem 0;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
}

.facilities-intro {
    text-align: center;
    margin-bottom: 4rem;
}

.intro-text {
    font-size: 1.1rem;
    color: #64748b;
    max-width: 800px;
    margin: 0 auto;
    line-height: 1.6;
}

.facilities-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 3rem;
    margin-bottom: 4rem;
}

.facility-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}

.facility-card:hover {
    transform: translateY(-10px);
}

.facility-image {
    height: 200px;
    overflow: hidden;
}

.facility-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.facility-card:hover .facility-image img {
    transform: scale(1.1);
}

.facility-content {
    padding: 2rem;
}

.facility-content h3 {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 1rem;
    color: #0a1628;
}

.facility-content p {
    color: #64748b;
    line-height: 1.6;
    margin-bottom: 1.5rem;
}

.facility-content ul {
    list-style: none;
}

.facility-content li {
    padding: 0.5rem 0;
    color: #64748b;
    position: relative;
    padding-left: 1.5rem;
}

.facility-content li::before {
    content: "✓";
    position: absolute;
    left: 0;
    color: #22c55e;
    font-weight: bold;
}

.section-title {
    font-size: 2rem;
    font-weight: 700;
    text-align: center;
    margin-bottom: 3rem;
    color: #0a1628;
    font-family: 'Playfair Display', serif;
}

.sports-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    margin-bottom: 4rem;
}

.sport-item {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    text-align: center;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}

.sport-item:hover {
    transform: translateY(-5px);
}

.sport-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #FFD700, #fbbf24);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
    color: #0a1628;
}

.sport-item h4 {
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    color: #0a1628;
}

.sport-item p {
    color: #64748b;
    font-size: 0.9rem;
}

.tour-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    align-items: center;
}

.tour-placeholder {
    background: linear-gradient(135deg, #f8fafc, #e2e8f0);
    border-radius: 15px;
    height: 300px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: #64748b;
}

.tour-placeholder p {
    font-size: 1rem;
    margin-top: 1rem;
    color: #64748b;
}

.tour-info h3 {
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 1rem;
    color: #0a1628;
}

.tour-info p {
    color: #64748b;
    line-height: 1.6;
    margin-bottom: 2rem;
}

.tour-btn {
    background: linear-gradient(135deg, #0a1628, #2563eb);
    color: white;
    padding: 1rem 2rem;
    border: none;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.tour-btn:hover {
    transform: scale(1.05);
}

@media (max-width: 768px) {
    .page-title {
        font-size: 2rem;
    }
    
    .facilities-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .sports-grid {
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    }
    
    .tour-container {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .tour-placeholder {
        height: 200px;
    }
}
</style>

</body>
</html>
