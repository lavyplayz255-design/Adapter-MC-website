<?php
require_once 'config/config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Minecraft Lifesteal Server</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #0f1419 0%, #1a2332 25%, #2a3441 50%, #1e2a3a 75%, #0f1419 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #ffffff;
            overflow-x: hidden;
        }
        
        .main-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            padding: 20px;
        }
        
        .logo-section {
            text-align: center;
            margin-bottom: 60px;
            animation: fadeInUp 1s ease-out;
        }
        
        .main-logo-img {
            max-width: 400px;
            width: 100%;
            height: auto;
            animation: fadeInUp 1s ease-out, logoGlow 3s ease-in-out infinite;
            filter: drop-shadow(0 0 30px rgba(0, 255, 136, 0.3));
        }
        
        @keyframes logoGlow {
            0%, 100% {
                filter: drop-shadow(0 0 30px rgba(0, 255, 136, 0.3));
            }
            50% {
                filter: drop-shadow(0 0 40px rgba(0, 204, 255, 0.4));
            }
        }
        
        .server-ip {
            position: fixed;
            top: 20px;
            left: 80px;
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid #00ff88;
            border-radius: 10px;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            z-index: 1000;
            backdrop-filter: blur(10px);
            font-size: 0.85rem;
        }
        
        .server-ip:hover {
            background: rgba(0, 255, 136, 0.1);
            box-shadow: 0 10px 30px rgba(0, 255, 136, 0.2);
        }
        
        .ip-text {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: #00ff88;
            font-size: 0.8rem;
            white-space: nowrap;
        }
        
        .copy-btn {
            background: #00ff88;
            color: #000;
            border: none;
            padding: 4px 8px;
            border-radius: 6px;
            font-weight: bold;
            transition: all 0.3s ease;
            font-size: 0.75rem;
        }
        
        .copy-btn:hover {
            background: #00cc70;
            transform: scale(1.05);
        }
        
        .server-info {
            text-align: center;
            max-width: 600px;
            margin-top: 40px;
            animation: fadeInUp 1s ease-out 0.5s both;
        }
        
        .server-title {
            font-size: 2rem;
            font-weight: bold;
            color: #ff6b6b;
            margin-bottom: 20px;
            text-shadow: 0 0 20px rgba(255, 107, 107, 0.3);
        }
        
        .server-description {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #cccccc;
            margin-bottom: 30px;
        }
        
        .features {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
            margin-top: 30px;
        }
        
        .feature {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            min-width: 150px;
        }
        
        .feature:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #00ccff;
        }
        
        .feature-text {
            font-weight: bold;
            color: #ffffff;
        }
        
        .navigation-links {
            position: fixed;
            top: 30px;
            right: 30px;
            display: flex;
            z-index: 1000;
        }
        
        .discord-icon {
            position: fixed;
            top: 20px;
            left: 20px;
            width: 50px;
            height: 50px;
            background: linear-gradient(45deg, #5865F2, #7289DA);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
            z-index: 1000;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 5px 20px rgba(88, 101, 242, 0.3);
        }
        
        .discord-icon:hover {
            background: linear-gradient(45deg, #7289DA, #5865F2);
            color: #ffffff;
            transform: translateY(-3px) scale(1.1);
            box-shadow: 0 8px 25px rgba(88, 101, 242, 0.4);
        }
        
        .nav-link {
            background: rgba(0, 0, 0, 0.3);
            color: #ffffff;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #00ff88;
            transform: translateY(-2px);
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
        
        @keyframes gradientShift {
            0%, 100% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
        }
        
        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }
        
        .particle {
            position: absolute;
            background: rgba(0, 204, 255, 0.15);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
            box-shadow: 0 0 10px rgba(0, 204, 255, 0.3);
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.1;
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
                opacity: 0.3;
            }
        }
        
        @media (max-width: 768px) {
            .main-logo-img {
                max-width: 300px;
            }
            
            .discord-icon {
                top: 15px;
                left: 15px;
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }
            
            .server-ip {
                top: 15px;
                left: 65px;
                padding: 6px 10px;
                font-size: 0.75rem;
            }
            
            .ip-text {
                font-size: 0.7rem;
            }
            
            .copy-btn {
                padding: 3px 6px;
                font-size: 0.65rem;
            }
            
            .navigation-links {
                position: static;
                margin-top: 30px;
            }
            
            .features {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background Particles -->
    <div class="particles">
        <div class="particle" style="left: 10%; top: 20%; width: 4px; height: 4px; animation-delay: 0s;"></div>
        <div class="particle" style="left: 20%; top: 80%; width: 6px; height: 6px; animation-delay: 1s;"></div>
        <div class="particle" style="left: 60%; top: 30%; width: 3px; height: 3px; animation-delay: 2s;"></div>
        <div class="particle" style="left: 80%; top: 70%; width: 5px; height: 5px; animation-delay: 3s;"></div>
        <div class="particle" style="left: 30%; top: 10%; width: 4px; height: 4px; animation-delay: 4s;"></div>
        <div class="particle" style="left: 70%; top: 90%; width: 3px; height: 3px; animation-delay: 5s;"></div>
    </div>

    <!-- Discord Icon -->
    <a href="https://discord.gg/DcdSGTbpUJ" target="_blank" class="discord-icon" title="Join our Discord">
        <i class="fab fa-discord"></i>
    </a>

    <!-- Server IP (moved to top) -->
    <div class="server-ip" onclick="copyServerIP()">
        <span class="ip-text">
            <i class="fas fa-fire me-2" style="color: #ff6b6b;"></i>play.adaptermc.fun:2239
        </span>
        <button class="copy-btn">
            <i class="fas fa-copy me-1"></i>Copy IP
        </button>
    </div>

    <!-- Navigation Links -->
    <div class="navigation-links">
        <a href="products.php" class="nav-link">
            <i class="fas fa-shopping-bag me-2"></i>Shop
        </a>
        <?php if (isLoggedIn()): ?>
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-user me-2"></i>Dashboard
            </a>
        <?php else: ?>
            <a href="auth/login.php" class="nav-link">
                <i class="fas fa-sign-in-alt me-2"></i>Login
            </a>
        <?php endif; ?>
    </div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Logo Section -->
        <div class="logo-section">
            <img src="assets/images/logo.png" alt="AdapterMC" class="main-logo-img">
        </div>

        <!-- Server Information -->
        <div class="server-info">
            <h2 class="server-title">Minecraft Lifesteal Server</h2>
            <p class="server-description">
                Welcome to Adapter MC - The ultimate Minecraft Lifesteal experience! 
                Join our thriving community where every heart matters. Battle, survive, and dominate 
                in our custom lifesteal world. <strong>Cracked players welcome!</strong> 
                No premium account required - everyone can join the adventure.
            </p>

            <!-- Features -->
            <div class="features">
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="feature-text">Lifesteal</div>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-unlock"></i>
                    </div>
                    <div class="feature-text">Cracked</div>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="feature-text">Community</div>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-crown"></i>
                    </div>
                    <div class="feature-text">Premium Ranks</div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        function copyServerIP() {
            const serverIP = 'play.adaptermc.fun:2239';
            
            // Copy to clipboard
            navigator.clipboard.writeText(serverIP).then(function() {
                // Show success feedback
                const copyBtn = document.querySelector('.copy-btn');
                const originalText = copyBtn.innerHTML;
                
                copyBtn.innerHTML = '<i class="fas fa-check me-1"></i>Copied!';
                copyBtn.style.background = '#00ff88';
                
                setTimeout(() => {
                    copyBtn.innerHTML = originalText;
                    copyBtn.style.background = '#00ff88';
                }, 2000);
                
                // Show toast notification
                showToast('Server IP copied to clipboard!');
            }).catch(function(err) {
                console.error('Could not copy text: ', err);
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = serverIP;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                
                showToast('Server IP copied to clipboard!');
            });
        }
        
        function showToast(message) {
            // Create toast element
            const toast = document.createElement('div');
            toast.style.cssText = `
                position: fixed;
                top: 30px;
                left: 50%;
                transform: translateX(-50%);
                background: rgba(0, 255, 136, 0.9);
                color: #000;
                padding: 15px 25px;
                border-radius: 25px;
                font-weight: bold;
                z-index: 9999;
                animation: slideDown 0.3s ease-out;
            `;
            toast.textContent = message;
            
            // Add animation keyframes
            if (!document.querySelector('#toast-styles')) {
                const style = document.createElement('style');
                style.id = 'toast-styles';
                style.textContent = `
                    @keyframes slideDown {
                        from { opacity: 0; transform: translateX(-50%) translateY(-20px); }
                        to { opacity: 1; transform: translateX(-50%) translateY(0); }
                    }
                `;
                document.head.appendChild(style);
            }
            
            document.body.appendChild(toast);
            
            // Remove toast after 3 seconds
            setTimeout(() => {
                toast.style.animation = 'slideDown 0.3s ease-out reverse';
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }, 3000);
        }
        
        // Add some interactive particles on mouse move
        document.addEventListener('mousemove', function(e) {
            if (Math.random() > 0.98) {
                createParticle(e.clientX, e.clientY);
            }
        });
        
        function createParticle(x, y) {
            const particle = document.createElement('div');
            particle.style.cssText = `
                position: fixed;
                left: ${x}px;
                top: ${y}px;
                width: 3px;
                height: 3px;
                background: rgba(0, 255, 136, 0.6);
                border-radius: 50%;
                pointer-events: none;
                z-index: 1000;
                animation: particleFade 2s ease-out forwards;
            `;
            
            // Add particle animation if not exists
            if (!document.querySelector('#particle-styles')) {
                const style = document.createElement('style');
                style.id = 'particle-styles';
                style.textContent = `
                    @keyframes particleFade {
                        0% { opacity: 1; transform: scale(1); }
                        100% { opacity: 0; transform: scale(0) translateY(-50px); }
                    }
                `;
                document.head.appendChild(style);
            }
            
            document.body.appendChild(particle);
            
            setTimeout(() => {
                if (particle.parentNode) {
                    particle.parentNode.removeChild(particle);
                }
            }, 2000);
        }
    </script>
</body>
</html>
