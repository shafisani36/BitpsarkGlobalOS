<?php

declare(strict_types=1);

use App\Shared\Support\RequestContext;

test('request context generates and clears request id', function () {
    $ctx = new RequestContext();
    $id = $ctx->requestId();

    expect($id)->not->toBeEmpty();
    expect($ctx->requestId())->toBe($id);

    $ctx->clear();
    expect($ctx->requestId())->not->toBe($id);
});
