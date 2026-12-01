<?php

declare(strict_types=1);

namespace App\OpenLibrary;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class LookupException extends \RuntimeException
{
}
