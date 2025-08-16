<?php
// Debug Viewer - Run this in a separate terminal to see real-time debug info
// Usage: php debug-viewer.php

echo "=== TENDER SYSTEM DEBUG VIEWER ===\n";
echo "Watching for debug messages...\n";
echo "Press Ctrl+C to stop\n\n";

$debugFile = 'debug.log';
$lastSize = 0;

while (true) {
    if (file_exists($debugFile)) {
        $currentSize = filesize($debugFile);
        
        if ($currentSize > $lastSize) {
            $handle = fopen($debugFile, 'r');
            fseek($handle, $lastSize);
            
            while (($line = fgets($handle)) !== false) {
                echo trim($line) . "\n";
            }
            
            fclose($handle);
            $lastSize = $currentSize;
        }
    }
    
    usleep(100000); // Check every 100ms
}
