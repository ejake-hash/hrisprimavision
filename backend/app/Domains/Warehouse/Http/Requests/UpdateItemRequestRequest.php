<?php

namespace App\Domains\Warehouse\Http\Requests;

class UpdateItemRequestRequest extends StoreItemRequestRequest
{
    // Same shape and authorization as store; the controller enforces draft-only, owner-only editing.
}
