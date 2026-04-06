<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install Payroll PWA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0d6efd">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .install-container {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin-top: 2rem;
        }
        .app-icon {
            width: 120px;
            height: 120px;
            border-radius: 20px;
            margin: 0 auto 2rem;
            display: block;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .install-btn {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            padding: 15px 40px;
            border-radius: 30px;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        .install-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="install-container text-center">
                    <img src="assets/icons/icon-192x192.png" alt="Payroll App" class="app-icon">
                    
                    <h2 class="mb-3">Payroll Management System</h2>
                    <p class="text-muted mb-4">
                        Install this app on your device for quick access and offline functionality.
                    </p>
                    
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body">
                                    <i class="bi bi-phone text-primary mb-2" style="font-size: 2rem;"></i>
                                    <h6>Mobile App</h6>
                                    <small class="text-muted">Native experience</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body">
                                    <i class="bi bi-wifi-off text-success mb-2" style="font-size: 2rem;"></i>
                                    <h6>Offline Mode</h6>
                                    <small class="text-muted">Works without internet</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body">
                                    <i class="bi bi-lightning text-warning mb-2" style="font-size: 2rem;"></i>
                                    <h6>Fast Loading</h6>
                                    <small class="text-muted">Instant access</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button id="installBtn" class="btn install-btn d-none">
                        <i class="bi bi-download me-2"></i>Install App
                    </button>
                    
                    <div id="installInstructions" class="mt-4">
                        <h6>Installation Instructions:</h6>
                        <div class="row text-start">
                            <div class="col-md-6">
                                <h6 class="text-primary">Android (Chrome)</h6>
                                <ol class="small">
                                    <li>Tap menu (⋮)</li>
                                    <li>Select "Add to Home screen"</li>
                                    <li>Tap "Add"</li>
                                </ol>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-primary">iOS (Safari)</h6>
                                <ol class="small">
                                    <li>Tap share button</li>
                                    <li>Select "Add to Home Screen"</li>
                                    <li>Tap "Add"</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="login.php" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-left me-2"></i>Back to Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let deferredPrompt;
        
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            document.getElementById('installBtn').classList.remove('d-none');
            document.getElementById('installInstructions').classList.add('d-none');
        });
        
        document.getElementById('installBtn').addEventListener('click', async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                if (outcome === 'accepted') {
                    console.log('User accepted the install prompt');
                    document.getElementById('installBtn').classList.add('d-none');
                }
                deferredPrompt = null;
            }
        });
        
        window.addEventListener('appinstalled', () => {
            console.log('App installed successfully');
            document.getElementById('installBtn').classList.add('d-none');
            alert('App installed successfully! You can now access it from your home screen.');
        });
    </script>
</body>
</html>
