<x-app-layout>
    <!-- Suivi des propositions de l'utilisateur -->
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/formulaires">Formulaires</a> &rarr;
            Mes propositions
        </h2>
    </x-slot>

    <x-admin.discovery-notice :allowed="auth()->user()->hasProponentRole()" />

    <div>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="border border-blue-800 rounded-md p-1 m-1">
                <a class="text-red-700 underline font-semibold" href="/admin/formulaires/proposer-publication">Proposer l'ajout d'un nouvel ouvrage paru</a>
                <span class="text-sm">(non encore référencé)</span>
            </div>

            @if (session('withdrawn'))
                <div class="p-2 m-1 bg-gray-100 border border-gray-400">Proposition retirée : {{ session('withdrawn') }}</div>
            @endif

            <div class="bg-white shadow-xl rounded p-4 m-1 mt-2">
                <div class="text-xl border-b border-yellow-800 mb-2">Mes propositions</div>
                @if ($mine->isEmpty())
                    <p class="italic">Aucune proposition pour l'instant.</p>
                @else
                    <table class="table-auto border-collapse border border-blue-800 w-full">
                        <thead>
                            <tr class="bg-blue-50">
                                <th class="p-1">Envoyée le</th>
                                <th class="p-1">Ouvrage</th>
                                <th class="p-1">Parution</th>
                                <th class="p-1">État</th>
                                <th class="p-1">Remarque de l'équipe</th>
                                <th class="p-1"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mine as $p)
                                <tr class="border border-blue-500">
                                    <td class="py-1 px-2 border border-blue-500">{{ $p->created_at?->format('Y-m-d H:i') }}</td>
                                    <td class="py-1 px-2 border border-blue-500">{{ $p->title }} <span class="text-sm italic text-red-700">{{ $p->publisher_name }}</span></td>
                                    <td class="py-1 px-2 border border-blue-500 font-mono">{{ $p->approximate_parution }}</td>
                                    <td class="py-1 px-2 border border-blue-500">{{ $p->status->getLabel() }}</td>
                                    <td class="py-1 px-2 border border-blue-500">{{ $p->review_note }}</td>
                                    <td class="py-1 px-2 border border-blue-500">
                                        @if ($p->isPending())
                                            <form method="POST" action="/admin/formulaires/proposer-publication/{{ $p->id }}/retirer" onsubmit="return confirm('Retirer cette proposition ?')">
                                                @csrf
                                                <button type="submit" class="bg-gray-500 text-white px-2 rounded">Retirer</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
