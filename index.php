<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedsAssist - Healthcare Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-heartbeat"></i> MedsAssist
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
<div class="navbar-nav ms-auto">
                    <a class="nav-link" href="auth/login.php">Login</a>
                    <a class="nav-link" href="auth/register.php">Register</a>
                    <a class="nav-link" href="user/profile.php">
                        <i class="fas fa-user-circle fa-lg"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-10">
                    <div class="hero-content">
                        <div class="hero-icon mb-4">
                            <i class="fas fa-heartbeat fa-4x text-white pulse" style="filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));"></i>
                        </div>
                        <h1 class="display-3 text-white mb-4" style="font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.3);">Welcome to MedsAssist</h1>
                        <p class="lead text-white mb-5" style="font-size: 1.3rem; opacity: 0.95; text-shadow: 0 1px 2px rgba(0,0,0,0.2);">Your Complete Healthcare Management Solution</p>
                        <p class="text-white mb-5" style="font-size: 1.1rem; opacity: 0.9;">Connecting Patients, Doctors, Hospitals, and Pharmacies for Seamless Healthcare Experience</p>
                    </div>
                    
                    <!-- User Type Selection -->
                    <div class="row g-4">
                        <div class="col-lg-3 col-md-6 col-sm-6">
                            <div class="card user-type-card h-100">
                                <div class="card-body text-center d-flex flex-column">
                                    <i class="fas fa-user-injured fa-3x text-primary mb-3"></i>
                                    <h5>Patient</h5>
                                    <p class="text-muted flex-grow-1">Manage your health, find doctors, book appointments</p>
                                    <a href="auth/register.php?type=patient" class="btn btn-primary">Get Started</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-6">
                            <div class="card user-type-card h-100">
                                <div class="card-body text-center d-flex flex-column">
                                    <i class="fas fa-user-md fa-3x text-success mb-3"></i>
                                    <h5>Doctor</h5>
                                    <p class="text-muted flex-grow-1">Manage patients, issue prescriptions, consultations</p>
                                    <a href="auth/register.php?type=doctor" class="btn btn-success">Join Now</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-6">
                            <div class="card user-type-card h-100">
                                <div class="card-body text-center d-flex flex-column">
                                    <i class="fas fa-hospital fa-3x text-info mb-3"></i>
                                    <h5>Hospital</h5>
                                    <p class="text-muted flex-grow-1">Manage staff, patients, appointments, and records</p>
                                    <a href="auth/register.php?type=hospital" class="btn btn-info">Register</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-6">
                            <div class="card user-type-card h-100">
                                <div class="card-body text-center d-flex flex-column">
                                    <i class="fas fa-pills fa-3x text-warning mb-3"></i>
                                    <h5>Pharmacy</h5>
                                    <p class="text-muted flex-grow-1">Manage prescriptions, inventory, and patient orders</p>
                                    <a href="auth/register.php?type=pharmacy" class="btn btn-warning">Sign Up</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="container my-5">
        <div class="row">
            <div class="col-lg-12 text-center mb-5">
                <h2>Why Choose MedsAssist?</h2>
                <p class="lead">Comprehensive healthcare management for all stakeholders</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card">
                    <i class="fas fa-calendar-check fa-2x text-primary mb-3"></i>
                    <h5>Easy Appointments</h5>
                    <p>Book and manage appointments with doctors and hospitals seamlessly</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <i class="fas fa-prescription-bottle-alt fa-2x text-success mb-3"></i>
                    <h5>Prescription Management</h5>
                    <p>Digital prescriptions and medication tracking for better health management</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <i class="fas fa-comments fa-2x text-info mb-3"></i>
                    <h5>Real-time Communication</h5>
                    <p>Chat with healthcare providers for quick consultations and support</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
