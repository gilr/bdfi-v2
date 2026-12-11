<div class="text-sm">
    <div class="font-medium text-gray-950 dark:text-white" style="margin-bottom: 0.25rem">
        Modifications enregistrées{{ $page && $page->total() ? ' (' . $page->total() . ')' : '' }}
    </div>

    @if ($entries->isEmpty())
        <div class="text-gray-500 dark:text-gray-400">Aucune modification enregistrée.</div>
    @else
        <table class="w-full">
            <tbody>
                @foreach ($entries as $entry)
                    <tr class="border-t border-gray-200 dark:border-white/10" style="vertical-align: top">
                        <td class="py-1 text-gray-500 dark:text-gray-400" style="white-space: nowrap; padding-right: 0.75rem">{{ $entry->date ? $date($entry->date) : '?' }}</td>
                        <td class="py-1" style="white-space: nowrap; padding-right: 0.75rem">{{ $user($entry->userId) }}</td>
                        <td class="py-1">
                            <x-revision-change :entry="$entry" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($page->hasPages())
            <div style="margin-top: 0.5rem">
                <x-filament::pagination :paginator="$page" />
            </div>
        @endif
    @endif
</div>
