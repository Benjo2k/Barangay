<?php
// Public Barangay Website - About Us Page
$page_title = "About Us - Barangay Maestrang Kikay";

// Use centralized officials data and image handling
// This ensures consistency between homepage and about page
require_once 'includes/officials_data.php';

include 'includes/header.php';
?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>About Barangay Maestrang Kikay</h1>
            <p>Learn more about our community, leadership, and commitment to progress</p>
        </div>
    </section>

    <!-- Barangay Overview -->
    <section class="barangay-overview">
        <div class="container">
            <div class="overview-content">
                <div class="overview-text">
                    <h2>Our Community</h2>
                    <p>Barangay Maestrang Kikay is a vibrant and progressive community located in Talavera, Nueva Ecija. Known as "the most exciting district of Talavera," we are committed to fostering growth, unity, and prosperity for all our residents.</p>
                    <p>Our barangay is home to diverse families and businesses, all working together towards a common goal of community development and sustainable progress. We pride ourselves on our strong sense of community, innovative approach to governance, and dedication to serving our residents with transparency and efficiency.</p>
                    
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-number">2,500+</div>
                            <div class="stat-label">Residents</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">650+</div>
                            <div class="stat-label">Households</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">15</div>
                            <div class="stat-label">Puroks</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">50+</div>
                            <div class="stat-label">Local Businesses</div>
                        </div>
                    </div>
                </div>
                <div class="overview-image">
                    <img src="../uploads/background.jpg" alt="Barangay Maestrang Kikay">
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Vision -->
    <section class="mission-vision">
        <div class="container">
            <div class="mv-grid">
                <div class="mv-card">
                    <div class="mv-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3>Our Vision</h3>
                    <p>To be a model barangay that exemplifies excellence in governance, community development, and quality of life, where every resident thrives in a safe, progressive, and sustainable environment.</p>
                </div>
                <div class="mv-card">
                    <div class="mv-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h3>Our Mission</h3>
                    <p>To provide efficient, transparent, and responsive governance while promoting community participation, sustainable development, and the welfare of all residents through innovative programs and services.</p>
                </div>
                <div class="mv-card">
                    <div class="mv-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3>Our Values</h3>
                    <ul>
                        <li>Transparency and Accountability</li>
                        <li>Community Unity and Cooperation</li>
                        <li>Innovation and Progress</li>
                        <li>Service Excellence</li>
                        <li>Environmental Sustainability</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Location Map -->
    <section class="map-section">
        <div class="container">
            <h2>Visit Barangay Hall</h2>
            <p>Find Barangay Maestrang Kikay in Talavera, Nueva Ecija and explore nearby landmarks.</p>
            <div class="map-wrapper">
                <iframe
                    title="Barangay Maestrang Kikay Map"
                    src="https://www.google.com/maps?q=Barangay+Maestrang+Kikay,+Talavera,+Nueva+Ecija&output=embed"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
            <p class="map-note">Tap or drag the map to check directions before visiting the barangay hall.</p>
        </div>
    </section>

    <!-- Barangay Officials -->
    <section class="officials-section">
        <div class="container">
            <h2>Barangay Officials</h2>
            <p class="section-subtitle">Meet our dedicated leaders working for the community</p>
            
            <div class="officials-grid">
                <!-- Barangay Captain -->
                <?php if (!empty($organizedOfficials['captain'])): ?>
                    <?php foreach ($organizedOfficials['captain'] as $captain): ?>
                        <div class="official-card captain-card">
                            <div class="official-image">
                                <img src="<?php echo htmlspecialchars(getOfficialImage($captain)); ?>" 
                                     alt="<?php echo htmlspecialchars($captain['fullname']); ?>"
                                     onerror="this.src='../uploads/default-avatar.svg'">
                            </div>
                            <div class="official-info">
                                <h3><?php echo htmlspecialchars(strtoupper($captain['fullname'])); ?></h3>
                                <p class="position"><?php echo htmlspecialchars($captain['position']); ?></p>
                                <?php if (!empty($captain['position_description'])): ?>
                                    <p class="description"><?php echo htmlspecialchars($captain['position_description']); ?></p>
                                <?php else: ?>
                                    <p class="description">Leading our barangay with dedication, transparency, and a vision for progress. Committed to serving every resident and building a stronger community together.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Default Captain Template -->
                    <div class="official-card captain-card">
                        <div class="official-image">
                            <img src="../uploads/default-avatar.svg" alt="Barangay Captain">
                        </div>
                        <div class="official-info">
                            <h3>BARANGAY CAPTAIN</h3>
                            <p class="position">Punong Barangay</p>
                            <p class="description">Leading our barangay with dedication, transparency, and a vision for progress. Committed to serving every resident and building a stronger community together.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Barangay Kagawads -->
                <?php 
                $kagawadCount = count($organizedOfficials['kagawad']);
                $gridClass = 'kagawads-grid';
                
                // Apply specific layout classes based on number of kagawads
                if ($kagawadCount == 7) {
                    $gridClass = 'kagawads-4-3-layout'; // Use dedicated 4-3 layout class for 7 kagawads
                } elseif ($kagawadCount % 2 == 1 && $kagawadCount > 3) {
                    $gridClass .= ' centered-layout';
                }
                ?>
                <div class="<?php echo $gridClass; ?>" <?php if ($kagawadCount == 7 || empty($organizedOfficials['kagawad'])): ?>style="display: flex !important; flex-direction: column; gap: 0.8rem; max-width: 1000px; margin: 0 auto;"<?php endif; ?>>
                    <?php if (!empty($organizedOfficials['kagawad'])): ?>
                        <?php if ($kagawadCount == 7 && strpos($gridClass, '4-3-layout') !== false): ?>
                            <!-- Top row - 4 kagawads -->
                            <div class="kagawads-row top-row" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.8rem;">
                                <?php for ($i = 0; $i < 4; $i++): ?>
                                    <?php if (isset($organizedOfficials['kagawad'][$i])): ?>
                                        <?php $kagawad = $organizedOfficials['kagawad'][$i]; ?>
                                        <div class="official-card">
                                            <div class="official-image">
                                                <img src="<?php echo htmlspecialchars(getOfficialImage($kagawad)); ?>" 
                                                     alt="<?php echo htmlspecialchars($kagawad['fullname']); ?>"
                                                     onerror="this.src='../uploads/default-avatar.svg'">
                                            </div>
                                            <div class="official-info">
                                                <h4><?php echo htmlspecialchars($kagawad['fullname']); ?></h4>
                                                <p class="position"><?php echo htmlspecialchars($kagawad['position']); ?></p>
                                                <?php if (!empty($kagawad['chairmanship'])): ?>
                                                    <p class="committee"><?php echo htmlspecialchars($kagawad['chairmanship']); ?></p>
                                                <?php else: ?>
                                                    <p class="committee">Committee Position</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <!-- Bottom row - 3 kagawads centered -->
                            <div class="kagawads-row bottom-row" style="display: grid; grid-template-columns: 1fr repeat(3, 1fr) 1fr; gap: 0.8rem; grid-template-areas: '. card1 card2 card3 .';">
                                <?php for ($i = 4; $i < 7; $i++): ?>
                                    <?php if (isset($organizedOfficials['kagawad'][$i])): ?>
                                        <?php $kagawad = $organizedOfficials['kagawad'][$i]; ?>
                                        <?php $cardArea = 'card' . ($i - 3); // card1, card2, card3 ?>
                                        <div class="official-card" style="grid-area: <?php echo $cardArea; ?>">
                                            <div class="official-image">
                                                <img src="<?php echo htmlspecialchars(getOfficialImage($kagawad)); ?>" 
                                                     alt="<?php echo htmlspecialchars($kagawad['fullname']); ?>"
                                                     onerror="this.src='../uploads/default-avatar.svg'">
                                            </div>
                                            <div class="official-info">
                                                <h4><?php echo htmlspecialchars($kagawad['fullname']); ?></h4>
                                                <p class="position"><?php echo htmlspecialchars($kagawad['position']); ?></p>
                                                <?php if (!empty($kagawad['chairmanship'])): ?>
                                                    <p class="committee"><?php echo htmlspecialchars($kagawad['chairmanship']); ?></p>
                                                <?php else: ?>
                                                    <p class="committee">Committee Position</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        <?php else: ?>
                            <!-- Regular layout for other numbers -->
                            <?php foreach ($organizedOfficials['kagawad'] as $kagawad): ?>
                                <div class="official-card">
                                    <div class="official-image">
                                        <img src="<?php echo htmlspecialchars(getOfficialImage($kagawad)); ?>" 
                                             alt="<?php echo htmlspecialchars($kagawad['fullname']); ?>"
                                             onerror="this.src='../uploads/default-avatar.svg'">
                                    </div>
                                    <div class="official-info">
                                        <h4><?php echo htmlspecialchars($kagawad['fullname']); ?></h4>
                                        <p class="position"><?php echo htmlspecialchars($kagawad['position']); ?></p>
                                        <?php if (!empty($kagawad['chairmanship'])): ?>
                                            <p class="committee"><?php echo htmlspecialchars($kagawad['chairmanship']); ?></p>
                                        <?php else: ?>
                                            <p class="committee">Committee Position</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Default Kagawad Templates with 4-3 layout -->
                        <div class="kagawads-row top-row" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.8rem;">
                            <?php for ($i = 1; $i <= 4; $i++): ?>
                                <div class="official-card">
                                    <div class="official-image">
                                        <img src="../uploads/default-avatar.svg" alt="Kagawad">
                                    </div>
                                    <div class="official-info">
                                        <h4>BARANGAY KAGAWAD</h4>
                                        <p class="position">Barangay Kagawad</p>
                                        <p class="committee">Committee Position</p>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <!-- Bottom row - 3 kagawads centered -->
                        <div class="kagawads-row bottom-row" style="display: grid; grid-template-columns: 1fr repeat(3, 1fr) 1fr; gap: 0.8rem; grid-template-areas: '. card1 card2 card3 .';">
                            <?php for ($i = 5; $i <= 7; $i++): ?>
                                <div class="official-card" style="grid-area: card<?php echo $i - 4; ?>">
                                    <div class="official-image">
                                        <img src="../uploads/default-avatar.svg" alt="Barangay Kagawad">
                                    </div>
                                    <div class="official-info">
                                        <h4>Barangay Kagawad</h4>
                                        <p class="position">Barangay Kagawad</p>
                                        <p class="committee">Committee Position</p>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- SK Chairman and Secretary/Treasurer -->
                <div class="other-officials">
                    <!-- SK Chairman -->
                    <?php if (!empty($organizedOfficials['sk_chairman'])): ?>
                        <?php foreach ($organizedOfficials['sk_chairman'] as $sk): ?>
                            <div class="official-card">
                                <div class="official-image">
                                    <img src="<?php echo htmlspecialchars(getOfficialImage($sk)); ?>" 
                                         alt="<?php echo htmlspecialchars($sk['fullname']); ?>"
                                         onerror="this.src='../uploads/default-avatar.svg'">
                                </div>
                                <div class="official-info">
                                    <h4><?php echo htmlspecialchars($sk['fullname']); ?></h4>
                                    <p class="position"><?php echo htmlspecialchars($sk['position']); ?></p>
                                    <?php if (!empty($sk['chairmanship'])): ?>
                                        <p class="committee"><?php echo htmlspecialchars($sk['chairmanship']); ?></p>
                                    <?php else: ?>
                                        <p class="committee">Youth Development</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="official-card">
                            <div class="official-image">
                                <img src="../uploads/default-avatar.svg" alt="SK Chairman">
                            </div>
                            <div class="official-info">
                                <h4>SK CHAIRMAN</h4>
                                <p class="position">SK Chairman</p>
                                <p class="committee">Youth Development</p>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Secretary -->
                    <?php if (!empty($organizedOfficials['secretary'])): ?>
                        <?php foreach ($organizedOfficials['secretary'] as $secretary): ?>
                            <div class="official-card">
                                <div class="official-image">
                                    <img src="<?php echo htmlspecialchars(getOfficialImage($secretary)); ?>" 
                                         alt="<?php echo htmlspecialchars($secretary['fullname']); ?>"
                                         onerror="this.src='../uploads/default-avatar.svg'">
                                </div>
                                <div class="official-info">
                                    <h4><?php echo htmlspecialchars($secretary['fullname']); ?></h4>
                                    <p class="position"><?php echo htmlspecialchars($secretary['position']); ?></p>
                                    <?php if (!empty($secretary['chairmanship'])): ?>
                                        <p class="committee"><?php echo htmlspecialchars($secretary['chairmanship']); ?></p>
                                    <?php else: ?>
                                        <p class="committee">Administrative Affairs</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="official-card">
                            <div class="official-image">
                                <img src="../uploads/default-avatar.svg" alt="Secretary">
                            </div>
                            <div class="official-info">
                                <h4>BARANGAY SECRETARY</h4>
                                <p class="position">Barangay Secretary</p>
                                <p class="committee">Administrative Affairs</p>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Treasurer -->
                    <?php if (!empty($organizedOfficials['treasurer'])): ?>
                        <?php foreach ($organizedOfficials['treasurer'] as $treasurer): ?>
                            <div class="official-card">
                                <div class="official-image">
                                    <img src="<?php echo htmlspecialchars(getOfficialImage($treasurer)); ?>" 
                                         alt="<?php echo htmlspecialchars($treasurer['fullname']); ?>"
                                         onerror="this.src='../uploads/default-avatar.svg'">
                                </div>
                                <div class="official-info">
                                    <h4><?php echo htmlspecialchars($treasurer['fullname']); ?></h4>
                                    <p class="position"><?php echo htmlspecialchars($treasurer['position']); ?></p>
                                    <?php if (!empty($treasurer['chairmanship'])): ?>
                                        <p class="committee"><?php echo htmlspecialchars($treasurer['chairmanship']); ?></p>
                                    <?php else: ?>
                                        <p class="committee">Financial Management</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="official-card">
                            <div class="official-image">
                                <img src="../uploads/default-avatar.svg" alt="Treasurer">
                            </div>
                            <div class="official-info">
                                <h4>BARANGAY TREASURER</h4>
                                <p class="position">Barangay Treasurer</p>
                                <p class="committee">Financial Management</p>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Other Officials -->
                    <?php if (!empty($organizedOfficials['others'])): ?>
                        <?php foreach ($organizedOfficials['others'] as $other): ?>
                            <div class="official-card">
                                <div class="official-image">
                                    <img src="<?php echo htmlspecialchars(getOfficialImage($other)); ?>" 
                                         alt="<?php echo htmlspecialchars($other['fullname']); ?>"
                                         onerror="this.src='../uploads/default-avatar.svg'">
                                </div>
                                <div class="official-info">
                                    <h4><?php echo htmlspecialchars($other['fullname']); ?></h4>
                                    <p class="position"><?php echo htmlspecialchars($other['position']); ?></p>
                                    <?php if (!empty($other['chairmanship'])): ?>
                                        <p class="committee"><?php echo htmlspecialchars($other['chairmanship']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <h2>Get in Touch</h2>
            <p>We're here to serve you. Contact us for any inquiries or assistance.</p>
            
            <div class="contact-info">
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="contact-details">
                        <h4>Address</h4>
                        <p>Barangay Hall, Maestrang Kikay<br>Talavera, Nueva Ecija, Philippines</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="contact-details">
                        <h4>Phone Numbers</h4>
                        <p>Main Office: +63 123 456 7890<br>Emergency: +63 987 654 3210</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="contact-details">
                        <h4>Email</h4>
                        <p>info@barangaymaestrangkikay.gov.ph<br>captain@barangaymaestrangkikay.gov.ph</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="contact-details">
                        <h4>Office Hours</h4>
                        <p>Monday - Friday: 8:00 AM - 5:00 PM<br>Saturday: 8:00 AM - 12:00 PM</p>
                    </div>
                </div>
            </div>

        </div>
    </section>

<?php include 'includes/footer.php'; ?>
