<?php

declare(strict_types=1);

// Front controller for a project that sits in the web root, reached only through public/.htaccess. Symfony takes the
// app's base path from the address of the script, so it lies here and not in public/.
return require __DIR__ . '/public/index.php';
