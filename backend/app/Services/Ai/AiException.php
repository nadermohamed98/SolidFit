<?php

namespace App\Services\Ai;

use RuntimeException;

/** An AI call that failed (no key, provider error, refusal, unusable output). Safe to log; not shown raw to users. */
class AiException extends RuntimeException {}
