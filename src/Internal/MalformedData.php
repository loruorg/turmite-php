<?php

declare(strict_types=1);

namespace Turmite\Internal;

/**
 * JSON that is not valid or does not have the documented fields.
 *
 * @internal
 */
final class MalformedData extends \UnexpectedValueException {}
