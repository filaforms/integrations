<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authorize {{ $client->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['DM Sans', 'system-ui', 'sans-serif'],
                    },
                },
            },
        }
    </script>
    <style>
        @keyframes rise {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-rise { animation: rise 0.5s cubic-bezier(0.16, 1, 0.3, 1) both; }
    </style>
</head>
<body class="bg-neutral-50 font-sans antialiased min-h-screen flex items-center justify-center p-6">

    {{-- Dot grid background --}}
    <div class="fixed inset-0 opacity-40 pointer-events-none" style="background-image: radial-gradient(#d4d4d4 1px, transparent 1px); background-size: 24px 24px;"></div>

    <div class="relative w-full max-w-[420px] animate-rise">
        <div class="bg-white border border-neutral-200 rounded-2xl px-10 py-10 shadow-[0_1px_3px_rgba(0,0,0,0.04),0_8px_24px_rgba(0,0,0,0.03)]">

            {{-- Branding --}}
            <p class="text-center text-[0.6875rem] font-medium text-neutral-300 uppercase tracking-[0.15em] mb-8">
                {{ config('app.name', 'FilaForms') }}
            </p>

            {{-- Header --}}
            <div class="text-center mb-8">
                {{-- Avatar pair --}}
                <div class="flex items-center justify-center gap-3 mb-6">
                    <div class="w-11 h-11 rounded-full flex items-center justify-center font-semibold text-base bg-gradient-to-br from-indigo-200 to-indigo-300 text-indigo-800 ring-2 ring-white shadow-sm">
                        {{ strtoupper(substr(auth()->user()->name ?? auth()->user()->email, 0, 1)) }}
                    </div>
                    <div class="flex items-center gap-1">
                        <div class="w-1 h-1 rounded-full bg-neutral-300"></div>
                        <div class="w-1 h-1 rounded-full bg-neutral-250"></div>
                        <div class="w-1 h-1 rounded-full bg-neutral-200"></div>
                    </div>
                    <div class="w-11 h-11 rounded-full flex items-center justify-center font-medium text-sm bg-gradient-to-br from-neutral-700 to-neutral-900 text-white ring-2 ring-white shadow-sm">
                        {{ strtoupper(substr($client->name, 0, 1)) }}
                    </div>
                </div>

                <h1 class="text-lg font-semibold text-neutral-900 tracking-tight leading-snug">
                    Authorize <span class="font-semibold">{{ $client->name }}</span>
                </h1>
                <p class="text-sm text-neutral-500 mt-1.5 leading-relaxed">
                    This application will be able to access your account
                </p>
            </div>

            {{-- Scopes --}}
            @if(count($scopes) > 0)
                <div class="border border-neutral-100 rounded-xl overflow-hidden mb-8">
                    <div class="text-[0.6875rem] font-medium text-neutral-400 uppercase tracking-widest px-5 pt-3.5 pb-2.5 bg-neutral-50/80">
                        Permissions requested
                    </div>
                    @foreach ($scopes as $scope)
                        <div class="flex items-start gap-3 px-5 py-3.5 text-sm text-neutral-600 leading-relaxed {{ !$loop->first ? 'border-t border-neutral-100' : '' }}">
                            <svg class="w-4 h-4 shrink-0 text-emerald-500 mt-0.5" viewBox="0 0 16 16" fill="none">
                                <path d="M13.333 4L6 11.333 2.667 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            {{ $scope->description }}
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Actions --}}
            <div class="flex gap-3">
                <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="flex-1 flex">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="state" value="{{ $request->state }}">
                    <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
                    <input type="hidden" name="auth_token" value="{{ $authToken }}">
                    <button type="submit" class="flex-1 px-4 py-2.5 text-sm font-medium text-neutral-500 bg-white border border-neutral-200 rounded-xl hover:bg-neutral-50 hover:text-neutral-600 transition-all cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                        Cancel
                    </button>
                </form>

                <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="flex-1 flex">
                    @csrf
                    <input type="hidden" name="state" value="{{ $request->state }}">
                    <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
                    <input type="hidden" name="auth_token" value="{{ $authToken }}">
                    <button type="submit" class="flex-1 px-4 py-2.5 text-sm font-medium text-white bg-neutral-900 rounded-xl hover:bg-neutral-800 transition-all cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                        Authorize
                    </button>
                </form>
            </div>

            {{-- Footer --}}
            <p class="text-center mt-6 text-xs text-neutral-400 leading-relaxed">
                Signed in as <span class="text-neutral-500 font-medium">{{ auth()->user()->email }}</span>
            </p>
        </div>
    </div>
</body>
</html>
