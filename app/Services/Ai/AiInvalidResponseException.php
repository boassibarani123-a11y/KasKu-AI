<?php

namespace App\Services\Ai;

use RuntimeException;

/** Model menjawab, tetapi bukan JSON valid sesuai skema (setelah 1x retry). */
class AiInvalidResponseException extends RuntimeException {}
