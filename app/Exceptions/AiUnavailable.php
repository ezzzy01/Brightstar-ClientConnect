<?php

namespace App\Exceptions;

use RuntimeException;

/** The local model is switched off, not running, too slow, or answered with something unusable. */
class AiUnavailable extends RuntimeException {}
