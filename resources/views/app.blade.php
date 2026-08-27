<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TaskPulse CRM | Task Management & WordPress Automated Logging Engine</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Poppins:wght@400;500;600;700;800&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    
    @php
        $cssFile = null;
        $jsFile = null;

        // Candidate paths for manifest.json
        $manifestCandidates = [
            public_path('build/manifest.json'),
            public_path('build/.vite/manifest.json'),
            base_path('public/build/manifest.json'),
            base_path('build/manifest.json'),
            base_path('build/.vite/manifest.json'),
            __DIR__ . '/../../public/build/manifest.json',
            __DIR__ . '/../../build/manifest.json',
        ];

        foreach ($manifestCandidates as $candidate) {
            if (file_exists($candidate)) {
                $manifestData = json_decode(file_get_contents($candidate), true);
                if (!empty($manifestData)) {
                    $entry = $manifestData['resources/js/main.js'] ?? ($manifestData['src/main.js'] ?? (reset($manifestData) ?: null));
                    if ($entry) {
                        if (!empty($entry['css'][0])) {
                            $cssFile = '/build/' . $entry['css'][0];
                        }
                        if (!empty($entry['file'])) {
                            $jsFile = '/build/' . $entry['file'];
                        }
                        break;
                    }
                }
            }
        }

        // Secondary fallback: Scan public/build/assets/ and build/assets/ directories
        if (!$jsFile) {
            $assetDirs = [
                public_path('build/assets'),
                base_path('public/build/assets'),
                base_path('build/assets'),
                __DIR__ . '/../../public/build/assets',
                __DIR__ . '/../../build/assets',
            ];
            foreach ($assetDirs as $dir) {
                if (is_dir($dir)) {
                    $jsMatches = glob($dir . '/*.js');
                    if (!empty($jsMatches)) {
                        $jsFile = '/build/assets/' . basename($jsMatches[0]);
                        break;
                    }
                }
            }
        }

        if (!$cssFile) {
            $assetDirs = [
                public_path('build/assets'),
                base_path('public/build/assets'),
                __DIR__ . '/../../public/build/assets'
            ];
            foreach ($assetDirs as $dir) {
                if (is_dir($dir)) {
                    $cssMatches = glob($dir . '/*.css');
                    if (!empty($cssMatches)) {
                        $cssFile = '/build/assets/' . basename($cssMatches[0]);
                        break;
                    }
                }
            }
        }

        // Hard fallback to current build filenames if dynamic discovery fails
        $cssFile = $cssFile ?: '/build/assets/main-BiDKLKYi.css';
        $jsFile = $jsFile ?: '/build/assets/main-D9Y7KENM.js';
    @endphp

    <link rel="stylesheet" href="{{ $cssFile }}">
</head>
<body class="bg-[#F8FAFC] text-slate-800 font-sans antialiased min-h-screen">
    <div id="app"></div>

    <script type="module" src="{{ $jsFile }}"></script>
</body>
</html>
