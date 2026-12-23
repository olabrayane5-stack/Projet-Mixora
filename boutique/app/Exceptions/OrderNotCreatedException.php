<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * La commande n'a pas pu être créée (panier indisponible, zone fermée…).
 * Le message est destiné à être affiché tel quel à la cliente.
 */
class OrderNotCreatedException extends RuntimeException
{
}
