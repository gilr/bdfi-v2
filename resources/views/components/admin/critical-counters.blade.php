{{-- Nombre de cas des rapports d'erreurs critiques (voir App\Bdfi\Reports\CriticalReports) --}}
<div class="px-2 sm:px-4 py-2 bg-white border-b border-gray-200">
    <div class="text-sm text-gray-600 mb-1">Erreurs critiques à corriger :</div>
    <div class="flex flex-wrap gap-2">
        @foreach (\App\Bdfi\Reports\CriticalReports::counters() as $c)
            <a href="{{ $c['url'] }}"
               class="border-2 w-32 rounded px-3 py-1 text-center {{ $c['count'] > 0 ? 'bg-red-100 border-red-300 text-red-700' : 'bg-green-100 border-green-500 text-green-800' }}">
                <span class="font-bold text-xl">{{ $c['count'] }}</span><br /><span class="font-bold text-xs">{{ $c['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>
