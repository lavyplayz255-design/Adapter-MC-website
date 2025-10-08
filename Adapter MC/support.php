<?php
require_once 'config/config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 50%, #16213e 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #ffffff;
        }
        
        .support-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }
        
        .support-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 60px 40px;
            text-align: center;
            backdrop-filter: blur(15px);
            max-width: 600px;
            width: 100%;
            animation: fadeInUp 1s ease-out;
        }
        
        .support-title {
            font-size: 2.5rem;
            font-weight: bold;
            background: linear-gradient(45deg, #00ff88, #00ccff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px;
        }
        
        .support-subtitle {
            font-size: 1.2rem;
            color: #cccccc;
            margin-bottom: 40px;
            line-height: 1.6;
        }
        
        .discord-btn {
            background: linear-gradient(45deg, #5865F2, #7289DA);
            border: none;
            color: white;
            padding: 20px 40px;
            font-size: 1.3rem;
            font-weight: bold;
            border-radius: 15px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(88, 101, 242, 0.3);
        }
        
        .discord-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(88, 101, 242, 0.4);
            color: white;
        }
        
        .discord-icon {
            font-size: 1.5rem;
        }
        
        .back-btn {
            position: fixed;
            top: 30px;
            left: 30px;
            background: rgba(0, 0, 0, 0.3);
            color: #ffffff;
            padding: 12px 20px;
            border-radius: 25px;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #00ff88;
            transform: translateY(-2px);
        }
        
        .support-info {
            margin-top: 40px;
            padding: 30px;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            font-size: 1.1rem;
        }
        
        .info-icon {
            color: #00ccff;
            font-size: 1.3rem;
            width: 25px;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .support-card {
                padding: 40px 20px;
            }
            
            .support-title {
                font-size: 2rem;
            }
            
            .discord-btn {
                padding: 15px 30px;
                font-size: 1.1rem;
            }
            
            .back-btn {
                position: static;
                margin-bottom: 20px;
                display: inline-block;
            }
        }
    </style>
</head>
<body>
    <!-- Back Button -->
    <a href="index.php" class="back-btn">
        <i class="fas fa-arrow-left me-2"></i>Back to Home
    </a>

    <!-- Support Container -->
    <div class="support-container">
        <div class="support-card">
            <h1 class="support-title">Need Help?</h1>
            <p class="support-subtitle">
                Join our Discord community for instant support, updates, and to connect with other players!
            </p>
            
            <!-- Discord Button -->
            <a href="https://discord.gg/DcdSGTbpUJ" target="_blank" class="discord-btn">
                <i class="fab fa-discord discord-icon"></i>
                Join Our Discord
            </a>
            
            <!-- Support Information -->
            <div class="support-info">
                <div class="info-item">
                    <i class="fas fa-clock info-icon"></i>
                    <span>24/7 Community Support</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-users info-icon"></i>
                    <span>Active Player Community</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-headset info-icon"></i>
                    <span>Staff Available Daily</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-bell info-icon"></i>
                    <span>Server Updates & Announcements</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
