<?php

// ruleid: request-path-outside-helper
$path = $request->getPathInfo();

// ruleid: request-path-outside-helper
$admin = \str_starts_with($event->getRequest()->getPathInfo(), '/api/v1/admin/');

// ruleid: request-path-outside-helper
$uri = $request->getRequestUri();

// ok: request-path-outside-helper
$path = RequestPath::of($request);

// ok: request-path-outside-helper
$admin = RequestPath::isUnder($event->getRequest(), '/api/v1/admin');

// ok: request-path-outside-helper
$method = $request->getMethod();
