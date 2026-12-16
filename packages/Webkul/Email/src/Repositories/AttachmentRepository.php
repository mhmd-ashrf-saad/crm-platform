<?php

namespace Webkul\Email\Repositories;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webklex\PHPIMAP\Attachment as ImapAttachment;
use Webkul\Core\Eloquent\Repository;
use Webkul\Email\Contracts\Attachment;
use Webkul\Email\Contracts\Email;
use Webkul\Email\Helpers\Attachment as HelperAttachment;

class AttachmentRepository extends Repository
{
    /**
     * Disk used to store email attachments.
     *
     * Attachments are stored on the private disk (outside the web root) so an uploaded file can never
     * be requested or executed directly. They are served only through the authenticated download
     * route, regardless of their type.
     */
    public const DISK = 'local';

    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Attachment::class;
    }

    /**
     * Resolve the disk an attachment is stored on.
     *
     * New attachments live on the private disk; this falls back to the default disk so attachments
     * created before this change (stored on the public disk) can still be read.
     */
    public static function resolveDisk(string $path): string
    {
        return Storage::disk(self::DISK)->exists($path)
            ? self::DISK
            : config('filesystems.default');
    }

    /**
     * Upload attachments.
     */
    public function uploadAttachments(Email $email, array $data): void
    {
        if (
            empty($data['attachments'])
            || empty($data['source'])
        ) {
            return;
        }

        foreach ($data['attachments'] as $attachment) {
            if ($data['source'] === 'email' && $this->exceedsInboundLimit($attachment)) {
                continue;
            }

            $attributes = $this->prepareData($email, $attachment);

            if (
                ! empty($attachment->contentId)
                && $data['source'] === 'email'
            ) {
                $attributes['content_id'] = $attachment->contentId;
            }

            $this->create($attributes);
        }
    }

    /**
     * Inbound ('email' source) attachments are capped at the configured mail
     * upload limit; an oversize one is skipped and logged, never stored.
     */
    private function exceedsInboundLimit(UploadedFile|ImapAttachment|HelperAttachment $attachment): bool
    {
        $size = $this->attachmentSize($attachment);

        if ($size === null) {
            return false;
        }

        $maxBytes = ((int) config('uploads.mail_attachment_max_kb', 20480)) * 1024;

        if ($size > $maxBytes) {
            Log::warning('[inbound-email] Skipping oversize attachment.', ['size' => $size, 'limit' => $maxBytes]);

            return true;
        }

        return false;
    }

    private function attachmentSize(UploadedFile|ImapAttachment|HelperAttachment $attachment): ?int
    {
        if ($attachment instanceof UploadedFile) {
            return $attachment->getSize() ?: null;
        }

        if ($attachment instanceof HelperAttachment) {
            try {
                $content = $attachment->getContent();

                return is_string($content) ? strlen($content) : null;
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            $content = $attachment->content;

            return is_string($content) ? strlen($content) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Prepare the attributes for an attachment.
     *
     * The file is written to the private disk under a random name so it can never be requested or
     * executed from a web accessible path, and its content type is detected from the file contents
     * rather than trusting the client supplied header. Only the original file name is retained, purely
     * as metadata used for display and for the download response.
     */
    private function prepareData(Email $email, UploadedFile|ImapAttachment|HelperAttachment $attachment): array
    {
        if ($attachment instanceof UploadedFile) {
            $name = $attachment->getClientOriginalName();

            $content = file_get_contents($attachment->getRealPath());
        } elseif ($attachment instanceof HelperAttachment) {
            $name = $attachment->filename;

            $content = $attachment->getContent();
        } else {
            $name = $attachment->name;

            $content = $attachment->content;
        }

        $path = 'emails/'.$email->id.'/'.Str::random(40);

        Storage::disk(self::DISK)->put($path, $content);

        return [
            'path' => $path,
            'name' => basename(str_replace('\\', '/', (string) $name)),
            'content_type' => Storage::disk(self::DISK)->mimeType($path) ?: 'application/octet-stream',
            'size' => Storage::disk(self::DISK)->size($path),
            'email_id' => $email->id,
        ];
    }
}
