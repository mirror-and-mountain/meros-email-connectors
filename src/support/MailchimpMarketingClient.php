<?php

namespace MM\Meros\EmailConnectors\Support;

use MailchimpMarketing\Api\ListsApi;
use MailchimpMarketing\ApiClient;

/**
 * Declares the lists API created dynamically by the Marketing SDK.
 */
class MailchimpMarketingClient extends ApiClient {
    public ListsApi $lists;
}
