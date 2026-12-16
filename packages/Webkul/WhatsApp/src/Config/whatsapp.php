<?php

return [
    /*
    | Meta app secret used to verify the X-Hub-Signature-256 header on webhook POSTs.
    | Empty means the webhook is unconfigured and answers 503 instead of trusting
    | an unverifiable payload.
    */
    'app_secret' => env('WHATSAPP_APP_SECRET'),

    /*
    | Token Meta echoes back during the GET verification handshake. Empty means
    | the handshake answers 503.
    */
    'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),

    /*
    | The WhatsApp Business phone number id this installation serves. Payloads
    | carrying any other id are ignored. Empty accepts any id, relying on the
    | signature alone.
    */
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),

    /*
    | Access token for outbound sends through the transport contract. The
    | inbound webhook never needs it.
    */
    'access_token' => env('WHATSAPP_ACCESS_TOKEN'),

    /*
    | Country code prepended when a stored number is in national format
    | (leading trunk zero), so it can be compared with the international
    | wa_id Meta sends. Egypt is the product's primary market.
    */
    'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '20'),

    'graph_api_version' => env('WHATSAPP_GRAPH_API_VERSION', 'v22.0'),
];
