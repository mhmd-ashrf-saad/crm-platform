<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.whatsapp.index.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <div class="text-xl font-bold dark:text-white">
                    @lang('admin::app.settings.whatsapp.index.title')
                </div>
            </div>
        </div>

        <div class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="mb-4 text-gray-600 dark:text-gray-300">
                @lang('admin::app.settings.whatsapp.index.info')
            </p>

            <div class="flex flex-col gap-4">
                <div>
                    <p class="font-bold text-gray-900 dark:text-white">
                        @lang('admin::app.settings.whatsapp.index.inbound')
                    </p>

                    <p class="text-gray-600 dark:text-gray-300">
                        @if ($inboundConfigured)
                            @lang('admin::app.settings.whatsapp.index.inbound-ready')
                        @else
                            @lang('admin::app.settings.whatsapp.index.inbound-not-ready')
                        @endif
                    </p>
                </div>

                <div>
                    <p class="font-bold text-gray-900 dark:text-white">
                        @lang('admin::app.settings.whatsapp.index.outbound')
                    </p>

                    <p class="text-gray-600 dark:text-gray-300">
                        @if ($outboundConfigured)
                            @lang('admin::app.settings.whatsapp.index.outbound-ready')
                        @else
                            @lang('admin::app.settings.whatsapp.index.outbound-not-ready')
                        @endif
                    </p>
                </div>

                <table class="w-full text-left text-sm">
                    <tbody>
                        @foreach ($status as $keyName => $configured)
                            <tr class="border-t border-gray-200 dark:border-gray-800">
                                <td class="py-2 font-mono text-gray-900 dark:text-white" dir="ltr">
                                    {{ $keyName }}
                                </td>

                                <td class="py-2 text-gray-600 dark:text-gray-300">
                                    @if ($configured)
                                        @lang('admin::app.settings.whatsapp.index.configured')
                                    @else
                                        @lang('admin::app.settings.whatsapp.index.not-configured')
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin::layouts>
