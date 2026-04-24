<?php 
include('shared/_header.php');
echo '<link rel="stylesheet" href="css/premium-theme.css" />';
?>

<body class="deep-blue-theme">
<?php include('shared/_navbar.php'); ?>

<!-- Page Header -->
<header class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">Admissions</h1>
        <p class="page-subtitle">Join our prestigious healthcare education institution</p>
        <div class="breadcrumb">Home / Academics / Admissions</div>
    </div>
</header>

<!-- Main Content -->
<main class="main-content">
    <div class="container">
        <section class="admission-process">
            <h2 class="section-title">Admission Process</h2>
            <div class="process-timeline">
                <div class="timeline-item">
                    <div class="timeline-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>1. Application Form</h3>
                        <p>Fill out the online application form with accurate personal and academic information.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-icon">
                        <i class="fas fa-file-upload"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>2. Document Submission</h3>
                        <p>Submit required documents including academic certificates, birth certificate, and medical fitness report.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-icon">
                        <i class="fas fa-edit"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>3. Entrance Examination</h3>
                        <p>Appear for the entrance examination covering science subjects and general aptitude.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>4. Interview</h3>
                        <p>Attend the personal interview to assess your suitability for healthcare profession.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>5. Admission Offer</h3>
                        <p>Successful candidates receive admission offers and complete the enrollment process.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="important-dates">
            <h2 class="section-title">Important Dates</h2>
            <div class="dates-grid">
                <div class="date-card">
                    <div class="date-month">JAN</div>
                    <div class="date-info">
                        <h4>Application Opens</h4>
                        <p>January 15, 2026</p>
                    </div>
                </div>
                <div class="date-card">
                    <div class="date-month">MAR</div>
                    <div class="date-info">
                        <h4>Application Deadline</h4>
                        <p>March 31, 2026</p>
                    </div>
                </div>
                <div class="date-card">
                    <div class="date-month">APR</div>
                    <div class="date-info">
                        <h4>Entrance Exam</h4>
                        <p>April 15-20, 2026</p>
                    </div>
                </div>
                <div class="date-card">
                    <div class="date-month">MAY</div>
                    <div class="date-info">
                        <h4>Results Published</h4>
                        <p>May 10, 2026</p>
                    </div>
                </div>
                <div class="date-card">
                    <div class="date-month">JUN</div>
                    <div class="date-info">
                        <h4>Academic Year Begins</h4>
                        <p>June 1, 2026</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="application-form-section">
            <h2 class="section-title">Apply Now</h2>
            <div class="application-form">
                <form action="#" method="post">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstName">First Name *</label>
                            <input type="text" id="firstName" name="firstName" required>
                        </div>
                        <div class="form-group">
                            <label for="lastName">Last Name *</label>
                            <input type="text" id="lastName" name="lastName" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="program">Program of Interest *</label>
                            <select id="program" name="program" required>
                                <option value="">Select a program</option>
                                <option value="diploma-nursing">Diploma in Nursing</option>
                                <option value="diploma-midwifery">Diploma in Midwifery</option>
                                <option value="certificate-nursing">Certificate in Nursing</option>
                                <option value="certificate-midwifery">Certificate in Midwifery</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="dateOfBirth">Date of Birth *</label>
                            <input type="date" id="dateOfBirth" name="dateOfBirth" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="address">Physical Address *</label>
                        <input type="text" id="address" name="address" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Additional Information</label>
                        <textarea id="message" name="message" rows="4" placeholder="Tell us why you want to join our healthcare programs..."></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="submit-btn">Submit Application</button>
                        <button type="reset" class="reset-btn">Clear Form</button>
                    </div>
                </form>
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

.section-title {
    font-size: 2rem;
    font-weight: 700;
    text-align: center;
    margin-bottom: 3rem;
    color: #0a1628;
    font-family: 'Playfair Display', serif;
}

.process-timeline {
    position: relative;
    margin-bottom: 4rem;
}

.timeline-item {
    display: flex;
    align-items: flex-start;
    margin-bottom: 3rem;
    position: relative;
}

.timeline-item:not(:last-child)::after {
    content: '';
    position: absolute;
    left: 25px;
    top: 60px;
    width: 2px;
    height: calc(100% + 1rem);
    background: #e2e8f0;
}

.timeline-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #FFD700, #fbbf24);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 2rem;
    flex-shrink: 0;
    color: #0a1628;
    font-size: 1.2rem;
}

.timeline-content h3 {
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    color: #0a1628;
}

.timeline-content p {
    color: #64748b;
    line-height: 1.6;
}

.dates-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    margin-bottom: 4rem;
}

.date-card {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    transition: transform 0.3s ease;
}

.date-card:hover {
    transform: translateY(-5px);
}

.date-month {
    background: linear-gradient(135deg, #0a1628, #2563eb);
    color: white;
    padding: 1rem;
    border-radius: 10px;
    font-weight: 700;
    font-size: 1.2rem;
    margin-right: 1.5rem;
    min-width: 80px;
    text-align: center;
}

.date-info h4 {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 0.25rem;
    color: #0a1628;
}

.date-info p {
    color: #64748b;
    font-size: 0.9rem;
}

.application-form {
    background: white;
    border-radius: 15px;
    padding: 3rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.form-group {
    margin-bottom: 2rem;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #0a1628;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #2563eb;
}

.form-group textarea {
    resize: vertical;
    min-height: 120px;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
}

.submit-btn {
    background: linear-gradient(135deg, #0a1628, #2563eb);
    color: white;
    padding: 1rem 2rem;
    border: none;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.submit-btn:hover {
    transform: scale(1.05);
}

.reset-btn {
    background: #f8fafc;
    color: #64748b;
    padding: 1rem 2rem;
    border: 2px solid #e2e8f0;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.reset-btn:hover {
    background: #e2e8f0;
}

@media (max-width: 768px) {
    .page-title {
        font-size: 2rem;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .dates-grid {
        grid-template-columns: 1fr;
    }
    
    .timeline-item {
        flex-direction: column;
        text-align: center;
    }
    
    .timeline-icon {
        margin-right: 0;
        margin-bottom: 1rem;
    }
    
    .timeline-item:not(:last-child)::after {
        display: none;
    }
    
    .application-form {
        padding: 2rem 1rem;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

</body>
</html>
