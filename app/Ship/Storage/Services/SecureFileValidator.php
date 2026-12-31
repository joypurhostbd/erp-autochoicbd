<?php

declare(strict_types=1);

namespace App\Ship\Storage\Services;

/**
 * SecureFileValidator implements magic byte inspection and anti-polyglot defenses.
 * Canonical alias for FileSecurityValidator adhering to master architecture spec.
 */
class SecureFileValidator extends FileSecurityValidator {}
