<?php
require_once 'config/database.php';
$page_title = 'Terms and Conditions';
include 'views/partials/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="card border-0 shadow-sm" style="border-radius: 15px;">
                <div class="card-body p-5">
                    <div class="text-center mb-5">
                        <h1 class="display-5 fw-bold text-primary mb-3">Terms and Conditions</h1>
                        <p class="lead text-muted">DriveNow Rentals - Vehicle Rental Services</p>
                    </div>
                    
                    <div class="alert alert-info border-0" style="border-radius: 10px;">
                        <i class="fas fa-info-circle me-2"></i>
                        These Terms and Conditions ("Terms") govern your use of our vehicle rental services. By renting a vehicle from DriveNow Rentals, you agree to comply with these Terms. Please read them carefully.
                    </div>

                    <div class="terms-content">
                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-file-contract me-2"></i>1. Rental Agreement
                            </h2>
                            
                            <div class="ms-3">
                                <h5 class="fw-semibold mb-3">1.1 Eligibility:</h5>
                                <ul class="list-unstyled ps-3">
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>You must be at least <strong>21 years old</strong> (or 25 for certain vehicle categories) with a valid driver's license.</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>An approved credit/debit card in your name is required for the security deposit.</li>
                                </ul>
                                
                                <h5 class="fw-semibold mb-3 mt-4">1.2 Reservations & Payments:</h5>
                                <ul class="list-unstyled ps-3">
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Reservations can be made online, via phone, or in person.</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>A deposit may be required to confirm your booking.</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Full payment is due at the time of rental unless otherwise agreed.</li>
                    </ul>
                    
                                <h5 class="fw-semibold mb-3 mt-4">1.3 Cancellation Policy:</h5>
                                <ul class="list-unstyled ps-3">
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Cancellations made <strong>48 hours before pickup</strong> are free of charge.</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Late cancellations or no-shows may incur a fee.</li>
                                </ul>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-clock me-2"></i>2. Rental Period & Extensions
                            </h2>
                            <div class="ms-3">
                                <p><strong>2.1</strong> The rental period begins and ends as specified in your agreement.</p>
                                <p><strong>2.2</strong> Extensions must be requested in advance and are subject to availability and additional charges.</p>
                                <p><strong>2.3</strong> Failure to return the vehicle on time may result in <strong>late fees</strong> or <strong>penalties</strong>.</p>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-car me-2"></i>3. Vehicle Use & Restrictions
                            </h2>
                            
                            <div class="ms-3">
                                <h5 class="fw-semibold mb-3">3.1 Authorized Drivers:</h5>
                                <ul class="list-unstyled ps-3">
                                    <li class="mb-2"><i class="fas fa-user text-info me-2"></i>Only drivers listed in the rental agreement are permitted to operate the vehicle.</li>
                                    <li class="mb-2"><i class="fas fa-user-plus text-info me-2"></i>Additional drivers may be added for a fee.</li>
                    </ul>
                    
                                <h5 class="fw-semibold mb-3 mt-4">3.2 Prohibited Uses:</h5>
                                <ul class="list-unstyled ps-3">
                                    <li class="mb-2"><i class="fas fa-times-circle text-danger me-2"></i>Off-road driving, racing, or illegal activities.</li>
                                    <li class="mb-2"><i class="fas fa-times-circle text-danger me-2"></i>Transporting hazardous materials or exceeding passenger/cargo limits.</li>
                                    <li class="mb-2"><i class="fas fa-times-circle text-danger me-2"></i>Towing without prior written approval.</li>
                    </ul>
                    
                                <h5 class="fw-semibold mb-3 mt-4">3.3 Geographical Restrictions:</h5>
                                <p class="ms-3">Vehicles may not be taken outside Kenya without permission.</p>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-gas-pump me-2"></i>4. Fuel Policy
                            </h2>
                            <div class="ms-3">
                                <p><strong>4.1</strong> Vehicles must be returned with the <strong>same fuel level</strong> as at pickup, or a refueling fee will apply.</p>
                                <p><strong>4.2</strong> Driving on an empty tank may result in additional charges.</p>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-shield-alt me-2"></i>5. Insurance & Liability
                            </h2>
                            
                            <div class="ms-3">
                                <h5 class="fw-semibold mb-3">5.1 Basic Coverage:</h5>
                                <p class="ms-3">Includes mandatory third-party liability insurance as per local laws.</p>
                                
                                <h5 class="fw-semibold mb-3 mt-4">5.2 Optional Coverage:</h5>
                                <ul class="list-unstyled ps-3">
                                    <li class="mb-2"><i class="fas fa-plus-circle text-success me-2"></i>Collision Damage Waiver (CDW) – reduces financial responsibility for damage.</li>
                                    <li class="mb-2"><i class="fas fa-plus-circle text-success me-2"></i>Theft Protection (TP) – covers theft of the vehicle (subject to excess/deductible).</li>
                    </ul>
                    
                                <h5 class="fw-semibold mb-3 mt-4">5.3 Exclusions:</h5>
                                <ul class="list-unstyled ps-3">
                                    <li class="mb-2"><i class="fas fa-exclamation-triangle text-warning me-2"></i>Damage from negligence, unauthorized drivers, or prohibited use.</li>
                                    <li class="mb-2"><i class="fas fa-exclamation-triangle text-warning me-2"></i>Personal belongings are not covered; renters are advised to secure their own insurance.</li>
                                </ul>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-tools me-2"></i>6. Maintenance & Breakdowns
                            </h2>
                            <div class="ms-3">
                                <p><strong>6.1</strong> Renters must check fluid levels, tire pressure, and report any issues immediately.</p>
                                <p><strong>6.2</strong> In case of a breakdown, contact DriveNow Rentals for assistance.</p>
                                <p><strong>6.3</strong> <strong>Do not</strong> attempt repairs without authorization.</p>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-car-crash me-2"></i>7. Accidents & Damage
                            </h2>
                            <div class="ms-3">
                                <p><strong>7.1</strong> Report <strong>any</strong> accident, damage, or theft to DriveNow Rentals <strong>and</strong> local authorities immediately.</p>
                                <p><strong>7.2</strong> A police report may be required for insurance claims.</p>
                                <p><strong>7.3</strong> Renters may be liable for damages not covered by insurance.</p>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-undo me-2"></i>8. Vehicle Return
                            </h2>
                            <div class="ms-3">
                                <p><strong>8.1</strong> Return the vehicle <strong>on time</strong>, in the same condition (minus normal wear and tear).</p>
                                <p><strong>8.2</strong> Late returns may incur <strong>additional rental fees</strong>.</p>
                                <p><strong>8.3</strong> A post-rental inspection will be conducted, and any discrepancies will be charged accordingly.</p>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-money-bill-wave me-2"></i>9. Security Deposit & Charges
                            </h2>
                            <div class="ms-3">
                                <p><strong>9.1</strong> A <strong>refundable security deposit</strong> is required at pickup.</p>
                                <p><strong>9.2</strong> The deposit may be used to cover:</p>
                                <ul class="list-unstyled ps-4">
                                    <li class="mb-2"><i class="fas fa-arrow-right text-muted me-2"></i>Fuel discrepancies.</li>
                                    <li class="mb-2"><i class="fas fa-arrow-right text-muted me-2"></i>Traffic fines or toll violations.</li>
                                    <li class="mb-2"><i class="fas fa-arrow-right text-muted me-2"></i>Unreported damage or cleaning fees.</li>
                                </ul>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-ticket-alt me-2"></i>10. Traffic Violations & Fines
                            </h2>
                            <div class="ms-3">
                                <p><strong>10.1</strong> Renters are responsible for <strong>all</strong> traffic fines, tolls, or parking violations during the rental period.</p>
                                <p><strong>10.2</strong> Administrative fees may apply if DriveNow Rentals handles violations on your behalf.</p>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-ban me-2"></i>11. Termination of Rental
                            </h2>
                            <div class="ms-3">
                                <p>DriveNow Rentals reserves the right to <strong>terminate</strong> the rental agreement if:</p>
                                <ul class="list-unstyled ps-4">
                                    <li class="mb-2"><i class="fas fa-arrow-right text-danger me-2"></i>The vehicle is misused or driven illegally.</li>
                                    <li class="mb-2"><i class="fas fa-arrow-right text-danger me-2"></i>The renter breaches any terms of this agreement.</li>
                    </ul>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-gavel me-2"></i>12. Dispute Resolution & Governing Law
                            </h2>
                            <div class="ms-3">
                                <p><strong>12.1</strong> Any disputes shall be resolved under the laws of <strong>Kenya</strong>.</p>
                                <p><strong>12.2</strong> Mediation or arbitration may be required before legal action.</p>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-edit me-2"></i>13. Changes to Terms
                            </h2>
                            <div class="ms-3">
                                <p>DriveNow Rentals may update these Terms at any time. Continued use of our services constitutes acceptance of the revised Terms.</p>
                            </div>
                        </section>

                        <section class="mb-5">
                            <h2 class="h3 fw-bold text-primary mb-4">
                                <i class="fas fa-phone me-2"></i>14. Contact Us
                            </h2>
                            <div class="ms-3">
                                <div class="card bg-light border-0 p-4" style="border-radius: 10px;">
                                    <p class="mb-3">For questions or assistance, contact:</p>
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-phone text-primary me-3 fa-lg"></i>
                                                <div>
                                                    <strong>Phone:</strong><br>
                                                    <a href="tel:+254721459378" class="text-decoration-none">+254721459378</a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-envelope text-primary me-3 fa-lg"></i>
                                                <div>
                                                    <strong>Email:</strong><br>
                                                    <a href="mailto:info@drivenow.co.ke" class="text-decoration-none">info@drivenow.co.ke</a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-map-marker-alt text-primary me-3 fa-lg"></i>
                                                <div>
                                                    <strong>Address:</strong><br>
                                                    Ground Floor 1st wing, Guptus, Nyali
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <div class="text-center mt-5 p-4" style="background: linear-gradient(135deg, #4f46e5, #7c3aed); border-radius: 15px;">
                            <p class="text-white mb-3 fs-5">
                                By renting with <strong>DriveNow Rentals</strong>, you acknowledge that you have read, understood, and agreed to these Terms and Conditions.
                            </p>
                            <h4 class="text-white fw-bold mb-0">
                                <i class="fas fa-car me-2"></i>DriveNow Rentals – Drive with Confidence! 
                                <i class="fas fa-wind ms-2"></i>
                            </h4>
                        </div>

                        <div class="alert alert-warning mt-4 border-0" style="border-radius: 10px;">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Note:</strong> This is a general template. Consult a legal professional to ensure compliance with local laws and regulations.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.terms-content {
    line-height: 1.6;
}

.terms-content section {
    border-left: 4px solid #e5e7eb;
    padding-left: 1.5rem;
    margin-left: 0.5rem;
}

.terms-content h2 {
    position: relative;
    margin-left: -2rem;
}

.terms-content h2:before {
    content: '';
    position: absolute;
    left: -0.5rem;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    border-radius: 2px;
}

@media (max-width: 768px) {
    .terms-content section {
        border-left: 2px solid #e5e7eb;
        padding-left: 1rem;
        margin-left: 0.25rem;
    }
    
    .terms-content h2 {
        margin-left: -1rem;
        font-size: 1.3rem;
    }
}
</style>

<?php include 'views/partials/footer.php'; ?> 