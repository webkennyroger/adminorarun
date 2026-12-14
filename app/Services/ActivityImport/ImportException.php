<?php

namespace App\Services\ActivityImport;

use RuntimeException;

/**
 * Falha esperada na leitura de um arquivo importado (formato inválido,
 * limite excedido, tentativa de XXE etc.).
 */
class ImportException extends RuntimeException {}
