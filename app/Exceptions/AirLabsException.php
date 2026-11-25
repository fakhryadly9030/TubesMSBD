<?php

namespace App\Exceptions;

use RuntimeException;

/** Kegagalan saat mengambil data dari AirLabs (kunci kosong, kuota habis, jaringan, atau error API). */
class AirLabsException extends RuntimeException {}
