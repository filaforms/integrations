<!DOCTYPE html>
<html>
<head>
    <title>{{ $success ? 'Connected' : 'Connection Failed' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; background: #f9fafb; color: #111827; padding: 1.5rem; }
        .card { background: white; border-radius: 12px; padding: 2rem; max-width: 400px; width: 100%; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .icon { width: 48px; height: 48px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem; }
        .icon--success { background: #dcfce7; color: #16a34a; }
        .icon--error { background: #fef2f2; color: #dc2626; }
        .icon svg { width: 24px; height: 24px; }
        h2 { font-size: 1.125rem; font-weight: 600; margin-bottom: 0.5rem; }
        p { font-size: 0.875rem; color: #6b7280; line-height: 1.5; margin-bottom: 1.5rem; }
        .btn { display: inline-block; padding: 0.5rem 1.25rem; border-radius: 8px; font-size: 0.875rem; font-weight: 500; cursor: pointer; border: none; text-decoration: none; }
        .btn--primary { background: #2563eb; color: white; }
        .btn--primary:hover { background: #1d4ed8; }
        .btn--secondary { background: #f3f4f6; color: #374151; margin-left: 0.5rem; }
        .btn--secondary:hover { background: #e5e7eb; }
    </style>
</head>
<body>
    <script>
        if (window.opener) {
            window.opener.postMessage({
                type: 'oauth-complete',
                integration: '{{ $integrationKey }}',
                success: {{ $success ? 'true' : 'false' }},
                message: @json($message),
            }, window.location.origin);
            window.close();
        }
    </script>

    @if($success)
        <div class="card">
            <div class="icon icon--success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            </div>
            <h2>Connected</h2>
            <p>{{ $message }}</p>
        </div>
    @else
        <div class="card">
            <div class="icon icon--error">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
            </div>
            <h2>Connection Failed</h2>
            <p>{{ $message }}</p>
            <div>
                <button class="btn btn--primary" onclick="window.close()">Close</button>
            </div>
        </div>
    @endif
</body>
</html>
