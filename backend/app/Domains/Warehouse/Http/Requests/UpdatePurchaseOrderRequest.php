<?php

namespace App\Domains\Warehouse\Http\Requests;

class UpdatePurchaseOrderRequest extends StorePurchaseOrderRequest
{
    // Same shape and authorization as store; the controller enforces draft-only editing.
}
