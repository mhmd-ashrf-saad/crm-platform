<?php

namespace Webkul\WhatsApp\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Email\Models\EmailProxy;
use Webkul\WhatsApp\Contracts\WhatsAppMessage as WhatsAppMessageContract;

class WhatsAppMessage extends Model implements WhatsAppMessageContract
{
    /**
     * Delivery ranks for status callbacks. A callback may only move a message
     * forward through this order, never backward.
     *
     * @var array<string, int>
     */
    public const DIRECTION_INBOUND = 'inbound';

    public const DIRECTION_OUTBOUND = 'outbound';

    public const STATUS_RANK = [
        'received' => 0,
        'sent' => 1,
        'delivered' => 2,
        'read' => 3,
    ];

    protected $table = 'whatsapp_messages';

    protected $fillable = [
        'phone_number_id',
        'wamid',
        'wa_id',
        'direction',
        'email_id',
        'message_type',
        'body',
        'status',
    ];

    /**
     * The inbox row this WhatsApp message was stored as, when it has one.
     * Outbound messages recorded before their inbox row exists carry null.
     */
    public function email()
    {
        return $this->belongsTo(EmailProxy::modelClass());
    }
}
