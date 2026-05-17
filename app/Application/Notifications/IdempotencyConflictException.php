<?php

namespace App\Application\Notifications;

use RuntimeException;

class IdempotencyConflictException extends RuntimeException {}
