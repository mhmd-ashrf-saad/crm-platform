<?php

namespace Webkul\WhatsApp\Repositories;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Webkul\Core\Eloquent\Repository;
use Webkul\WhatsApp\Contracts\WhatsAppMessage;
use Webkul\WhatsApp\Models\WhatsAppMessage as WhatsAppMessageModel;

class WhatsAppMessageRepository extends Repository
{
    public function model()
    {
        return WhatsAppMessage::class;
    }

    /**
     * Record an inbound message's sidecar row. A duplicate wamid (a redelivered
     * webhook) returns the existing row instead of failing.
     */
    public function recordInbound(array $data): ?WhatsAppMessageModel
    {
        if ($existing = $this->findOneByField('wamid', $data['wamid'])) {
            return $existing;
        }

        try {
            return $this->model->create($data);
        } catch (QueryException) {
            return $this->findOneByField('wamid', $data['wamid']);
        }
    }

    /**
     * Record one outbound reply attempt's sidecar row. A refused send carries
     * a null wamid (no provider id was ever issued) with status `failed`;
     * a delivered send carries the provider wamid and status `sent`.
     */
    public function recordOutbound(array $data): ?WhatsAppMessageModel
    {
        return $this->model->create(array_merge([
            'direction' => WhatsAppMessageModel::DIRECTION_OUTBOUND,
            'message_type' => 'text',
        ], $data));
    }

    /**
     * When the customer last messaged this installation on WhatsApp. The
     * 24-hour customer-service window is anchored here, on inbound rows
     * only: an outbound reply must not extend its own window.
     */
    public function latestInboundAt(string $waId): ?Carbon
    {
        $row = $this->model
            ->newQuery()
            ->where('wa_id', $waId)
            ->where('direction', WhatsAppMessageModel::DIRECTION_INBOUND)
            ->latest('created_at')
            ->first();

        return $row?->created_at;
    }

    /**
     * Advance a message's delivery status monotonically: sent < delivered < read.
     *
     * A callback that arrives before the message row itself (or for an outbound
     * message this installation has no row for yet) creates a stub carrying the
     * callback's status, so the advance is not lost.
     *
     * `failed` is terminal only against `received`/`sent`: a message Meta already
     * reported delivered or read must not regress to failed.
     */
    public function applyStatusAdvance(string $wamid, string $status, ?string $phoneNumberId = null, ?string $waId = null): void
    {
        $message = $this->findOneByField('wamid', $wamid);

        if (! $message) {
            if ($status === 'failed' || isset(WhatsAppMessageModel::STATUS_RANK[$status])) {
                try {
                    $this->model->create([
                        'phone_number_id' => $phoneNumberId,
                        'wamid' => $wamid,
                        'wa_id' => $waId,
                        'status' => $status,
                    ]);
                } catch (QueryException) {
                    // A concurrent delivery beat this one to the row; the
                    // winner's status advance below still applies on retry
                    // from Meta, and losing this callback changes nothing
                    // that a later callback would not correct.
                }
            }

            return;
        }

        if ($status === 'failed') {
            if (in_array($message->status, ['received', 'sent'], true)) {
                $message->update(['status' => 'failed']);
            }

            return;
        }

        if (! isset(WhatsAppMessageModel::STATUS_RANK[$status])) {
            return;
        }

        $currentRank = WhatsAppMessageModel::STATUS_RANK[$message->status] ?? -1;

        if (WhatsAppMessageModel::STATUS_RANK[$status] > $currentRank) {
            $message->update(['status' => $status]);
        }
    }
}
