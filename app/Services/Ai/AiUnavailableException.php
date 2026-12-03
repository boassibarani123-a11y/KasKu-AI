<?php

namespace App\Services\Ai;

use RuntimeException;

/** Model tidak bisa dihubungi / dimatikan / timeout. Aplikasi harus tetap jalan. */
class AiUnavailableException extends RuntimeException {}
