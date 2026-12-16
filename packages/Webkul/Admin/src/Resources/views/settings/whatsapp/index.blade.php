<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.settings.whatsapp.index.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <x-admin::breadcrumbs name="settings.whatsapp" />

                <div class="text-xl font-bold dark:text-white">
                    @lang('admin::app.settings.whatsapp.index.title')
                </div>
            </div>
        </div>

        <div class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="mb-4 text-gray-600 dark:text-gray-300">
                @lang('admin::app.settings.whatsapp.index.info')
            </p>

            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-800">
                        <th class="py-2 font-semibold text-gray-800 dark:text-white">
                            @lang('admin::app.settings.whatsapp.index.variable')
                        </th>

                        <th class="py-2 font-semibold text-gray-800 dark:text-white">
                            @lang('admin::app.settings.whatsapp.index.status')
                        </th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($variables as $variable)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-2 font-mono text-gray-800 dark:text-white">
                                {{ $variable['name'] }}
                            </td>

                            <td class="py-2 text-gray-600 dark:text-gray-300">
                                {{ $variable['configured'] ? __('admin::app.settings.whatsapp.index.configured') : __('admin::app.settings.whatsapp.index.not-configured') }}
                            </td>
                        </tr>
                    @endforeach

                    <tr class="border-b border-gray-100 dark:border-gray-800">
                        <td class="py-2 font-semibold text-gray-800 dark:text-white">
                            @lang('admin::app.settings.whatsapp.index.inbound')
                        </td>

                        <td class="py-2 text-gray-600 dark:text-gray-300">
                            {{ $inboundConfigured ? __('admin::app.settings.whatsapp.index.configured') : __('admin::app.settings.whatsapp.index.not-configured') }}
                        </td>
                    </tr>

                    <tr>
                        <td class="py-2 font-semibold text-gray-800 dark:text-white">
                            @lang('admin::app.settings.whatsapp.index.outbound')
                        </td>

                        <td class="py-2 text-gray-600 dark:text-gray-300">
                            {{ $outboundConfigured ? __('admin::app.settings.whatsapp.index.configured') : __('admin::app.settings.whatsapp.index.not-configured') }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <p class="mt-4 text-gray-600 dark:text-gray-300">
                @lang('admin::app.settings.whatsapp.index.secrets-note')
            </p>
        </div>
    </div>
</x-admin::layouts>
