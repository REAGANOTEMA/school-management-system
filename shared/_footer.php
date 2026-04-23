<footer class="premium-footer stripe-diagonal">
    <div class="container">
        <div class="footer-content">
            <!-- School Information Section -->
            <div class="footer-section school-info">
                <div class="footer-logo-container">
                    <img src="images/school-logo.png" alt="Iganga School of Nursing and Midwifery" class="footer-logo gold-glow">
                    <h3 class="footer-school-name gold-glow">Iganga School of Nursing and Midwifery</h3>
                </div>
                <div class="school-details">
                    <p class="footer-description">
                        Excellence in Nursing and Midwifery Education since 2005. 
                        Committed to producing competent healthcare professionals.
                    </p>
                    <div class="location-info">
                        <i class="fas fa-map-marker-alt gold-glow"></i>
                        <span>Q9P3+75H, Iganga Municipality, Eastern Uganda</span>
                    </div>
                    <div class="time-info">
                        <i class="fas fa-clock gold-glow"></i>
                        <span>
                            <?php
                            date_default_timezone_set('Africa/Kampala');
                            $current_time = date('l, F j, Y H:i:s');
                            echo $current_time . " (EAT)";
                            ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Quick Links Section -->
            <div class="footer-section quick-links">
                <h4 class="footer-title gold-glow">Quick Links</h4>
                <ul class="footer-links-list">
                    <li><a href="index.php" class="footer-link"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="about-us.php" class="footer-link"><i class="fas fa-info-circle"></i> About Us</a></li>
                    <li><a href="student_panel/index.php" class="footer-link"><i class="fas fa-graduation-cap"></i> Student Portal</a></li>
                    <li><a href="admissions.php" class="footer-link"><i class="fas fa-user-plus"></i> Admissions</a></li>
                    <li><a href="programs.php" class="footer-link"><i class="fas fa-book"></i> Programs</a></li>
                    <li><a href="contact.php" class="footer-link"><i class="fas fa-envelope"></i> Contact</a></li>
                </ul>
            </div>

            <!-- Contact Information Section -->
            <div class="footer-section contact-info">
                <h4 class="footer-title gold-glow">Contact Information</h4>
                <div class="contact-details">
                    <div class="contact-item">
                        <i class="fas fa-phone gold-glow"></i>
                        <div class="contact-text">
                            <span>+256 772 514 889</span>
                            <span>+256 730 314 979</span>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fab fa-whatsapp gold-glow"></i>
                        <div class="contact-text">
                            <span>WhatsApp: +256 772 514 889</span>
                            <span>WhatsApp: +256 730 314 979</span>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-envelope gold-glow"></i>
                        <div class="contact-text">
                            <span>info@iganganursing.edu.ug</span>
                            <span>admissions@iganganursing.edu.ug</span>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-globe gold-glow"></i>
                        <div class="contact-text">
                            <span>www.iganganursing.edu.ug</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Social Media Section -->
            <div class="footer-section social-media">
                <h4 class="footer-title gold-glow">Follow Us</h4>
                <div class="social-icons-container">
                    <a href="#" class="social-icon facebook" title="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="social-icon twitter" title="Twitter">
                        <i class="fab fa-x-twitter"></i>
                    </a>
                    <a href="#" class="social-icon instagram" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" class="social-icon linkedin" title="LinkedIn">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                    <a href="#" class="social-icon youtube" title="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
                <div class="newsletter">
                    <p class="newsletter-text">Subscribe to our newsletter for updates</p>
                    <div class="newsletter-form">
                        <input type="email" placeholder="Enter your email" class="newsletter-input">
                        <button type="submit" class="newsletter-btn">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Designer Credits Section -->
        <div class="footer-credits stripe-horizontal">
            <div class="credits-content">
                <div class="designer-info">
                    <div class="designer-badge">
                        <i class="fas fa-code gold-glow"></i>
                        <span class="designer-text">
                            <strong>Designed & Managed by:</strong> Mr. Reagan Otema
                        </span>
                    </div>
                    <div class="designer-contact">
                        <div class="contact-row">
                            <i class="fab fa-whatsapp gold-glow"></i>
                            <span>WhatsApp: +256 772 514 889 | +256 730 314 979</span>
                        </div>
                        <div class="contact-row">
                            <i class="fas fa-envelope gold-glow"></i>
                            <span>Email: rotema@byupathway.edu</span>
                        </div>
                    </div>
                </div>
                
                <div class="copyright-info">
                    <p class="copyright-text">
                        &copy; <?php echo date('Y'); ?> Iganga School of Nursing and Midwifery. 
                        All rights reserved.
                    </p>
                    <div class="bottom-links">
                        <a href="privacy-policy.php">Privacy Policy</a>
                        <span class="separator">|</span>
                        <a href="terms-of-service.php">Terms of Service</a>
                        <span class="separator">|</span>
                        <a href="sitemap.php">Sitemap</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Stripe -->
        <div class="footer-bottom-stripe">
            <div class="stripe-pattern"></div>
        </div>
    </div>
</footer>

<style>
/* Premium Footer Styles */
.premium-footer {
    background: linear-gradient(135deg, var(--chocolate-dark) 0%, var(--chocolate) 50%, var(--chocolate-light) 100%);
    color: var(--creamy-yellow);
    padding: 60px 0 0 0;
    position: relative;
    overflow: hidden;
}

.premium-footer::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: var(--gradient-stripe);
    animation: stripe-slide 3s linear infinite;
}

.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 40px;
    margin-bottom: 40px;
}

.footer-section {
    position: relative;
}

.footer-title {
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 20px;
    text-transform: uppercase;
    letter-spacing: 1px;
    position: relative;
}

.footer-title::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 50px;
    height: 3px;
    background: var(--gradient-stripe);
    border-radius: 2px;
}

/* School Info Section */
.footer-logo-container {
    text-align: center;
    margin-bottom: 25px;
}

.footer-logo {
    width: 100px;
    height: 100px;
    margin-bottom: 15px;
    border: 3px solid var(--gold-accent);
    border-radius: 50%;
    padding: 8px;
    background: var(--creamy-yellow);
    transition: all 0.3s ease;
}

.footer-logo:hover {
    transform: scale(1.05) rotate(5deg);
    box-shadow: 0 10px 25px var(--shadow-dark);
}

.footer-school-name {
    font-size: 1.4rem;
    font-weight: 800;
    margin-bottom: 10px;
}

.footer-description {
    line-height: 1.6;
    margin-bottom: 20px;
    opacity: 0.9;
}

.location-info, .time-info {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
}

.location-info i, .time-info i {
    font-size: 1.1rem;
    width: 20px;
}

/* Quick Links Section */
.footer-links-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-links-list li {
    margin-bottom: 12px;
}

.footer-link {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--creamy-yellow);
    text-decoration: none;
    transition: all 0.3s ease;
    font-weight: 500;
}

.footer-link:hover {
    color: var(--gold-accent);
    transform: translateX(5px);
}

.footer-link i {
    width: 20px;
    text-align: center;
}

/* Contact Info Section */
.contact-details {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.contact-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
}

.contact-item i {
    font-size: 1.2rem;
    margin-top: 2px;
}

.contact-text {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.contact-text span {
    font-size: 0.95rem;
    opacity: 0.9;
}

/* Social Media Section */
.social-icons-container {
    display: flex;
    gap: 15px;
    margin-bottom: 30px;
}

.social-icon {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--creamy-yellow);
    color: var(--chocolate-dark);
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 1.2rem;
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

.newsletter {
    margin-top: 20px;
}

.newsletter-text {
    font-size: 0.95rem;
    margin-bottom: 15px;
    opacity: 0.9;
}

.newsletter-form {
    display: flex;
    gap: 10px;
}

.newsletter-input {
    flex: 1;
    padding: 12px 15px;
    border: 2px solid var(--gold-accent);
    border-radius: 25px;
    background: rgba(255, 248, 220, 0.1);
    color: var(--creamy-yellow);
    font-size: 0.9rem;
}

.newsletter-input::placeholder {
    color: rgba(255, 248, 220, 0.6);
}

.newsletter-input:focus {
    outline: none;
    border-color: var(--gold-accent);
    background: rgba(255, 248, 220, 0.2);
}

.newsletter-btn {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    border: 2px solid var(--gold-accent);
    background: var(--gradient-primary);
    color: var(--creamy-yellow);
    cursor: pointer;
    transition: all 0.3s ease;
}

.newsletter-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 5px 15px var(--shadow-dark);
}

/* Footer Credits Section */
.footer-credits {
    background: var(--gradient-primary);
    padding: 30px 0;
    margin-top: 40px;
    position: relative;
}

.footer-credits::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--gradient-stripe);
}

.credits-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 30px;
}

.designer-info {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.designer-badge {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 20px;
    background: rgba(255, 248, 220, 0.1);
    border: 2px solid var(--gold-accent);
    border-radius: 10px;
    backdrop-filter: blur(5px);
}

.designer-badge i {
    font-size: 1.5rem;
}

.designer-text {
    font-size: 1.1rem;
    font-weight: 600;
}

.designer-contact {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.contact-row {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.95rem;
    opacity: 0.9;
}

.copyright-info {
    text-align: right;
}

.copyright-text {
    font-size: 0.95rem;
    margin-bottom: 10px;
    opacity: 0.9;
}

.bottom-links {
    display: flex;
    gap: 15px;
    align-items: center;
    font-size: 0.9rem;
}

.bottom-links a {
    color: var(--creamy-yellow);
    text-decoration: none;
    opacity: 0.8;
    transition: all 0.3s ease;
}

.bottom-links a:hover {
    opacity: 1;
    color: var(--gold-accent);
}

.separator {
    opacity: 0.6;
}

/* Bottom Stripe */
.footer-bottom-stripe {
    height: 8px;
    background: var(--gradient-stripe);
    position: relative;
    overflow: hidden;
}

.stripe-pattern {
    width: 100%;
    height: 100%;
    background: repeating-linear-gradient(
        45deg,
        var(--dark-red),
        var(--dark-red) 10px,
        var(--chocolate) 10px,
        var(--chocolate) 20px,
        var(--gold-accent) 20px,
        var(--gold-accent) 30px
    );
    animation: stripe-move 10s linear infinite;
}

/* Responsive Design */
@media (max-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .credits-content {
        flex-direction: column;
        text-align: center;
        gap: 20px;
    }
    
    .designer-badge {
        flex-direction: column;
        text-align: center;
    }
    
    .copyright-info {
        text-align: center;
    }
    
    .bottom-links {
        justify-content: center;
        flex-wrap: wrap;
    }
}

@media (max-width: 480px) {
    .premium-footer {
        padding: 40px 0 0 0;
    }
    
    .social-icons-container {
        justify-content: center;
    }
    
    .newsletter-form {
        flex-direction: column;
    }
    
    .newsletter-btn {
        width: 100%;
        border-radius: 25px;
    }
}

/* Animations */
@keyframes stripe-slide {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

@keyframes stripe-move {
    0% { transform: translateX(0); }
    100% { transform: translateX(30px); }
}
</style>

<script src="https://kit.fontawesome.com/a81368914c.js"></script>
<script src="js/bootstrap.bundle.js"></script>
<script src="./shared/app.js"></script>
</body>

</html>
