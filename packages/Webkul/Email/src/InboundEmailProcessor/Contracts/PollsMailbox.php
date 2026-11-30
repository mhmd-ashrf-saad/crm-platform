<?php

namespace Webkul\Email\InboundEmailProcessor\Contracts;

/** A processor whose mail sits in a mailbox it can poll; a webhook-only driver cannot implement this. */
interface PollsMailbox {}
