<?php 
include('shared/_header.php');
echo '<link rel="stylesheet" href="css/premium-theme.css" />';
?>

<body class="deep-blue-theme">
<?php include('shared/_navbar.php'); ?>

<!-- Page Header -->
<header class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">Academic Programs</h1>
        <p class="page-subtitle">Explore our comprehensive healthcare education programs</p>
        <div class="breadcrumb">Home / Academics / Programs</div>
    </div>
</header>

<!-- Main Content -->
<main class="main-content">
    <div class="container">
        <div class="programs-grid">
            <div class="program-card">
                <div class="program-icon">
                    <i class="fas fa-user-nurse"></i>
                </div>
                <h3 class="program-title">Diploma in Nursing</h3>
                <p class="program-description">Comprehensive nursing program focusing on patient care, medical knowledge, and practical skills.</p>
                <div class="program-details">
                    <span class="duration">3 Years</span>
                    <span class="level">Diploma</span>
                </div>
                <a href="#" class="apply-btn">Apply Now</a>
            </div>

            <div class="program-card">
                <div class="program-icon">
                    <i class="fas fa-baby"></i>
                </div>
                <h3 class="program-title">Diploma in Midwifery</h3>
                <p class="program-description">Specialized program in maternal and child health, focusing on pregnancy, childbirth, and newborn care.</p>
                <div class="program-details">
                    <span class="duration">2.5 Years</span>
                    <span class="level">Diploma</span>
                </div>
                <a href="#" class="apply-btn">Apply Now</a>
            </div>

            <div class="program-card">
                <div class="program-icon">
                    <i class="fas fa-stethoscope"></i>
                </div>
                <h3 class="program-title">Certificate in Nursing</h3>
                <p class="program-description">Foundation nursing program providing essential skills for entry-level nursing positions.</p>
                <div class="program-details">
                    <span class="duration">2 Years</span>
                    <span class="level">Certificate</span>
                </div>
                <a href="#" class="apply-btn">Apply Now</a>
            </div>

            <div class="program-card">
                <div class="program-icon">
                    <i class="fas fa-heartbeat"></i>
                </div>
                <h3 class="program-title">Certificate in Midwifery</h3>
                <p class="program-description">Focused program on maternal health and midwifery skills for aspiring midwives.</p>
                <div class="program-details">
                    <span class="duration">1.5 Years</span>
                    <span class="level">Certificate</span>
                </div>
                <a href="#" class="apply-btn">Apply Now</a>
            </div>
        </div>

        <section class="admission-section">
            <h2 class="section-title">Admission Requirements</h2>
            <div class="requirements-grid">
                <div class="requirement-card">
                    <h3>Academic Requirements</h3>
                    <ul>
                        <li>Uganda Certificate of Education (UCE) with at least 5 passes</li>
                        <li>Uganda Advanced Certificate of Education (UACE) with 2 principal passes</li>
                        <li>Science subjects (Biology, Chemistry, Physics) preferred</li>
                        <li>Minimum age: 17 years</li>
                    </ul>
                </div>
                <div class="requirement-card">
                    <h3>Additional Requirements</h3>
                    <ul>
                        <li>Medical fitness certificate</li>
                        <li>Character reference from school</li>
                        <li>Birth certificate or national ID</li>
                        <li>Passport size photographs (4)</li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="fees-section">
            <h2 class="section-title">Fee Structure</h2>
            <div class="fees-table">
                <table>
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Tuition Fees</th>
                            <th>Other Fees</th>
                            <th>Total per Year</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Diploma in Nursing</td>
                            <td>UGX 2,500,000</td>
                            <td>UGX 500,000</td>
                            <td>UGX 3,000,000</td>
                        </tr>
                        <tr>
                            <td>Diploma in Midwifery</td>
                            <td>UGX 2,200,000</td>
                            <td>UGX 450,000</td>
                            <td>UGX 2,650,000</td>
                        </tr>
                        <tr>
                            <td>Certificate in Nursing</td>
                            <td>UGX 1,800,000</td>
                            <td>UGX 400,000</td>
                            <td>UGX 2,200,000</td>
                        </tr>
                        <tr>
                            <td>Certificate in Midwifery</td>
                            <td>UGX 1,600,000</td>
                            <td>UGX 350,000</td>
                            <td>UGX 1,950,000</td>
                        </tr>
                    </tbody>
                </table>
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

.programs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-bottom: 4rem;
}

.program-card {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    text-align: center;
    transition: transform 0.3s ease;
}

.program-card:hover {
    transform: translateY(-5px);
}

.program-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #FFD700, #fbbf24);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    font-size: 2rem;
    color: #0a1628;
}

.program-title {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 1rem;
    color: #0a1628;
}

.program-description {
    color: #64748b;
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.program-details {
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.duration, .level {
    background: #f8fafc;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
}

.duration {
    color: #2563eb;
}

.level {
    color: #06b6d4;
}

.apply-btn {
    display: inline-block;
    background: linear-gradient(135deg, #0a1628, #2563eb);
    color: white;
    padding: 0.75rem 2rem;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    transition: transform 0.3s ease;
}

.apply-btn:hover {
    transform: scale(1.05);
}

.section-title {
    font-size: 2rem;
    font-weight: 700;
    text-align: center;
    margin-bottom: 2rem;
    color: #0a1628;
    font-family: 'Playfair Display', serif;
}

.requirements-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-bottom: 4rem;
}

.requirement-card {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
}

.requirement-card h3 {
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 1rem;
    color: #0a1628;
}

.requirement-card ul {
    list-style: none;
}

.requirement-card li {
    padding: 0.5rem 0;
    color: #64748b;
    position: relative;
    padding-left: 1.5rem;
}

.requirement-card li::before {
    content: "✓";
    position: absolute;
    left: 0;
    color: #22c55e;
    font-weight: bold;
}

.fees-table {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    overflow-x: auto;
}

.fees-table table {
    width: 100%;
    border-collapse: collapse;
}

.fees-table th,
.fees-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

.fees-table th {
    background: #f8fafc;
    font-weight: 700;
    color: #0a1628;
}

.fees-table td {
    color: #64748b;
}

@media (max-width: 768px) {
    .page-title {
        font-size: 2rem;
    }
    
    .programs-grid {
        grid-template-columns: 1fr;
    }
    
    .requirements-grid {
        grid-template-columns: 1fr;
    }
    
    .fees-table {
        padding: 1rem;
    }
    
    .fees-table th,
    .fees-table td {
        padding: 0.5rem;
        font-size: 0.9rem;
    }
}
</style>

</body>
</html>
