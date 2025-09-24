<?php
/**
 * GSB Temple Management System - Setup Script
 * This script helps initialize the system for first-time use
 */

echo "🏛️  GSB Temple Management System - Setup Script\n";
echo "================================================\n\n";

// Check PHP version
echo "Checking PHP version... ";
if (version_compare(PHP_VERSION, '7.4.0') >= 0) {
    echo "✅ PHP " . PHP_VERSION . " (Compatible)\n";
} else {
    echo "❌ PHP " . PHP_VERSION . " (Requires PHP 7.4+)\n";
    exit(1);
}

// Check required extensions
echo "Checking PHP extensions...\n";
$required_extensions = ['json', 'session', 'gd'];
$missing_extensions = [];

foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "  ✅ $ext\n";
    } else {
        echo "  ❌ $ext (Missing)\n";
        $missing_extensions[] = $ext;
    }
}

if (!empty($missing_extensions)) {
    echo "\n❌ Missing required extensions: " . implode(', ', $missing_extensions) . "\n";
    echo "Please install these extensions and run setup again.\n";
    exit(1);
}

// Check directories
echo "\nChecking directories...\n";
$directories = ['data', 'config', 'includes', 'assets'];
foreach ($directories as $dir) {
    if (is_dir($dir)) {
        echo "  ✅ $dir/\n";
    } else {
        echo "  ❌ $dir/ (Missing)\n";
        mkdir($dir, 0755, true);
        echo "  ✅ Created $dir/\n";
    }
}

// Check file permissions
echo "\nChecking file permissions...\n";
$data_writable = is_writable('data');
echo "  " . ($data_writable ? "✅" : "❌") . " data/ writable\n";

if (!$data_writable) {
    echo "  Attempting to fix permissions...\n";
    chmod('data', 0755);
    if (is_writable('data')) {
        echo "  ✅ Fixed data/ permissions\n";
    } else {
        echo "  ❌ Could not fix permissions. Please manually set data/ to be writable.\n";
    }
}

// Initialize database if needed
echo "\nInitializing database...\n";
if (file_exists('init_file_db.php')) {
    include 'init_file_db.php';
    echo "  ✅ Database initialized\n";
} else {
    echo "  ❌ Database initialization script not found\n";
}

// Check for sample data
echo "\nChecking sample data...\n";
$data_files = ['users.json', 'services.json', 'bookings.json'];
$has_data = false;

foreach ($data_files as $file) {
    $filepath = "data/$file";
    if (file_exists($filepath)) {
        $data = json_decode(file_get_contents($filepath), true);
        if (!empty($data)) {
            echo "  ✅ $file (has data)\n";
            $has_data = true;
        } else {
            echo "  ⚠️  $file (empty)\n";
        }
    } else {
        echo "  ❌ $file (missing)\n";
    }
}

if (!$has_data) {
    echo "\n  Would you like to load sample data? (y/n): ";
    $handle = fopen("php://stdin", "r");
    $line = fgets($handle);
    if (trim($line) === 'y' || trim($line) === 'Y') {
        if (file_exists('sample_data.php')) {
            include 'sample_data.php';
            echo "  ✅ Sample data loaded\n";
        } else {
            echo "  ❌ Sample data script not found\n";
        }
    }
    fclose($handle);
}

// Configuration check
echo "\nChecking configuration...\n";
if (file_exists('config/config.php')) {
    echo "  ✅ Configuration file exists\n";
} else {
    echo "  ⚠️  Configuration file not found\n";
    echo "  Creating basic configuration...\n";
    
    $config_content = "<?php\n";
    $config_content .= "// GSB Temple Management System Configuration\n";
    $config_content .= "define('SITE_NAME', 'GSB Temple Management');\n";
    $config_content .= "define('SITE_URL', 'http://localhost:8000');\n";
    $config_content .= "define('ADMIN_EMAIL', 'admin@gsbtemple.com');\n";
    $config_content .= "define('DEBUG_MODE', true);\n";
    $config_content .= "?>";
    
    file_put_contents('config/config.php', $config_content);
    echo "  ✅ Basic configuration created\n";
}

// Security check
echo "\nSecurity check...\n";
if (file_exists('.gitignore')) {
    echo "  ✅ .gitignore file exists\n";
} else {
    echo "  ⚠️  .gitignore file missing (recommended for version control)\n";
}

// Final status
echo "\n🎉 Setup Complete!\n";
echo "==================\n\n";

echo "Next steps:\n";
echo "1. Start the development server:\n";
echo "   php -S localhost:8000\n\n";
echo "2. Open your browser and visit:\n";
echo "   http://localhost:8000\n\n";
echo "3. Default admin login:\n";
echo "   Email: admin@gsb.com\n";
echo "   Password: admin123\n\n";

echo "📚 Documentation:\n";
echo "   - README.md - Complete project documentation\n";
echo "   - GITHUB_UPLOAD_GUIDE.md - GitHub upload instructions\n\n";

echo "🔧 Troubleshooting:\n";
echo "   - Check file permissions if you encounter errors\n";
echo "   - Ensure all PHP extensions are installed\n";
echo "   - Check the data/ directory is writable\n\n";

echo "Happy temple management! 🏛️\n";
?>