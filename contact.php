<?php include('shared/_header.php'); ?>

<div class="container">
    <div class="contact-hero-section stripe-diagonal">
        <div class="contact-hero-content">
            <h1 class="page-title gold-glow">Contact Us</h1>
            <p class="page-subtitle">Get in touch with Iganga School of Nursing and Midwifery</p>
            <div class="contact-hero-stats">
                <div class="stat-item">
                    <i class="fas fa-map-marker-alt gold-glow"></i>
                    <span>Eastern Uganda</span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-phone gold-glow"></i>
                    <span>+256 772 514 889</span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-envelope gold-glow"></i>
                    <span>info@iganganursing.edu.ug</span>
                </div>
            </div>
        </div>
    </div>

    <div class="contact-content">
        <div class="contact-grid">
            <!-- Contact Information -->
            <div class="contact-info-section">
                <h2 class="section-title gold-glow">Get in Touch</h2>
                <div class="contact-info-cards">
                    <div class="contact-card stripe-horizontal">
                        <div class="contact-icon gold-glow">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="contact-details">
                            <h3>Location</h3>
                            <p>Q9P3+75H, Iganga Municipality<br>Eastern Uganda</p>
                            <a href="#map-section" class="view-map-btn">
                                <i class="fas fa-map"></i> View on Map
                            </a>
                        </div>
                    </div>

                    <div class="contact-card stripe-vertical">
                        <div class="contact-icon red-glow">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="contact-details">
                            <h3>Phone Numbers</h3>
                            <p>+256 772 514 889<br>+256 730 314 979</p>
                            <div class="contact-actions">
                                <a href="tel:+256772514889" class="contact-btn">
                                    <i class="fas fa-phone"></i> Call Now
                                </a>
                                <a href="https://wa.me/256772514889" class="contact-btn whatsapp">
                                    <i class="fab fa-whatsapp"></i> WhatsApp
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="contact-card stripe-diagonal">
                        <div class="contact-icon gold-glow">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="contact-details">
                            <h3>Email Addresses</h3>
                            <p>info@iganganursing.edu.ug<br>admissions@iganganursing.edu.ug</p>
                            <div class="contact-actions">
                                <a href="mailto:info@iganganursing.edu.ug" class="contact-btn">
                                    <i class="fas fa-envelope"></i> Send Email
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="contact-card stripe-pattern">
                        <div class="contact-icon red-glow">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="contact-details">
                            <h3>Office Hours</h3>
                            <p>Monday - Friday: 8:00 AM - 5:00 PM<br>Saturday: 9:00 AM - 1:00 PM<br>Sunday: Closed</p>
                        </div>
                    </div>
                </div>

                <!-- Social Media -->
                <div class="social-media-section">
                    <h3 class="section-title gold-glow">Follow Us</h3>
                    <div class="social-icons">
                        <a href="#" class="social-icon facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-icon twitter">
                            <i class="fab fa-x-twitter"></i>
                        </a>
                        <a href="#" class="social-icon instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="social-icon linkedin">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="#" class="social-icon youtube">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="contact-form-section">
                <h2 class="section-title gold-glow">Send us a Message</h2>
                <form class="contact-form stripe-vertical" method="POST" action="send-contact.php">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-user"></i>
                            Full Name
                        </label>
                        <input type="text" name="name" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-envelope"></i>
                            Email Address
                        </label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-phone"></i>
                            Phone Number
                        </label>
                        <input type="tel" name="phone" class="form-control">
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-tag"></i>
                            Subject
                        </label>
                        <select name="subject" class="form-control" required>
                            <option value="">Select Subject</option>
                            <option value="admissions">Admissions Inquiry</option>
                            <option value="academic">Academic Information</option>
                            <option value="fees">Fees and Payments</option>
                            <option value="general">General Inquiry</option>
                            <option value="complaint">Complaint</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-message"></i>
                            Message
                        </label>
                        <textarea name="message" class="form-control" rows="5" required></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i>
                            Send Message
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Clear Form
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Map Section -->
        <div id="map-section" class="map-section">
            <h2 class="section-title gold-glow">Find Us on the Map</h2>
            <div class="map-container stripe-horizontal">
                <div class="map-iframe-wrapper">
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3989.3456789012!2d33.4516861!3d0.5918431!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x177ef324132c5553:0x86feaa6ce21fc3a1!2sIganga+School+of+Nursing+%26+Midwifery!5e0!3m2!1sen!2sug!4v1234567890!5m2!1sen!2sug!6m1!1e1!18s%2Fg%2F11b5ys19t0"
                        width="100%" 
                        height="450" 
                        style="border:0;" 
                        allowfullscreen="" 
                        loading="lazy" 
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
                <div class="map-info">
                    <div class="map-details-card">
                        <h3 class="gold-glow">Location Details</h3>
                        <div class="location-details">
                            <div class="detail-item">
                                <i class="fas fa-map-marker-alt gold-glow"></i>
                                <div>
                                    <strong>Address:</strong><br>
                                    Q9P3+75H, Iganga Municipality<br>
                                    Eastern Uganda
                                </div>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-compass gold-glow"></i>
                                <div>
                                    <strong>Coordinates:</strong><br>
                                    0.5918431°S, 33.4516861°E
                                </div>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-directions gold-glow"></i>
                                <div>
                                    <strong>Directions:</strong><br>
                                    Located in Iganga town center,<br>
                                    5 minutes from the main highway
                                </div>
                            </div>
                        </div>
                        <div class="map-actions">
                            <a href="https://www.google.com/maps/place/Iganga+School+of+Nursing+%26+Midwifery/@0.5918431,33.4516861,17z/data=!3m1!4b1!4m6!3m5!1s0x177ef324132c5553:0x86feaa6ce21fc3a1!8m2!3d0.5918377!4d33.454261!16s%2Fg%2F11b5ys19t0?entry=ttu&g_ep=EgoyMDI2MDQyMC4wIKXMDSoASAFQAw%3D%3D" 
                               target="_blank" 
                               class="btn btn-primary">
                                <i class="fas fa-map"></i>
                                Open in Google Maps
                            </a>
                            <a href="https://www.google.com/maps/dir/?api=1&destination=Iganga+School+of+Nursing+%26+Midwifery" 
                               target="_blank" 
                               class="btn btn-secondary">
                                <i class="fas fa-directions"></i>
                                Get Directions
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Information -->
        <div class="additional-info-section">
            <div class="info-grid">
                <div class="info-card stripe-diagonal">
                    <div class="info-icon gold-glow">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>Admissions Office</h3>
                    <p>Visit our admissions office for information about programs, requirements, and application procedures.</p>
                    <a href="admissions.php" class="info-link">
                        <i class="fas fa-arrow-right"></i>
                        Learn More
                    </a>
                </div>

                <div class="info-card stripe-vertical">
                    <div class="info-icon red-glow">
                        <i class="fas fa-book"></i>
                    </div>
                    <h3>Academic Support</h3>
                    <p>Our academic staff is available to provide guidance and support for all students.</p>
                    <a href="programs.php" class="info-link">
                        <i class="fas fa-arrow-right"></i>
                        View Programs
                    </a>
                </div>

                <div class="info-card stripe-horizontal">
                    <div class="info-icon gold-glow">
                        <i class="fas fa-hospital"></i>
                    </div>
                    <h3>Clinical Training</h3>
                    <p>Our clinical facilities provide hands-on training for nursing and midwifery students.</p>
                    <a href="facilities.php" class="info-link">
                        <i class="fas fa-arrow-right"></i>
                        Tour Facilities
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Contact Page Styles */
.contact-hero-section {
    background: var(--gradient-primary);
    padding: 80px 0;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.contact-hero-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: var(--gradient-stripe);
    animation: stripe-slide 3s linear infinite;
}

.contact-hero-content {
    position: relative;
    z-index: 1;
}

.contact-hero-stats {
    display: flex;
    justify-content: center;
    gap: 40px;
    margin-top: 30px;
    flex-wrap: wrap;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--creamy-yellow);
    font-weight: 500;
}

.stat-item i {
    font-size: 1.2rem;
}

.contact-content {
    padding: 60px 0;
}

.contact-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    margin-bottom: 80px;
}

.contact-info-cards {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-bottom: 40px;
}

.contact-card {
    background: var(--creamy-yellow);
    border: 3px solid var(--chocolate);
    border-radius: 15px;
    padding: 25px;
    display: flex;
    align-items: flex-start;
    gap: 20px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.contact-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: var(--gradient-stripe);
}

.contact-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px var(--shadow-dark);
}

.contact-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    background: var(--gradient-primary);
    color: var(--creamy-yellow);
    flex-shrink: 0;
}

.contact-details h3 {
    color: var(--dark-red);
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 10px;
}

.contact-details p {
    color: var(--chocolate-dark);
    line-height: 1.6;
    margin-bottom: 15px;
}

.contact-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.contact-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 15px;
    background: var(--gradient-primary);
    color: var(--creamy-yellow);
    text-decoration: none;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.3s ease;
}

.contact-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px var(--shadow-dark);
}

.contact-btn.whatsapp {
    background: #25d366;
}

.social-media-section {
    text-align: center;
}

.social-icons {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 20px;
}

.social-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--creamy-yellow);
    color: var(--chocolate-dark);
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 1.3rem;
}

.social-icon:hover {
    transform: translateY(-5px) scale(1.1);
    box-shadow: 0 10px 25px var(--shadow-dark);
}

.social-icon.facebook:hover { background: #1877f2; color: white; }
.social-icon.twitter:hover { background: #1da1f2; color: white; }
.social-icon.instagram:hover { background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); color: white; }
.social-icon.linkedin:hover { background: #0077b5; color: white; }
.social-icon.youtube:hover { background: #ff0000; color: white; }

/* Contact Form */
.contact-form {
    background: var(--creamy-yellow);
    border: 3px solid var(--chocolate);
    border-radius: 20px;
    padding: 40px;
    position: relative;
    overflow: hidden;
}

.contact-form::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: var(--gradient-stripe);
}

.form-group {
    margin-bottom: 25px;
}

.form-label {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--chocolate-dark);
    font-weight: 600;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-label i {
    font-size: 1rem;
}

.form-control {
    width: 100%;
    padding: 15px 20px;
    border: 2px solid var(--chocolate);
    border-radius: 10px;
    background: rgba(255, 248, 220, 0.5);
    color: var(--chocolate-dark);
    font-size: 1rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.form-control:focus {
    outline: none;
    border-color: var(--dark-red);
    background: rgba(255, 248, 220, 0.8);
    box-shadow: 0 0 0 3px rgba(139, 0, 0, 0.1);
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

/* Map Section */
.map-section {
    margin-bottom: 80px;
}

.map-container {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    background: var(--creamy-yellow);
    border: 3px solid var(--chocolate);
    border-radius: 20px;
    overflow: hidden;
    position: relative;
}

.map-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: var(--gradient-stripe);
}

.map-iframe-wrapper {
    position: relative;
    height: 450px;
}

.map-iframe-wrapper iframe {
    width: 100%;
    height: 100%;
    border: none;
}

.map-info {
    padding: 30px;
    display: flex;
    align-items: center;
}

.map-details-card {
    width: 100%;
}

.map-details-card h3 {
    color: var(--dark-red);
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 20px;
}

.location-details {
    margin-bottom: 25px;
}

.detail-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 20px;
}

.detail-item i {
    font-size: 1.2rem;
    margin-top: 2px;
}

.detail-item strong {
    color: var(--chocolate-dark);
    display: block;
    margin-bottom: 5px;
}

.detail-item div {
    color: var(--chocolate-dark);
    line-height: 1.5;
}

.map-actions {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

/* Additional Information */
.additional-info-section {
    margin-bottom: 60px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
}

.info-card {
    background: var(--creamy-yellow);
    border: 3px solid var(--chocolate);
    border-radius: 15px;
    padding: 30px;
    text-align: center;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.info-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: var(--gradient-stripe);
}

.info-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px var(--shadow-dark);
}

.info-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    background: var(--gradient-primary);
    color: var(--creamy-yellow);
    margin: 0 auto 20px;
}

.info-card h3 {
    color: var(--dark-red);
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 15px;
}

.info-card p {
    color: var(--chocolate-dark);
    line-height: 1.6;
    margin-bottom: 20px;
}

.info-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--dark-red);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.info-link:hover {
    color: var(--gold-accent);
    transform: translateX(5px);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .contact-grid {
        grid-template-columns: 1fr;
        gap: 40px;
    }
    
    .contact-info-cards {
        grid-template-columns: 1fr;
    }
    
    .map-container {
        grid-template-columns: 1fr;
    }
    
    .map-info {
        padding: 30px;
    }
    
    .map-iframe-wrapper {
        height: 350px;
    }
}

@media (max-width: 768px) {
    .contact-hero-stats {
        flex-direction: column;
        gap: 20px;
    }
    
    .contact-content {
        padding: 40px 0;
    }
    
    .contact-actions {
        flex-direction: column;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .map-iframe-wrapper {
        height: 300px;
    }
}

@media (max-width: 480px) {
    .contact-hero-section {
        padding: 60px 0;
    }
    
    .contact-form {
        padding: 25px;
    }
    
    .map-info {
        padding: 20px;
    }
    
    .info-card {
        padding: 20px;
    }
    
    .info-icon {
        width: 60px;
        height: 60px;
        font-size: 1.5rem;
    }
}
</style>

<?php include('shared/_footer.php'); ?>
