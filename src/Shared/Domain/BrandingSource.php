<?php

declare(strict_types=1);

namespace App\Shared\Domain;

interface BrandingSource
{
    /**
     * The branding as it stands at this moment, read once, for something that asks for several values, such as a mail.
     *
     * @param Language|null $language that of whoever reads it; null for the language of the association
     */
    public function now(?Language $language = null): Branding;
}
