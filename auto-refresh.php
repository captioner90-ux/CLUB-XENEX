<?php
/**
 * Master Cron Complete System - All-in-one cron management
 * This file contains everything needed to manage all your cron jobs
 * 
 * Usage: * * * * * /usr/local/bin/php /path/to/master_cron_complete.php
 */

// ============================================================================
// ERROR HANDLING AND DEBUGGING
// ============================================================================

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Start output buffering to prevent white screen
ob_start();

// Set error handler
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    $errorMessage = "PHP Error [$errno]: $errstr in $errfile on line $errline\n";
    error_log($errorMessage);
    
    // Also write to our log file if possible
    if (defined('LOG_FILE') && file_exists(dirname(LOG_FILE))) {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] [PHP_ERROR] $errorMessage";
        file_put_contents(LOG_FILE, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    return false; // Let PHP handle the error as well
}
set_error_handler("customErrorHandler");

// Set exception handler
function customExceptionHandler($exception) {
    $errorMessage = "Uncaught Exception: " . $exception->getMessage() . "\n";
    $errorMessage .= "Stack trace: " . $exception->getTraceAsString() . "\n";
    error_log($errorMessage);
    
    // Also write to our log file if possible
    if (defined('LOG_FILE') && file_exists(dirname(LOG_FILE))) {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] [EXCEPTION] $errorMessage";
        file_put_contents(LOG_FILE, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    // Output error for debugging
    echo "Error: " . $exception->getMessage() . "\n";
    echo "Check the log file for details.\n";
}
set_exception_handler("customExceptionHandler");

// ============================================================================
// CONFIGURATION SECTION
// ============================================================================

// Base directory where all PHP scripts are located
define('SCRIPT_BASE_DIR', __DIR__);

// PHP executable path
define('PHP_EXECUTABLE', '/usr/local/bin/php');

// Log file path
define('LOG_FILE', SCRIPT_BASE_DIR . '/cron_log.txt');

// Script configurations with their execution intervals
$cronConfig = [
    // Every minute scripts (* * * * *)
    'every_minute' => [
        '',
        'niyamitakelasa_zehn.php' => 'Niyamitakelasa Zehn',
        'niyamitakelasa_aidudi.php' => 'Niyamitakelasa Aidudi Main',
        'niyamitakelasa_kemuru.php' => 'Niyamitakelasa Kemuru Main',
        'ktrx.php' => 'KTRX Main'
    ],
    
    // Every 3 minutes scripts (*/3 * * * *)
    'every_3_minutes' => [
        'niyamitakelasa_drei.php' => 'Niyamitakelasa Drei',
        'niyamitakelasa_aidudi_drei.php' => 'Niyamitakelasa Aidudi Drei',
        'niyamitakelasa_kemuru_drei.php' => 'Niyamitakelasa Kemuru Drei',
        'ktrx3.php' => 'KTRX 3'
    ],
    
    // Every 5 minutes scripts (*/5 * * * *)
    'every_5_minutes' => [
        'niyamitakelasa_funf.php' => 'Niyamitakelasa Funf',
        'niyamitakelasa_aidudi_funf.php' => 'Niyamitakelasa Aidudi Funf',
        'niyamitakelasa_kemuru_funf.php' => 'Niyamitakelasa Kemuru Funf',
        'ktrx5.php' => 'KTRX 5'
    ],
    
    // Every 10 minutes scripts (*/10 * * * *)
    'every_10_minutes' => [
        'niyamitakelasa_aidudi_zehn.php' => 'Niyamitakelasa Aidudi Zehn',
        'niyamitakelasa_kemuru_zehn.php' => 'Niyamitakelasa Kemuru Zehn',
        'ktrx10.php' => 'KTRX 10'
    ]
];

// Special configurations for delayed scripts
$specialConfig = [
    'delayed_scripts' => [
        'niyamitakelasa_zehn.php' => [
            'description' => 'Niyamitakelasa Zehn (Delayed)',
            'delay_seconds' => 30
        ]
    ]
];

// Log settings
$logSettings = [
    'max_log_lines' => 1000,
    'log_level' => 'INFO', // DEBUG, INFO, WARNING, ERROR
    'enable_logging' => true
];

// Execution settings
$executionSettings = [
    'timeout' => 300, // 5 minutes timeout for each script
    'max_execution_time' => 600, // 10 minutes total
    'memory_limit' => '256M'
];

// ============================================================================
// MAIN CRON MANAGER CLASS
// ============================================================================

class MasterCronManager {
    private $logFile;
    private $config;
    private $specialConfig;
    private $logSettings;
    private $executionSettings;
    
    public function __construct($config, $specialConfig, $logSettings, $executionSettings) {
        $this->config = $config;
        $this->specialConfig = $specialConfig;
        $this->logSettings = $logSettings;
        $this->executionSettings = $executionSettings;
        $this->logFile = LOG_FILE;
        
        // Set execution limits
        set_time_limit($this->executionSettings['max_execution_time']);
        ini_set('memory_limit', $this->executionSettings['memory_limit']);
    }
    
    /**
     * Write log message with timestamp and level
     */
    public function writeLog($message, $level = 'INFO') {
        if (!$this->logSettings['enable_logging']) {
            return;
        }
        
        try {
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[$timestamp] [$level] $message\n";
            
            // Ensure directory exists
            $logDir = dirname($this->logFile);
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            
            file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            error_log("Failed to write to log: " . $e->getMessage());
        }
    }
    
    /**
     * Execute a single PHP script with timeout and error handling
     */
    public function executeScript($scriptPath, $description) {
        $fullPath = SCRIPT_BASE_DIR . '/' . $scriptPath;
        
        if (!file_exists($fullPath)) {
            $this->writeLog("ERROR: Script not found: $fullPath", 'ERROR');
            return false;
        }
        
        $this->writeLog("Starting execution: $description ($scriptPath)", 'INFO');
        
        try {
            // Execute script with timeout
            $command = PHP_EXECUTABLE . " $fullPath 2>&1";
            $output = shell_exec("timeout {$this->executionSettings['timeout']} $command");
            
            if ($output === null) {
                $this->writeLog("WARNING: Script timed out: $description ($scriptPath)", 'WARNING');
                return false;
            }
            
            $this->writeLog("Completed execution: $description ($scriptPath)", 'INFO');
            
            if (trim($output)) {
                $this->writeLog("Output: " . trim($output), 'DEBUG');
            }
            
            return true;
        } catch (Exception $e) {
            $this->writeLog("ERROR executing $scriptPath: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
    
    /**
     * Check if scripts should execute based on current minute
     */
    public function shouldExecute($interval, $currentMinute) {
        switch ($interval) {
            case 'every_minute':
                return $currentMinute % 1 == 0;
            case 'every_3_minutes':
                return $currentMinute % 3 == 0;
            case 'every_5_minutes':
                return $currentMinute % 5 == 0;
            case 'every_10_minutes':
                return $currentMinute % 10 == 0;
            default:
                return false;
        }
    }
    
    /**
     * Execute all scripts for a specific interval
     */
    public function executeInterval($interval, $currentMinute, $currentSecond) {
        if (!$this->shouldExecute($interval, $currentMinute)) {
            return;
        }
        
        $this->writeLog("Executing $interval scripts", 'INFO');
        
        foreach ($this->config[$interval] as $script => $description) {
            $this->executeScript($script, $description);
        }
    }
    
    /**
     * Execute delayed scripts (like niyamitakelasa_zehn.php with 30s delay)
     */
    public function executeDelayedScripts($currentMinute, $currentSecond) {
        foreach ($this->specialConfig['delayed_scripts'] as $script => $config) {
            if ($currentSecond >= $config['delay_seconds'] && $currentMinute % 1 == 0) {
                sleep(1); // Small delay to ensure it runs after main execution
                $this->executeScript($script, $config['description']);
            }
        }
    }
    
    /**
     * Clean up old log entries to prevent log file from growing too large
     */
    public function cleanupLogs() {
        if (!file_exists($this->logFile)) {
            return;
        }
        
        try {
            $logLines = file($this->logFile, FILE_IGNORE_NEW_LINES);
            if (count($logLines) > $this->logSettings['max_log_lines']) {
                $recentLines = array_slice($logLines, -$this->logSettings['max_log_lines']);
                file_put_contents($this->logFile, implode("\n", $recentLines) . "\n");
                $this->writeLog("Log cleanup completed", 'INFO');
            }
        } catch (Exception $e) {
            $this->writeLog("ERROR during log cleanup: " . $e->getMessage(), 'ERROR');
        }
    }
    
    /**
     * Main execution method - runs all cron jobs
     */
    public function run() {
        try {
            $currentMinute = (int)date('i');
            $currentSecond = (int)date('s');
            
            $this->writeLog("Master cron started - Minute: $currentMinute, Second: $currentSecond", 'INFO');
            
            // Execute all intervals
            $this->executeInterval('every_minute', $currentMinute, $currentSecond);
            $this->executeInterval('every_3_minutes', $currentMinute, $currentSecond);
            $this->executeInterval('every_5_minutes', $currentMinute, $currentSecond);
            $this->executeInterval('every_10_minutes', $currentMinute, $currentSecond);
            
            // Execute delayed scripts
            $this->executeDelayedScripts($currentMinute, $currentSecond);
            
            $this->writeLog("Master cron completed", 'INFO');
            
            // Cleanup old logs
            $this->cleanupLogs();
            
        } catch (Exception $e) {
            $this->writeLog("FATAL ERROR in main execution: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }
    
    /**
     * Get status of all scripts (for monitoring)
     */
    public function getStatus() {
        $status = [];
        
        foreach ($this->config as $interval => $scripts) {
            foreach ($scripts as $script => $description) {
                $fullPath = SCRIPT_BASE_DIR . '/' . $script;
                $status[$script] = [
                    'exists' => file_exists($fullPath),
                    'description' => $description,
                    'interval' => $interval,
                    'last_modified' => file_exists($fullPath) ? date('Y-m-d H:i:s', filemtime($fullPath)) : 'N/A'
                ];
            }
        }
        
        return $status;
    }
    
    /**
     * Test mode - run without actual execution
     */
    public function testMode() {
        $this->writeLog("=== TEST MODE ENABLED ===", 'INFO');
        
        $currentMinute = (int)date('i');
        $currentSecond = (int)date('s');
        
        $this->writeLog("Current time: Minute $currentMinute, Second $currentSecond", 'INFO');
        
        foreach ($this->config as $interval => $scripts) {
            $shouldRun = $this->shouldExecute($interval, $currentMinute);
            $this->writeLog("Interval '$interval': " . ($shouldRun ? 'WILL RUN' : 'WILL NOT RUN'), 'INFO');
            
            if ($shouldRun) {
                foreach ($scripts as $script => $description) {
                    $fullPath = SCRIPT_BASE_DIR . '/' . $script;
                    $exists = file_exists($fullPath);
                    $this->writeLog("  - $script: " . ($exists ? 'EXISTS' : 'MISSING'), $exists ? 'INFO' : 'ERROR');
                }
            }
        }
        
        $this->writeLog("=== TEST MODE COMPLETED ===", 'INFO');
    }
}

// ============================================================================
// UTILITY FUNCTIONS
// ============================================================================

/**
 * Create log file if it doesn't exist
 */
function createLogFile() {
    try {
        if (!file_exists(LOG_FILE)) {
            // Ensure directory exists
            $logDir = dirname(LOG_FILE);
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            
            touch(LOG_FILE);
            chmod(LOG_FILE, 0666);
        }
    } catch (Exception $e) {
        error_log("Failed to create log file: " . $e->getMessage());
    }
}

/**
 * Display help information
 */
function showHelp() {
    echo "Master Cron Complete System\n";
    echo "==========================\n\n";
    echo "Usage:\n";
    echo "  php master_cron_complete.php          - Run normal cron execution\n";
    echo "  php master_cron_complete.php test     - Run in test mode\n";
    echo "  php master_cron_complete.php status   - Show script status\n";
    echo "  php master_cron_complete.php help     - Show this help\n\n";
    echo "Cron Setup:\n";
    echo "  Add to crontab: * * * * * /usr/local/bin/php /path/to/master_cron_complete.php\n\n";
    echo "Files:\n";
    echo "  - master_cron_complete.php (this file)\n";
    echo "  - cron_log.txt (log file)\n";
    echo "  - All your PHP scripts in the same directory\n";
}

/**
 * Display script status
 */
function showStatus($cronManager) {
    echo "Script Status Report\n";
    echo "===================\n\n";
    
    $status = $cronManager->getStatus();
    
    foreach ($status as $script => $info) {
        $statusIcon = $info['exists'] ? '✅' : '❌';
        echo "$statusIcon $script\n";
        echo "   Description: {$info['description']}\n";
        echo "   Interval: {$info['interval']}\n";
        echo "   Exists: " . ($info['exists'] ? 'Yes' : 'No') . "\n";
        echo "   Last Modified: {$info['last_modified']}\n";
        echo "\n";
    }
}

// ============================================================================
// MAIN EXECUTION
// ============================================================================

// Handle command line arguments
$arg = isset($argv[1]) ? strtolower($argv[1]) : '';

if ($arg === 'help' || $arg === '--help' || $arg === '-h') {
    showHelp();
    exit(0);
}

// Create log file
createLogFile();

// Initialize cron manager
try {
    $cronManager = new MasterCronManager($cronConfig, $specialConfig, $logSettings, $executionSettings);
    
    if ($arg === 'test') {
        // Test mode
        $cronManager->testMode();
        echo "Test mode completed. Check cron_log.txt for details.\n";
    } elseif ($arg === 'status') {
        // Status mode
        showStatus($cronManager);
    } else {
        // Normal execution
        $cronManager->run();
        echo "Cron execution completed successfully.\n";
    }
    
} catch (Exception $e) {
    // Emergency logging if main logging fails
    error_log("Master cron error: " . $e->getMessage());
    
    // Try to write to log file
    if (file_exists(LOG_FILE)) {
        $timestamp = date('Y-m-d H:i:s');
        $errorMessage = "[$timestamp] [FATAL] Master cron error: " . $e->getMessage() . "\n";
        file_put_contents(LOG_FILE, $errorMessage, FILE_APPEND | LOCK_EX);
    }
    
    echo "Error: " . $e->getMessage() . "\n";
    echo "Check the log file for details.\n";
    exit(1);
}

// Flush output buffer
ob_end_flush();

// ============================================================================
// END OF FILE
// ============================================================================
?> 