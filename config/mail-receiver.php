<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Mail Receiver
    |--------------------------------------------------------------------------
    |
    | This option controls the default mail receiver that is used to receive any email
    | messages sent by third party application.
    |
    | Supported: "webklex-imap", "sendgrid"
    |
    */

    'default' => env('MAIL_RECEIVER_DRIVER', 'sendgrid'),

    /*
    |--------------------------------------------------------------------------
    | Inbound Parse Token
    |--------------------------------------------------------------------------
    |
    | Shared secret for the inbound parse webhook. The request arrives from the mail
    | provider rather than from a signed-in admin, so the route carries no session and
    | no CSRF token, and this secret is what tells a genuine delivery from a forged one.
    |
    | Send it as an "X-Inbound-Token" header, or as the password of HTTP basic
    | credentials embedded in the webhook URL where the provider only supports that.
    |
    | Until it is set the endpoint answers 503, which providers retry, so mail waits in
    | their queue rather than being dropped.
    |
    */

    'inbound_token' => env('MAIL_RECEIVER_INBOUND_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | IMAP poll scope (webklex-imap driver only)
    |--------------------------------------------------------------------------
    |
    | Folder names the poll reads, and how far back it looks. The default
    | polls INBOX only, so a mailbox with Junk, Drafts or Trash folders does
    | not file those folders' mail as inbox activity on every run. Set
    | IMAP_FOLDERS to a comma-separated list to widen it.
    |
    */

    'imap_folders' => array_values(array_filter(array_map('trim', explode(',', (string) env('IMAP_FOLDERS', 'INBOX'))))),

    'imap_window_days' => (int) env('IMAP_WINDOW_DAYS', 10),

    /*
    |--------------------------------------------------------------------------
    | Create a lead for unknown senders
    |--------------------------------------------------------------------------
    |
    | When on, mail from a sender with no known contact creates one contact
    | and one lead in the default pipeline's first stage, recorded under the
    | seeded email source, and the stored mail links to both. Repeat mail
    | from that sender links the same contact and creates nothing new. When
    | off (the default), unknown-sender mail is stored unlinked, exactly as
    | before this option existed. Enabling it is an operator decision per
    | instance: every unsolicited sender becomes a lead.
    |
    | The lead owner is INBOUND_UNKNOWN_SENDER_LEAD_USER_ID when set and
    | valid, otherwise the first administrator.
    |
    */

    'create_lead_for_unknown_senders' => env('INBOUND_CREATE_LEAD_FOR_UNKNOWN_SENDERS', false),

    'unknown_sender_lead_user_id' => env('INBOUND_UNKNOWN_SENDER_LEAD_USER_ID') ? (int) env('INBOUND_UNKNOWN_SENDER_LEAD_USER_ID') : null,
];
