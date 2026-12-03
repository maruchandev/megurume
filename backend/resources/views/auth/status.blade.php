<x-layouts.app title="ログイン確認">
    <main class="space-y-4 px-3 py-5 sm:px-6 lg:px-8">
        <h1 class="text-xl font-semibold">{{ $message }}</h1>
        <pre class="overflow-x-auto text-sm">{{ $user->toJson(JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
    </main>
</x-layouts.app>
